// lib/core/di/injection_container.dart
import 'dart:io';

import 'package:connectivity_plus/connectivity_plus.dart';
import 'package:dio/dio.dart';
import 'package:get_it/get_it.dart';
import 'package:injectable/injectable.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../../domain/gateways/local/local_gateway.dart';
import '../../domain/gateways/remote/header_interceptor.dart';
import '../services/network_debug_status.dart';
import '../../domain/gateways/remote/remote_gateway.dart';
import '../utils/app_constants.dart';
import 'injection_container.config.dart';

final getIt = GetIt.instance;

@InjectableInit(
  initializerName: 'init',
  preferRelativeImports: true,
  asExtension: true,
)
Future<void> configureDependencies() async => getIt.init();

@module
abstract class RegisterModule {
  @lazySingleton
  Connectivity get connectivity => Connectivity();

  @lazySingleton
  Dio get dio {
    final dio = Dio(
      BaseOptions(
        connectTimeout: const Duration(seconds: 30),
        receiveTimeout: const Duration(seconds: 30),
        // Photo uploads over a weak mobile connection need longer than 30 s (MOB-20).
        sendTimeout: const Duration(seconds: 120),
      ),
    );

    final refreshDio = Dio(
      BaseOptions(
        connectTimeout: const Duration(seconds: 30),
        receiveTimeout: const Duration(seconds: 30),
        sendTimeout: const Duration(seconds: 30),
      ),
    );
    dio.interceptors.add(HeaderInterceptor(dio: dio, refreshDio: refreshDio));
    if (AppConstants.isInternalBuild && Platform.isAndroid) {
      dio.interceptors.add(NetworkDebugStatus(() {
        final local = getIt<LocalGateway>();
        final token = local.getToken();
        if (token.isEmpty || local.getUser()?.roleId != 'super_admin') {
          return null;
        }
        return token;
      }));
    }

    return dio;
  }
  @singleton
  RemoteGateway get wissixGateway =>
      RemoteGateway(dio, baseUrl: AppConstants.baseUrl);

  @preResolve // if you need to pre resolve the value
  Future<SharedPreferences> get prefs => SharedPreferences.getInstance();
}
