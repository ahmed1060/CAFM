import 'package:auto_route/annotations.dart';
import 'package:dio/dio.dart';
import 'package:retrofit/retrofit.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/domain/entities/enum_catalog_response.dart';
import 'package:tameer_client/domain/entities/general_response.dart';
import 'package:tameer_client/domain/entities/manager/assets_categories_reponse.dart';
import 'package:tameer_client/domain/entities/manager/manager_analytices_response.dart';
import 'package:tameer_client/domain/entities/manager/manager_dashboard_response.dart';
import 'package:tameer_client/domain/entities/manager/manager_report_response.dart';
import 'package:tameer_client/domain/entities/notification/notification_list_response.dart';
import 'package:tameer_client/domain/entities/orders/meter_reading.dart';
import 'package:tameer_client/domain/entities/orders/orders_response.dart';
import 'package:tameer_client/domain/entities/orders/scan_qrcode_response.dart';
import 'package:tameer_client/domain/entities/orders/technician_performance.dart';
import 'package:tameer_client/domain/entities/requests/building_response.dart';
import 'package:tameer_client/domain/entities/requests/department_response.dart';
import 'package:tameer_client/domain/entities/requests/asset_option.dart';
import 'package:tameer_client/domain/entities/requests/category_response.dart';
import 'package:tameer_client/domain/entities/requests/create_request_response.dart';
import 'package:tameer_client/domain/entities/requests/request_stats.dart';
import 'package:tameer_client/domain/entities/requests/requests_response.dart';
import 'package:tameer_client/domain/entities/requests/show_request_response.dart';
import 'package:tameer_client/domain/entities/requests/assignable_technician.dart';
import 'package:tameer_client/domain/entities/requests/site_option.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_analytics_response.dart';
import 'package:tameer_client/domain/entities/tasks/supervisor_home_response.dart';
import 'package:tameer_client/domain/entities/tasks/team_member_response.dart';

import '../../entities/auth/login_response.dart';
import '../../entities/auth/profile_response.dart';
import '../../entities/auth/security_overview_response.dart';
import '../../entities/manager/assets_response.dart';
import '../../entities/manager/manager_home_data.dart';
import '../../entities/manager/ppm_plans_response.dart';
import '../../entities/notification/notification_count_response.dart';
import '../../entities/orders/complete_order_response.dart';
import '../../entities/orders/order_response.dart';
import '../../entities/orders/technician_stats.dart';
import '../../entities/requests/floors_response.dart';
import '../../entities/requests/upload_response.dart';
import '../../entities/tasks/task_response.dart';
import '../../entities/tasks/tasks_response.dart';

part 'remote_gateway.g.dart';

@RestApi()
abstract class RemoteGateway {
  factory RemoteGateway(Dio dio, {String baseUrl}) = _RemoteGateway;

  @POST("${AppConstants.prefix}/auth/login")
  Future<HttpResponse<LoginResponse>> loginUser(
    @Body() Map<String, dynamic> credentials,
  );

  @POST("${AppConstants.prefix}/auth/2fa/verify")
  @Extra({'twoFactorChallenge': true})
  Future<HttpResponse<LoginResponse>> verifyLoginCode(
    @Header('Authorization') String authorization,
    @Body() Map<String, dynamic> payload,
  );

  @POST("${AppConstants.prefix}/auth/2fa/send")
  @Extra({'twoFactorChallenge': true})
  Future<HttpResponse<GeneralResponse>> resendLoginCode(
    @Header('Authorization') String authorization,
  );

  @POST("${AppConstants.prefix}/auth/logout")
  @Extra({'twoFactorChallenge': true})
  Future<HttpResponse<GeneralResponse>> cancelLoginChallenge(
    @Header('Authorization') String authorization,
  );

  // Sign-out sends this device's push token as `device_token`, and the server removes it
  // (P1-21, API-18; Track A's contract of 2026-12-15).
  @POST("${AppConstants.prefix}/auth/logout")
  Future<HttpResponse<GeneralResponse>> logoutUser(
    @Body() Map<String, dynamic> body,
  );

