import 'dart:async';
import 'dart:io';

import 'package:dio/dio.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/entities/manager/assets_categories_reponse.dart';
import 'package:tameer_client/domain/entities/manager/manager_home_data.dart';
import 'package:tameer_client/domain/entities/manager/manager_report_response.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_dto.dart';
import 'package:tameer_client/domain/entities/orders/complete_order_response.dart';
import 'package:tameer_client/domain/entities/orders/incident_dto.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/domain/entities/orders/technician_stats.dart';
import 'package:tameer_client/domain/entities/requests/category_response.dart';
import 'package:tameer_client/domain/entities/requests/create_request_response.dart';
import 'package:tameer_client/domain/entities/requests/request_dto.dart';
import 'package:tameer_client/domain/entities/requests/request_stats.dart';
import 'package:tameer_client/domain/entities/requests/requests_response.dart';
import 'package:tameer_client/domain/entities/requests/show_request_response.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_analytics_response.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_home_response.dart';
import 'package:tameer_client/domain/entities/tasks/task_response.dart';
import 'package:tameer_client/domain/entities/tasks/tasks_response.dart';
import 'package:tameer_client/domain/entities/tasks/team_member_response.dart';
import '../entities/auth/login_response.dart';
import '../entities/manager/assets_response.dart';
import '../entities/manager/manager_analytices_response.dart';
import '../entities/manager/manager_dashboard_response.dart';
import '../entities/manager/ppm_plans_response.dart';
import '../entities/orders/order_response.dart';
import '../entities/orders/orders_response.dart';
import '../entities/orders/scan_qrcode_response.dart';
import '../entities/requests/upload_response.dart';
import '../gateways/local/local_gateway.dart';
import '../gateways/remote/location_gateway.dart';
import '../gateways/remote/remote_gateway.dart';

abstract class ManagerRepository {
  Future<ManagerHomeData> getManagerStats();

  Future<AssetsCategoriesReponse> getAssetsCategories();

  Future<AssetsResponse> getAssets(
    int? typeId,
    int? status,
    int? page,
    int? size,
  );

  Future<ManagerAnalyticesResponse> getManagerAnalytics();

  Future<PpmPlansResponse> getPpmPlans(String? dueFilter);

  Future<ManagerDashboardResponse> getManagerDashboard();

  Future<ManagerReportResponse> getManagerReport();

}

@Singleton(as: ManagerRepository)
class ManagerRepositoryImpl extends ManagerRepository {
  final RemoteGateway _remoteGateway;
  final LocationGateway locationGateway;

  ManagerRepositoryImpl(this._remoteGateway, this.locationGateway);

  @override
  Future<ManagerHomeData> getManagerStats() async {
    return await _remoteGateway.getManagerHomeData().getDateOrThrowException();
  }

  @override
  Future<AssetsCategoriesReponse> getAssetsCategories() async {
    return await _remoteGateway.getAssetsCategories().getDateOrThrowException();
  }

  @override
  Future<AssetsResponse> getAssets(
    int? typeId,
    int? status,
    int? page,
    int? size,
  ) async {
    return await _remoteGateway
        .getAssets(status, typeId, page, size)
        .getDateOrThrowException();
  }

  @override
  Future<ManagerAnalyticesResponse> getManagerAnalytics() async {
    return await _remoteGateway.getManagerAnalytics().getDateOrThrowException();
  }

  @override
  Future<PpmPlansResponse> getPpmPlans(String? dueFilter) async {
    return await _remoteGateway
        .getPpmPlans(dueFilter)
        .getDateOrThrowException();
  }

  @override
  Future<ManagerDashboardResponse> getManagerDashboard() async{
    return await _remoteGateway
        .getManagerDashboard()
        .getDateOrThrowException();
  }

  @override
  Future<ManagerReportResponse> getManagerReport() async{
    return await _remoteGateway
        .getManagerReport()
        .getDateOrThrowException();
  }
}
