import 'dart:async';
import 'dart:io';

import 'package:dio/dio.dart';
import 'package:geolocator/geolocator.dart';
import 'package:injectable/injectable.dart' hide Order;
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_response.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/entities/orders/order.dart' show Order;
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/domain/entities/requests/assignable_technician.dart';
import 'package:tameer_client/domain/entities/requests/building_response.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';
import 'package:tameer_client/domain/entities/requests/asset_option.dart';
import 'package:tameer_client/domain/entities/requests/category_response.dart';
import 'package:tameer_client/domain/entities/requests/create_request_response.dart';
import 'package:tameer_client/domain/entities/requests/floors_response.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
import 'package:tameer_client/domain/entities/requests/request_stats.dart';
import 'package:tameer_client/domain/entities/requests/requests_response.dart';
import 'package:tameer_client/domain/entities/requests/show_request_response.dart';
import '../entities/auth/login_response.dart';
import '../entities/orders/order_response.dart';
import '../entities/orders/orders_response.dart';
import '../entities/orders/scan_qrcode_response.dart';
import '../entities/requests/upload_response.dart';
import 'package:tameer_client/domain/entities/requests/site_option.dart';
import '../gateways/local/local_gateway.dart';
import '../gateways/remote/location_gateway.dart';
import '../gateways/remote/remote_gateway.dart';

abstract class RequestRepository {
  Future<CategoryResponse> getAllCategory();

  Future<CreateRequestResponse> createRequest(RequestDto requestDto);

  Future<ShowRequestResponse> getRequest(int id);

  Future<RequestStats> getRequestStats();

  Future<RequestsResponse> getRequests(int page, int? status);

  Future<UploadResponse> uploadFiles(List<File> files);

  Future<UploadResponse> uploadFile(File file);

  Future<OrdersResponse> getTechnicianOrders(int? workOrderType);

  Future<TechnicianStats> getTechnicianStats();

  Future<TechnicianPerformance> getTechnicianPerformance();

  Future<GeneralResponse> createIncident(IncidentDto dto);

  Future<ScanQrcodeResponse> scanQrcode(String assetId);

  Future<OrderResponse> getCorrectiveOrderDetails(int id);

  Future<OrderResponse> getPpmOrderDetails(int id);

  Future<GeneralResponse> markCheckList(int id, int orderId);

  Future<CompleteOrderResponse> completeCorrectiveOrder(
    int id,
    CompleteOrderDto dto,
  );

  Future<CompleteOrderResponse> completePpmOrder(int id, CompleteOrderDto dto);

  /// [reasonCode] and [expectedUntil] follow the PPM hold rules (CC-23); older calls leave them out.
  Future<CompleteOrderResponse> holdPpmOrder(
    int id,
    String reason,
    String remark, {
    String? reasonCode,
    DateTime? expectedUntil,
  });

  /// CC-23: ask the supervisor for more time on a PPM hold.
  Future<CompleteOrderResponse> extendPpmHold(
    int id,
    DateTime expectedUntil,
    String note,
  );

  Future<CompleteOrderResponse> holdCorrectiveOrder(
    int id,
    String reason,
    String remark,
  );

  Future<CompleteOrderResponse> progressCorrectiveOrder(int id);

  Future<CompleteOrderResponse> progressPpmOrder(int id);

  /// The buildings of [siteId]; without it, of every site the user may see.
  Future<BuildingResponse> getBuildings({int? siteId});

  /// The sites an admin can put a request at.
  Future<SiteOptionsResponse> getSiteOptions();

  Future<FloorResponse> getFloors(int buildingId);

  Future<DepartmentResponse> getDepartments({int? siteId});

  /// [siteId] is for a request at another site than the user's current one.
  /// [forIncident] lists Industrial machines only, the ones an incident can point at (CLS-05).
  Future<AssetOptionsResponse> getAssetOptions({
    String? search,
    int? limit,
    int? siteId,
    bool forIncident = false,
  });

  Future<AssetLookupResponse> lookupAsset(int id, {int? siteId, bool forIncident = false});

  /// V7 S2: sets, changes or (with no [assetId]) removes a request's machine.
  Future<GeneralResponse> changeRequestMachine(
    int requestId, {
    int? assetId,
    String? scanToken,
    String? machineNote,
  });

  /// V7 S4: the last running-hours reading of a machine, null when it has none.
  Future<double?> getMachineHours(int assetId);

  /// V7 S4: the counter reading that goes with finishing the PPM [workOrderId].
  Future<GeneralResponse> recordMeterReading(int workOrderId, MeterReadingDto reading);

  /// Who can take the request: the active technicians of its site and department.
  Future<AssignableTechniciansResponse> getAssignableTechnicians(int requestId);

