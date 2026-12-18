import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:retrofit/dio.dart';
import 'package:tameer_client/domain/entities/manager/manager_report_response.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/domain/entities/orders/orders_response.dart';
import 'package:tameer_client/domain/gateways/remote/location_gateway.dart';
import 'package:tameer_client/domain/gateways/remote/remote_gateway.dart';
import 'package:tameer_client/domain/respositories/request_repo.dart';
import 'package:tameer_client/features/Roles/manager/reports/report_widget.dart';

/// Serves the technician's orders in pages, like the server (at most 100 a page).
class _PagedGateway extends Fake implements RemoteGateway {
  _PagedGateway(this.total);

  final int total;
  final List<int?> pagesAsked = [];
  final List<int?> sizesAsked = [];

  @override
  Future<HttpResponse<OrdersResponse>> getTechnicianOrders(
    int? workOrderType,
    int? page,
    int? perPage,
  ) async {
    pagesAsked.add(page);
    sizesAsked.add(perPage);
    final size = perPage ?? 100;
    final current = page ?? 1;
    final lastPage = total == 0 ? 1 : ((total - 1) ~/ size) + 1;
    final from = (current - 1) * size;
    final to = (from + size).clamp(0, total);
    final orders = [
      for (var id = from + 1; id <= to; id++) Order.fromJson({'id': id}),
    ];
    final body = OrdersResponse(
      requests: orders,
      metaData: MetaData(currentPage: current, lastPage: lastPage, perPage: size),
    );
    return HttpResponse(
      body,
      Response(requestOptions: RequestOptions(path: ''), statusCode: 200),
    );
  }
}

class _NoLocation extends Fake implements LocationGateway {}

void main() {
  // P1-39: lists are paged at 100, so the technician's list reads every page.
  test('the technician orders list reads every page', () async {
    final gateway = _PagedGateway(250);
    final repo = RequestRepositoryImpl(gateway, _NoLocation());

    final result = await repo.getTechnicianOrders(null);

    expect(result.requests?.length, 250);
    expect(result.requests?.last.id, 250);
    expect(gateway.pagesAsked, [1, 2, 3]);
    expect(gateway.sizesAsked, [100, 100, 100]);
  });

  test('one page is one request', () async {
    final gateway = _PagedGateway(12);
    final repo = RequestRepositoryImpl(gateway, _NoLocation());

    final result = await repo.getTechnicianOrders(1);

    expect(result.requests?.length, 12);
    expect(gateway.pagesAsked, [1]);
  });

  test('the orders response reads the page info', () {
    final response = OrdersResponse.fromJson({
      'data': [
        {'id': 1},
      ],
      'meta': {'current_page': 1, 'last_page': 4, 'per_page': 100},
    });

    expect(response.metaData?.lastPage, 4);
  });

  // P1-31: the report shows one row per department.
  test('the manager report shows department rows', () {
    final report = ManagerReportResponse.fromJson({
      'service_type_performance': [
        {'service_type': 1, 'label': 'Plumbing', 'total_requests': 2},
      ],
      'department_performance': [
        {
          'department_id': 7,
          'label': 'Maintenance',
          'name': {'en': 'Maintenance', 'ar': 'الصيانة'},
          'total_requests': 9,
          'completed_count': 5,
          'sla_compliance_percent': 80,
        },
      ],
    });

    final rows = performanceRows(report);
    expect(rows.single.label, 'Maintenance');
    expect(rows.single.totalRequests, 9);
  });

  test('an older server with no department rows shows service types', () {
    final report = ManagerReportResponse.fromJson({
      'service_type_performance': [
        {'service_type': 1, 'label': 'Plumbing', 'total_requests': 2},
      ],
    });

    expect(performanceRows(report).single.label, 'Plumbing');
  });

  // The API sends a department's class as service_class.
  test('a work order department reads service_class', () {
    final department = WorkOrderDepartment.fromJson({
      'id': 3,
      'name': {'en': 'Cleaning', 'ar': 'النظافة'},
      'service_class': 2,
    });

    expect(department.serviceClass, '2');
  });
}
