import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tameer_client/domain/entities/requests/asset_option.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/features/requests/add/component/machine_rules.dart';

// V7 (CAFM Industrial): the machine on a corrective request, as the web form and
// MachineOnRequestGuard handle it.
void main() {
  const hard = Department(id: 1, serviceClass: 2);
  const soft = Department(id: 2, serviceClass: 1);
  const industrial = AssetOption(id: 7, assetDomain: AssetDomain.industrial);
  const facility = AssetOption(id: 8, assetDomain: AssetDomain.facility);

  test('machine options parse, with the open order, the parent machine and the site setting', () async {
    final adapter = _JsonAdapter(
      '{"data":[{"id":7,"serial_number":"CNC-01","name":{"en":"Lathe","ar":"مخرطة"},'
      '"asset_domain":2,"industrial_level":2,"machine":{"id":5,"serial_number":"LINE-1","name":"Line 1"},'
      '"open_work_order":{"id":40,"wo_number":"WO-0040","status":4,"work_order_type":2}}],'
      '"meta":{"require_machine_scan":true}}',
    );
    final dio = Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter;

    final response = await RemoteGateway(dio).getAssetOptions('cnc', 50);

    expect(adapter.requests.single.path, endsWith('/assets/options'));
    expect(adapter.requests.single.queryParameters, {'search': 'cnc', 'limit': 50});
    final asset = response.data.data!.single;
    expect(asset.serialNumber, 'CNC-01');
    expect(asset.name?.ar, 'مخرطة');
    expect(asset.isIndustrial, isTrue);
    expect(asset.machine?.name?.en, 'Line 1');
    expect(asset.openWorkOrder?.woNumber, 'WO-0040');
    expect(asset.openWorkOrder?.status, 4);
    expect(response.data.meta?.requireMachineScan, isTrue);
  });

  test('a scan looks the machine up by id and brings back its scan token', () async {
    final adapter = _JsonAdapter(
      '{"data":{"id":7,"serial_number":"CNC-01","name":null,"asset_domain":2,'
      '"machine":null,"open_work_order":null,"scan_token":"123.abc"}}',
    );
    final dio = Dio(BaseOptions(baseUrl: 'https://api.example.test'))..httpClientAdapter = adapter;

    final response = await RemoteGateway(dio).lookupAsset(7);

    expect(adapter.requests.single.path, endsWith('/assets/lookup'));
    expect(adapter.requests.single.queryParameters, {'id': 7});
    expect(response.data.data?.scanToken, '123.abc');
    expect(response.data.data?.name, isNull);
    expect(response.data.data?.openWorkOrder, isNull);
  });

  test('the department service class decides whether the machine field shows', () {
    expect(Department.fromJson({'id': 1, 'service_class': 2}).isHard, isTrue);
    expect(MachineRules.showsPicker(hard), isTrue);
    expect(MachineRules.showsPicker(soft), isFalse);
    expect(MachineRules.showsPicker(null), isFalse);
  });

  // IC-11 (owner, 24 Dec): a client user picks only Industrial machines (the server's list holds no
  // other), so on a Facility site the field is hidden from the client, as in v2. Staff are unchanged.
  test('a client gets the machine field on Industrial and mixed sites only', () {
    bool client(int siteDomain) =>
        MachineRules.showsPicker(hard, siteDomain: siteDomain, industrialOnly: true);
    expect(client(MachineRules.siteIndustrial), isTrue);
    expect(client(MachineRules.siteBoth), isTrue);
    expect(client(MachineRules.siteFacility), isFalse);
    expect(MachineRules.showsPicker(soft, siteDomain: MachineRules.siteIndustrial, industrialOnly: true), isFalse);
    // Staff keep the field on a Facility site.
    expect(MachineRules.showsPicker(hard, siteDomain: MachineRules.siteFacility), isTrue);
    // The server's flag is read from /assets/options.
    expect(AssetOptionsMeta.fromJson({'site_domain': 1, 'industrial_only': true}).industrialOnly, isTrue);
    expect(AssetOptionsMeta.fromJson({}).industrialOnly, isNull);
  });

  test('a request sends the machine fields only when set', () {
    final none = const RequestDto(departmentId: 1, description: 'x').toJson();
    expect(none.containsKey('asset_id'), isFalse);
    expect(none.containsKey('scan_token'), isFalse);
    expect(none.containsKey('machine_note'), isFalse);

    final set = const RequestDto(assetId: 7, scanToken: 't', machineNote: 'sticker damaged').toJson();
    expect(set['asset_id'], 7);
    expect(set['scan_token'], 't');
    expect(set['machine_note'], 'sticker damaged');
  });

  test('the scan rule holds only for an Industrial machine on a Hard department of a scan-only site', () {
    bool picked({bool site = true, Department? d = hard, AssetOption? a = industrial, String? token}) =>
        MachineRules.pickedWhereScanRequired(siteRequiresScan: site, department: d, asset: a, scanToken: token);

    expect(picked(), isTrue);
    expect(picked(token: '123.abc'), isFalse);
    expect(picked(site: false), isFalse);
    expect(picked(d: soft), isFalse);
    expect(picked(a: facility), isFalse);
    expect(picked(a: null), isFalse);
  });

  test('only staff may pick from the list with a note', () {
    for (final role in ['super_admin', 'admin', 'site_manager', 'supervisor']) {
      expect(MachineRules.isStaff(role), isTrue, reason: role);
    }
    expect(MachineRules.isStaff('technician'), isFalse);
    expect(MachineRules.isStaff('client_user'), isFalse);
    expect(MachineRules.isStaff(null), isFalse);
  });

  test('a sticker holds the asset id as digits; anything else is not a machine', () {
    expect(MachineRules.parseAssetId('42'), 42);
    expect(MachineRules.parseAssetId(' 42\n'), 42);
    expect(MachineRules.parseAssetId('0'), isNull);
    expect(MachineRules.parseAssetId('-3'), isNull);
    expect(MachineRules.parseAssetId('https://evil.example/42'), isNull);
    expect(MachineRules.parseAssetId(''), isNull);
    expect(MachineRules.parseAssetId(null), isNull);
  });

  // Site domain (Dec 22, decision #11).
  test('the options meta carries the site domain', () {
    expect(AssetOptionsMeta.fromJson({'site_domain': 3}).siteDomain, 3);
    expect(AssetOptionsMeta.fromJson({}).siteDomain, isNull);
  });

  test('only a Both site with no machine asks for the kind of work', () {
    expect(MachineRules.asksDomain(siteDomain: MachineRules.siteBoth, asset: null), isTrue);
    expect(MachineRules.asksDomain(siteDomain: MachineRules.siteBoth, asset: facility), isFalse);
    expect(MachineRules.asksDomain(siteDomain: MachineRules.siteFacility, asset: null), isFalse);
    expect(MachineRules.asksDomain(siteDomain: MachineRules.siteIndustrial, asset: null), isFalse);
    expect(MachineRules.asksDomain(siteDomain: null, asset: null), isFalse);
  });

  test('an Industrial Hard request needs its machine; Facility and Soft stay as before', () {
    bool needs(int? site, int? chosen, Department dept, AssetOption? asset) => MachineRules.needsMachine(
          siteDomain: site,
          chosenDomain: chosen,
          department: dept,
          asset: asset,
        );
    expect(needs(MachineRules.siteIndustrial, null, hard, null), isTrue);
    expect(needs(MachineRules.siteBoth, MachineRules.domainIndustrial, hard, null), isTrue);
    expect(needs(MachineRules.siteBoth, MachineRules.domainFacility, hard, null), isFalse);
    expect(needs(MachineRules.siteFacility, null, hard, null), isFalse);
    expect(needs(MachineRules.siteIndustrial, null, soft, null), isFalse);
    expect(needs(MachineRules.siteIndustrial, null, hard, industrial), isFalse);
  });

  test('the request domain is sent only when set', () {
    expect(const RequestDto(requestDomain: 2).toJson()['request_domain'], 2);
    expect(const RequestDto().toJson().containsKey('request_domain'), isFalse);
  });
}

class _JsonAdapter implements HttpClientAdapter {
  _JsonAdapter(this.body);

  final String body;
  final requests = <RequestOptions>[];

  @override
  Future<ResponseBody> fetch(
    RequestOptions options,
    Stream<Uint8List>? requestStream,
    Future<void>? cancelFuture,
  ) async {
    requests.add(options);
    return ResponseBody.fromString(
      body,
      200,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}
}