  Future<GeneralResponse> assignTechnician(int requestId, int technicianId);

  /// Finished work that isn't right goes back to whoever did it, with the reason.
  Future<GeneralResponse> sendBackToTechnician(int requestId, String remarks);

  Future<GeneralResponse> closeRequest(int requestId);
}

@Singleton(as: RequestRepository)
class RequestRepositoryImpl extends RequestRepository {
  final RemoteGateway _remoteGateway;
  final LocationGateway locationGateway;

  RequestRepositoryImpl(this._remoteGateway, this.locationGateway);

  @override
  Future<CategoryResponse> getAllCategory() async {
    return await _remoteGateway.serviceTypes().getDateOrThrowException();
  }

  @override
  Future<CreateRequestResponse> createRequest(RequestDto requestDto) async {
    return await _remoteGateway
        .createRequest(requestDto.toJson())
        .getDateOrThrowException();
  }

  @override
  Future<ShowRequestResponse> getRequest(int id) async {
    return await _remoteGateway.getRequest(id).getDateOrThrowException();
  }

  @override
  Future<RequestStats> getRequestStats() async {
    return await _remoteGateway.getRequestsStats().getDateOrThrowException();
  }

  @override
  Future<RequestsResponse> getRequests(int page, int? status) async {
    return await _remoteGateway
        .getRequests(page, status)
        .getDateOrThrowException();
  }

  @override
  Future<UploadResponse> uploadFiles(List<File> files) async {
    List<MultipartFile> multipartFiles = [];
    // Streamed from disk, not read whole into memory on the UI isolate (MOB-20).
    for (var file in files) {
      multipartFiles.add(
        await MultipartFile.fromFile(file.path, filename: file.path.split('/').last),
      );
    }

    return await _remoteGateway
        .uploadFiles(multipartFiles)
        .getDateOrThrowException();
  }

  @override
  Future<UploadResponse> uploadFile(File file) async {
    final multipartFile = await MultipartFile.fromFile(
      file.path,
      filename: file.path.split('/').last,
    );
    return await _remoteGateway
        .uploadFile(multipartFile)
        .getDateOrThrowException();
  }

  @override
  Future<OrdersResponse> getTechnicianOrders(int? workOrderType) async {
    // The server sends at most 100 orders a page (P1-39), so read every page,
    // up to 50 pages (5,000 orders), like the web pickers.
    const perPage = 100;
    const maxPages = 50;
    final orders = <Order>[];
    OrdersResponse? last;
    for (var page = 1; page <= maxPages; page++) {
      last = await _remoteGateway
          .getTechnicianOrders(workOrderType, page, perPage)
          .getDateOrThrowException();
      orders.addAll(last.requests ?? const <Order>[]);
      final lastPage = last.metaData?.lastPage ?? page;
      if (page >= lastPage) break;
    }
    return OrdersResponse(
      requests: orders,
      metaData: last?.metaData,
      message: last?.message,
    );
  }

  @override
  Future<TechnicianPerformance> getTechnicianPerformance() async {
    return await _remoteGateway
        .getTechnicianPerformance()
        .getDateOrThrowException();
  }

  @override
  Future<TechnicianStats> getTechnicianStats() async {
    return await _remoteGateway.getTechnicianStats().getDateOrThrowException();
  }

  @override
  Future<OrderResponse> getPpmOrderDetails(int id) async {
    return await _remoteGateway.getPpmOrder(id).getDateOrThrowException();
  }

