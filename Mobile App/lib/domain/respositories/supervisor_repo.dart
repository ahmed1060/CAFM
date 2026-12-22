import 'dart:async';
import 'dart:io';

import 'package:dio/dio.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/core/utils/response_extension.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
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
import '../entities/orders/order_response.dart';
import '../entities/orders/orders_response.dart';
import '../entities/orders/scan_qrcode_response.dart';
import '../entities/requests/upload_response.dart';
import '../gateways/local/local_gateway.dart';
import '../gateways/remote/location_gateway.dart';
import '../gateways/remote/remote_gateway.dart';

abstract class SupervisorRepository {
  Future<SupervisorHomeResponse> getSupervisorStats();

  Future<TeamMemberResponse> getTeamMembers();

  Future<SupervisorAnalyticsResponse> getSupervisorAnalytics();

  Future<TasksResponse> getAllTasks(String? status, int? page, int? size);

  Future<TaskResponse> getTaskDetails(int id);

  Future<GeneralResponse> assignTask(int id, int assignTo, {int? workOrderType});
}

@Singleton(as: SupervisorRepository)
class SupervisorRepositoryImpl extends SupervisorRepository {
  final RemoteGateway _remoteGateway;
  final LocationGateway locationGateway;

  SupervisorRepositoryImpl(this._remoteGateway, this.locationGateway);

  @override
  Future<SupervisorHomeResponse> getSupervisorStats() async {
    return await _remoteGateway
        .getSupervisorHomeData()
        .getDateOrThrowException();
  }

  @override
  Future<TeamMemberResponse> getTeamMembers() async {
    return await _remoteGateway.getTeamMembers().getDateOrThrowException();
  }

  @override
  Future<TasksResponse> getAllTasks(
    String? status,
    int? page,
    int? size,
  ) async {
    return await _remoteGateway
        .getAllTasks(status, page, size)
        .getDateOrThrowException();
  }

  @override
  Future<SupervisorAnalyticsResponse> getSupervisorAnalytics() async {
    return await _remoteGateway
        .getSupervisorAnalytics()
        .getDateOrThrowException();
  }

  @override
  Future<GeneralResponse> assignTask(int id, int assignTo, {int? workOrderType}) async {
    final body = {"assigned_to": assignTo};
    // Corrective work orders have their own assign endpoint (P1-20, API-01).
    if (workOrderType == WorkOrderTypeEnum.corrective.id) {
      return await _remoteGateway
          .assignCorrectiveTask(id, body)
          .getDateOrThrowException();
    }
    return await _remoteGateway.assignTask(id, body).getDateOrThrowException();
  }

  @override
  Future<TaskResponse> getTaskDetails(int id) async {
    return await _remoteGateway.getTaskDetails(id).getDateOrThrowException();
  }
}
