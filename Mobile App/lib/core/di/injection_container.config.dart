// GENERATED CODE - DO NOT MODIFY BY HAND
// dart format width=80

// **************************************************************************
// InjectableConfigGenerator
// **************************************************************************

// ignore_for_file: type=lint
// coverage:ignore-file

// ignore_for_file: no_leading_underscores_for_library_prefixes
import 'package:connectivity_plus/connectivity_plus.dart' as _i895;
import 'package:dio/dio.dart' as _i361;
import 'package:get_it/get_it.dart' as _i174;
import 'package:injectable/injectable.dart' as _i526;
import 'package:shared_preferences/shared_preferences.dart' as _i460;

import '../../domain/gateways/local/local_gateway.dart' as _i579;
import '../../domain/gateways/local/technician_offline_store.dart' as _i602;
import '../../domain/gateways/remote/location_gateway.dart' as _i37;
import '../../domain/gateways/remote/remote_gateway.dart' as _i758;
import '../../domain/respositories/auth_repo.dart' as _i923;
import '../../domain/respositories/location_repository.dart' as _i403;
import '../../domain/respositories/manager_repo.dart' as _i858;
import '../../domain/respositories/request_repo.dart' as _i292;
import '../../domain/respositories/supervisor_repo.dart' as _i298;
import '../../domain/respositories/technician_work_orders_repository.dart'
    as _i1045;
import '../../features/app/bloc/app_bloc.dart' as _i744;
import '../../features/auth/bloc/auth_bloc.dart' as _i55;
import '../../features/requests/bloc/request_bloc.dart' as _i673;
import '../../features/Roles/manager/bloc/manager_bloc.dart' as _i662;
import '../../features/Roles/supervisor/tasks/bloc/tasks_bloc.dart' as _i812;
import '../../features/Roles/technician/orders/bloc/orders_bloc.dart' as _i1058;
import '../network/network_info.dart' as _i932;
import '../routes/app_router.dart' as _i629;
import '../services/technician_offline_sync_coordinator.dart' as _i787;
import '../utils/app_logger.dart' as _i924;
import 'injection_container.dart' as _i809;

extension GetItInjectableX on _i174.GetIt {
  // initializes the registration of main-scope dependencies inside of GetIt
  Future<_i174.GetIt> init({
    String? environment,
    _i526.EnvironmentFilter? environmentFilter,
  }) async {
    final gh = _i526.GetItHelper(this, environment, environmentFilter);
    final registerModule = _$RegisterModule();
    await gh.factoryAsync<_i460.SharedPreferences>(
      () => registerModule.prefs,
      preResolve: true,
    );
    gh.lazySingleton<_i629.AppRouter>(() => _i629.AppRouter());
    gh.singleton<_i758.RemoteGateway>(() => registerModule.wissixGateway);
    gh.lazySingleton<_i895.Connectivity>(() => registerModule.connectivity);
    gh.lazySingleton<_i361.Dio>(() => registerModule.dio);
    gh.lazySingleton<_i602.TechnicianOfflineStore>(
      () => _i602.TechnicianOfflineStore(),
    );
    gh.singleton<_i579.LocalGateway>(
      () => _i579.LocalGatewayImpl(gh<_i460.SharedPreferences>()),
    );
    gh.lazySingleton<_i744.AppBloc>(
      () => _i744.AppBloc(gh<_i579.LocalGateway>()),
    );
    gh.singleton<_i923.AuthRepository>(
      () => _i923.AuthRepositoryImpl(
        gh<_i758.RemoteGateway>(),
        gh<_i579.LocalGateway>(),
        gh<_i602.TechnicianOfflineStore>(),
      ),
    );
    gh.factory<_i924.AppLogger>(() => _i924.AppLoggerImpl());
    gh.lazySingleton<_i932.NetworkInfo>(
      () => _i932.NetworkInfoImpl(gh<_i895.Connectivity>()),
    );
    gh.lazySingleton<_i37.LocationGateway>(() => _i37.LocationGatewayImpl());
    gh.lazySingleton<_i403.LocationRepository>(
      () => _i403.LocationRepositoryImpl(gh<_i37.LocationGateway>()),
    );
    gh.singleton<_i858.ManagerRepository>(
      () => _i858.ManagerRepositoryImpl(
        gh<_i758.RemoteGateway>(),
        gh<_i37.LocationGateway>(),
      ),
    );
    gh.singleton<_i298.SupervisorRepository>(
      () => _i298.SupervisorRepositoryImpl(
        gh<_i758.RemoteGateway>(),
        gh<_i37.LocationGateway>(),
      ),
    );
    gh.factory<_i662.ManagerBloc>(
      () => _i662.ManagerBloc(gh<_i858.ManagerRepository>()),
    );
    gh.factory<_i812.TasksBloc>(
      () => _i812.TasksBloc(gh<_i298.SupervisorRepository>()),
    );
    gh.singleton<_i292.RequestRepository>(
      () => _i292.RequestRepositoryImpl(
        gh<_i758.RemoteGateway>(),
        gh<_i37.LocationGateway>(),
      ),
    );
    gh.factory<_i673.RequestBloc>(
      () => _i673.RequestBloc(
        gh<_i292.RequestRepository>(),
        gh<_i932.NetworkInfo>(),
      ),
    );
    gh.factory<_i55.AuthBloc>(
      () => _i55.AuthBloc(
        gh<_i923.AuthRepository>(),
        gh<_i403.LocationRepository>(),
      ),
    );
    gh.singleton<_i1045.TechnicianWorkOrdersRepository>(
      () => _i1045.TechnicianWorkOrdersRepositoryImpl(
        gh<_i292.RequestRepository>(),
        gh<_i602.TechnicianOfflineStore>(),
        gh<_i932.NetworkInfo>(),
      ),
    );
    gh.singleton<_i787.TechnicianOfflineSyncCoordinator>(
      () => _i787.TechnicianOfflineSyncCoordinator(
        gh<_i1045.TechnicianWorkOrdersRepository>(),
        gh<_i895.Connectivity>(),
        gh<_i932.NetworkInfo>(),
      ),
    );
    gh.factory<_i1058.OrdersBloc>(
      () => _i1058.OrdersBloc(gh<_i1045.TechnicianWorkOrdersRepository>()),
    );
    return this;
  }
}

class _$RegisterModule extends _i809.RegisterModule {}