  @override
  Future<OrderResponse> getCorrectiveOrderDetails(int id) async {
    return await _remoteGateway.getCorrective(id).getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> createIncident(IncidentDto dto) async {
    return await _remoteGateway
        .createIncident(dto.toJson())
        .getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> markCheckList(int id, int orderId) async {
    return await _remoteGateway
        .markCheckList(id, orderId)
        .getDateOrThrowException();
  }

  @override
  Future<ScanQrcodeResponse> scanQrcode(String assetId) async {
    Position location;
    try{
       location = await locationGateway.getLocation();
    }catch(e){
      throw CantGetLocation();
    }
    return await _remoteGateway.scanAsset({
      "asset_id": assetId,
      "latitude": location.latitude,
      "longitude": location.longitude,
    }).getDateOrThrowException();
  }

  @override
  Future<CompleteOrderResponse> completeCorrectiveOrder(
    int id,
    CompleteOrderDto dto,
  ) async {
    return await _remoteGateway
        .completeCorrectiveOrder(id, dto.toJson())
        .getDateOrThrowException();
  }

  @override
  Future<CompleteOrderResponse> completePpmOrder(
    int id,
    CompleteOrderDto dto,
  ) async {
    return await _remoteGateway
        .completePpmOrder(id, dto.toJson())
        .getDateOrThrowException();
  }

  @override
  Future<CompleteOrderResponse> holdCorrectiveOrder(
    int id,
    String reason,
    String remark,
  ) async {
    return await _remoteGateway.holdCorrectiveOrder(id, {
      "reason": reason,
      "remarks": remark,
    }).getDateOrThrowException();
  }

  @override
  Future<CompleteOrderResponse> holdPpmOrder(
    int id,
    String reason,
    String remark, {
    String? reasonCode,
    DateTime? expectedUntil,
  }) async {
    return await _remoteGateway.holdPpmOrder(id, {
      "reason": reason,
      // The backend reads `remarks`; `on_hold_comments` was dropped (P1-23, FRM-04).
      "remarks": remark,
      // CC-23: a reason from the list and an expected end. Without them the backend treats
      // the hold as "other", which waits for a supervisor's approval.
      if (reasonCode != null) "reason_code": reasonCode,
      if (expectedUntil != null) "expected_until": expectedUntil.toUtc().toIso8601String(),
    }).getDateOrThrowException();
  }

  @override
  Future<CompleteOrderResponse> extendPpmHold(
    int id,
    DateTime expectedUntil,
    String note,
  ) async {
    return await _remoteGateway.extendPpmHold(id, {
      "expected_until": expectedUntil.toUtc().toIso8601String(),
      "note": note,
    }).getDateOrThrowException();
  }

  @override
  Future<CompleteOrderResponse> progressCorrectiveOrder(int id) async {
    return await _remoteGateway
        .progressCorrectiveOrder(id)
        .getDateOrThrowException();
  }

  @override
  Future<CompleteOrderResponse> progressPpmOrder(int id) async {
    return await _remoteGateway.progressPpmOrder(id).getDateOrThrowException();
  }

  @override
  Future<BuildingResponse> getBuildings({int? siteId}) async {
    return await _remoteGateway.getBuildings(siteId).getDateOrThrowException();
  }

  @override
  Future<SiteOptionsResponse> getSiteOptions() async {
    return await _remoteGateway.getSiteOptions().getDateOrThrowException();
  }

  @override
  Future<FloorResponse> getFloors(int buildingId) async {
    return await _remoteGateway.getFloors(buildingId).getDateOrThrowException();
  }

  @override
  Future<DepartmentResponse> getDepartments({int? siteId}) async {
    return await _remoteGateway.getDepartments(siteId).getDateOrThrowException();
  }

  @override
  Future<AssetOptionsResponse> getAssetOptions({
    String? search,
    int? limit,
    int? siteId,
    bool forIncident = false,
  }) async {
    return await _remoteGateway
        .getAssetOptions(search, limit, siteId, forIncident ? 'incident' : null)
        .getDateOrThrowException();
  }

  @override
  Future<AssetLookupResponse> lookupAsset(int id, {int? siteId, bool forIncident = false}) async {
    return await _remoteGateway
        .lookupAsset(id, siteId, forIncident ? 'incident' : null)
        .getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> changeRequestMachine(
    int requestId, {
    int? assetId,
    String? scanToken,
    String? machineNote,
  }) async {
    return await _remoteGateway.changeRequestMachine(requestId, {
      'asset_id': assetId,
      if (scanToken != null && scanToken.isNotEmpty) 'scan_token': scanToken,
      if (machineNote != null && machineNote.isNotEmpty) 'machine_note': machineNote,
    }).getDateOrThrowException();
  }

  @override
  Future<double?> getMachineHours(int assetId) async {
    return (await _remoteGateway.getMeterReadings(assetId).getDateOrThrowException()).currentHours;
  }

  @override
  Future<GeneralResponse> recordMeterReading(int workOrderId, MeterReadingDto reading) async {
    return await _remoteGateway
        .recordMeterReading(reading.assetId, reading.toBody(workOrderId: workOrderId))
        .getDateOrThrowException();
  }

  @override
  Future<AssignableTechniciansResponse> getAssignableTechnicians(
    int requestId,
  ) async {
    return await _remoteGateway
        .getAssignableTechnicians(requestId)
        .getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> assignTechnician(
    int requestId,
    int technicianId,
  ) async {
    return await _remoteGateway.assignCorrectiveTask(requestId, {
      "assigned_to": technicianId,
    }).getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> sendBackToTechnician(
    int requestId,
    String remarks,
  ) async {
    return await _remoteGateway.reassignSameTechnician(requestId, {
      "remarks": remarks,
    }).getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> closeRequest(int requestId) async {
    return await _remoteGateway
        .closeRequest(requestId)
        .getDateOrThrowException();
  }
}