  // Push-notification device token: registered at every start while signed in and when
  // Firebase renews it (P1-21, MOB-08, API-18).
  @POST("${AppConstants.prefix}/auth/device-tokens")
  Future<HttpResponse<GeneralResponse>> registerDeviceToken(
    @Body() Map<String, dynamic> dto,
  );

  // The backend only has DELETE for this route; POST got 405 (P1-20, MOB-04, API-03).
  @DELETE("${AppConstants.prefix}/auth/delete-account")
  Future<HttpResponse<GeneralResponse>> deleteAccount();

  @GET("${AppConstants.prefix}/auth/profile")
  Future<HttpResponse<ProfileResponse>> getMyProfile();

  @GET("${AppConstants.prefix}/auth/security-overview")
  Future<HttpResponse<SecurityOverviewResponse>> getSecurityOverview();

  @POST("${AppConstants.prefix}/auth/change-password")
  Future<HttpResponse<GeneralResponse>> changePassword(
    @Body() Map<String, dynamic> credentials,
  );

  @POST("${AppConstants.prefix}/auth/forgot-password")
  Future<HttpResponse<GeneralResponse>> forgotPassword(
    @Body() Map<String, dynamic> credentials,
  );

  @GET("${AppConstants.prefix}/service-types")
  Future<HttpResponse<CategoryResponse>> serviceTypes();

  @POST("${AppConstants.prefix}/corrective-work-orders")
  Future<HttpResponse<CreateRequestResponse>> createRequest(
    @Body() Map<String, dynamic> requestDto,
  );

  @GET("${AppConstants.prefix}/corrective-work-orders/stats")
  Future<HttpResponse<RequestStats>> getRequestsStats();

  @GET("${AppConstants.prefix}/corrective-work-orders/{id}")
  Future<HttpResponse<ShowRequestResponse>> getRequest(@Path("id") int id);

  @GET("${AppConstants.prefix}/corrective-work-orders")
  Future<HttpResponse<RequestsResponse>> getRequests(
    @Query("page") int page,
    @Query("status") int? status,
  );

  // CC-35: the steps of the web's request page.
  @GET("${AppConstants.prefix}/corrective-work-orders/{id}/technicians")
  Future<HttpResponse<AssignableTechniciansResponse>> getAssignableTechnicians(
    @Path("id") int id, [
    @Query("per_page") int perPage = 100,
  ]);

