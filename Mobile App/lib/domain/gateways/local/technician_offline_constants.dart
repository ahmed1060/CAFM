import '../../../core/utils/app_constants.dart';

/// Hive storage for technician-only offline mode (assigned work orders).
class TechnicianOfflineConstants {
  TechnicianOfflineConstants._();

  static const String hiveBoxName = AppConstants.isInternalBuild
      ? 'technician_offline_dev_v1'
      : 'technician_offline_v1';
  static const String pendingOperationsKey = '__pending_technician_ops__';
  /// Queued changes the server refused for good, kept to show the technician (P1-21).
  static const String failedOperationsKey = '__failed_technician_ops__';
  static const String statsCacheKey = '__technician_stats_cache__';
  static const String perfCacheKey = '__technician_perf_cache__';

  static String ordersCacheKey(int? workOrderType) =>
      'orders_${workOrderType ?? 'nil'}';

  static String detailKey(int orderId) => 'detail_$orderId';
}