  @POST("${AppConstants.prefix}/corrective-work-orders/{id}/reassign-same")
  Future<HttpResponse<GeneralResponse>> reassignSameTechnician(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/corrective-work-orders/{id}/close")
  Future<HttpResponse<GeneralResponse>> closeRequest(@Path("id") int id);

  @GET("${AppConstants.prefix}/buildings")
  Future<HttpResponse<BuildingResponse>> getBuildings([
    @Query("site_id") int? siteId,
  ]);

  // IC-22: the sites an admin can put a request at (the server's largest page).
  @GET("${AppConstants.prefix}/sites")
  Future<HttpResponse<SiteOptionsResponse>> getSiteOptions([
    @Query("per_page") int perPage = 100,
  ]);

  @GET("${AppConstants.prefix}/buildings/{buildingId}/floors")
  Future<HttpResponse<FloorResponse>> getFloors(
    @Path("buildingId") int buildingId,
  );

  // The departments a request can go to, for every role that can create one (P1-19,
  // contract C2). `/departments` needs departments.view_list, which clients don't have.
  @GET("${AppConstants.prefix}/departments/options")
  Future<HttpResponse<DepartmentResponse>> getDepartments([
    @Query("site_id") int? siteId,
  ]);

  // V7 / CAFM Industrial (S2): machines at the user's site for the request form. Every role
  // that can create a request may call these (not assets.view_*).
  @GET("${AppConstants.prefix}/assets/options")
  Future<HttpResponse<AssetOptionsResponse>> getAssetOptions(
    @Query("search") String? search,
    @Query("limit") int? limit, [
    // Changing a request's machine reads the request's own site.
    @Query("site_id") int? siteId,
    // "incident": Industrial machines only, for who may report incidents (CLS-05).
    @Query("for") String? purpose,
  ]);

  // The machine a scanned QR sticker points to (the sticker holds the asset id), with a
  // short-lived scan token; 404 when it isn't at the user's site.
  @GET("${AppConstants.prefix}/assets/lookup")
  Future<HttpResponse<AssetLookupResponse>> lookupAsset(
    @Query("id") int id, [
    @Query("site_id") int? siteId,
    @Query("for") String? purpose,
  ]);

  // V7 S2: correct a request's machine until it is closed (corrective_requests.edit).
  @PUT("${AppConstants.prefix}/corrective-work-orders/{id}/machine")
  Future<HttpResponse<GeneralResponse>> changeRequestMachine(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  // V7 S4: a machine's running-hours counter.
  @GET("${AppConstants.prefix}/assets/{id}/meter-readings")
  Future<HttpResponse<MeterReadingsResponse>> getMeterReadings(@Path("id") int assetId);

  @POST("${AppConstants.prefix}/assets/{id}/meter-readings")
  Future<HttpResponse<GeneralResponse>> recordMeterReading(
    @Path("id") int assetId,
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/media/upload")
  @MultiPart()
  Future<HttpResponse<UploadResponse>> uploadFile(
    @Part(name: "file") MultipartFile file,
  );

  @POST("${AppConstants.prefix}/media/upload-multiple")
  @MultiPart()
  Future<HttpResponse<UploadResponse>> uploadFiles(
    @Part(name: "file") List<MultipartFile> file,
  );

  // Technician

  // Paged like every list (P1-39): the caller reads each page up to `meta.last_page`.
  @GET("${AppConstants.prefix}/work-orders/my-assigned")
  Future<HttpResponse<OrdersResponse>> getTechnicianOrders(
    @Query("work_order_type") int? workOrderType,
    @Query("page") int? page,
    @Query("per_page") int? perPage,
  );

  @GET("${AppConstants.prefix}/work-orders/my-assigned/stats")
  Future<HttpResponse<TechnicianStats>> getTechnicianStats();

  @GET("${AppConstants.prefix}/work-orders/my-assigned/performance")
  Future<HttpResponse<TechnicianPerformance>> getTechnicianPerformance();

  @GET("${AppConstants.prefix}/open-ppms/{id}")
  Future<HttpResponse<OrderResponse>> getPpmOrder(@Path("id") int id);

  @GET("${AppConstants.prefix}/corrective-work-orders/{id}")
  Future<HttpResponse<OrderResponse>> getCorrective(@Path("id") int id);

  @POST("${AppConstants.prefix}/mobile/incidents")
  Future<HttpResponse<GeneralResponse>> createIncident(
    @Body() Map<String, dynamic> dto,
  );

  @PUT("${AppConstants.prefix}/work-orders/{orderId}/tasks/{id}")
  Future<HttpResponse<GeneralResponse>> markCheckList(
    @Path("id") int id,
    @Path("orderId") int orderId,
  );

  @POST("${AppConstants.prefix}/assets/scan-qr")
  Future<HttpResponse<ScanQrcodeResponse>> scanAsset(
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/corrective-work-orders/{id}/complete")
  Future<HttpResponse<CompleteOrderResponse>> completeCorrectiveOrder(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/open-ppms/{id}/complete")
  Future<HttpResponse<CompleteOrderResponse>> completePpmOrder(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/open-ppms/{id}/set-on-hold")
  Future<HttpResponse<CompleteOrderResponse>> holdPpmOrder(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/open-ppms/{id}/hold/extend")
  Future<HttpResponse<CompleteOrderResponse>> extendPpmHold(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/work-orders/{id}/set-on-hold")
  Future<HttpResponse<CompleteOrderResponse>> holdCorrectiveOrder(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  @POST("${AppConstants.prefix}/open-ppms/{id}/set-on-progress")
  Future<HttpResponse<CompleteOrderResponse>> progressPpmOrder(
    @Path("id") int id,
  );

  @POST("${AppConstants.prefix}/work-orders/{id}/set-on-progress")
  Future<HttpResponse<CompleteOrderResponse>> progressCorrectiveOrder(
    @Path("id") int id,
  );

  ////// Supervisor
  @GET("${AppConstants.prefix}/supervisor/home")
  Future<HttpResponse<SupervisorHomeResponse>> getSupervisorHomeData();

  @GET("${AppConstants.prefix}/supervisor/members")
  Future<HttpResponse<TeamMemberResponse>> getTeamMembers();

  @GET("${AppConstants.prefix}/supervisor/analytics")
  Future<HttpResponse<SupervisorAnalyticsResponse>> getSupervisorAnalytics();

  @GET("${AppConstants.prefix}/supervisor/tasks")
  Future<HttpResponse<TasksResponse>> getAllTasks(
    @Query("filter") String? status,
    @Query("page") int? page,
    @Query("per_page") int? size,
  );

  @GET("${AppConstants.prefix}/supervisor/task-details/{id}")
  Future<HttpResponse<TaskResponse>> getTaskDetails(@Path("id") int id);

  @POST("${AppConstants.prefix}/work-orders/{id}/assign")
  Future<HttpResponse<GeneralResponse>> assignTask(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  // Corrective work orders are assigned here; work-orders/{id}/assign takes PPMs only
  // (P1-20, API-01).
  @POST("${AppConstants.prefix}/corrective-work-orders/{id}/assign")
  Future<HttpResponse<GeneralResponse>> assignCorrectiveTask(
    @Path("id") int id,
    @Body() Map<String, dynamic> dto,
  );

  ////// Manager
  @GET("${AppConstants.prefix}/manager/home")
  Future<HttpResponse<ManagerHomeData>> getManagerHomeData();

  // Every fixed list (statuses, types, priorities …) with its names (CLS-12, IC-15).
  @GET("${AppConstants.prefix}/meta/enums")
  Future<HttpResponse<EnumCatalogResponse>> getEnumCatalog();

  @GET("${AppConstants.prefix}/asset-categories?level=category")
  Future<HttpResponse<AssetsCategoriesReponse>> getAssetsCategories();

  @GET("${AppConstants.prefix}/assets")
  Future<HttpResponse<AssetsResponse>> getAssets(
    @Query("status") int? status,
    // The category with everything under it.
    @Query("category_id") int? categoryId,
    @Query("page") int? page,
    @Query("per_page") int? size,
  );

  @GET("${AppConstants.prefix}/manager/analytics")
  Future<HttpResponse<ManagerAnalyticesResponse>> getManagerAnalytics();

  @GET("${AppConstants.prefix}/ppm-plans")
  Future<HttpResponse<PpmPlansResponse>> getPpmPlans(
    @Query("due_filter") String? dueFilter, // due_this_week ,upcoming
  );

  @GET("${AppConstants.prefix}/reports/dashboard")
  Future<HttpResponse<ManagerDashboardResponse>> getManagerDashboard();

  @GET("${AppConstants.prefix}/reports/analytics")
  Future<HttpResponse<ManagerReportResponse>> getManagerReport();

  @GET("${AppConstants.prefix}/notifications")   // ?is_read=2 get unread only
  Future<HttpResponse<NotificationListResponse>> getNotificationList();

  @GET("${AppConstants.prefix}/notifications/unread-count")
  Future<HttpResponse<NotificationCountResponse>> getUnReadCount();

  @PATCH("${AppConstants.prefix}/notifications/{id}/read")
  Future<HttpResponse<GeneralResponse>> markNotificationAsRead(@Path("id") int id);
}
