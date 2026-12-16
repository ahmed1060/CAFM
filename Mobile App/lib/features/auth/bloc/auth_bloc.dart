import 'dart:async';
import 'dart:math';

import 'package:bloc/bloc.dart';
import 'package:dio/dio.dart';
import 'package:equatable/equatable.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:geolocator/geolocator.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/services/firebase/app_notification.dart';
import 'package:tameer_client/core/services/firebase/fcm_service.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/auth/profile_response.dart';
import 'package:tameer_client/domain/entities/auth/security_overview_response.dart';
import 'package:tameer_client/domain/entities/auth/signup_dto.dart';
import 'package:tameer_client/domain/entities/notification/notification_content.dart';

import '../../../domain/entities/auth/login_response.dart';
import '../../../domain/entities/auth/sites_response.dart';
import '../../../domain/entities/notification/notification.dart';
import '../../../domain/respositories/auth_repo.dart';
import '../../../domain/respositories/location_repository.dart';

part 'auth_event.dart';

part 'auth_state.dart';

@injectable
class AuthBloc extends Bloc<AuthEvent, AuthState> {
  final LocationRepository _locationRepository;
  final AuthRepository _authRepository;
  User? user;
  Future<void>? _profileRead;
  Future<void>? _notificationListRead;
  Future<void>? _notificationCountRead;
  String? _pendingLoginToken;
  AuthBloc(this._authRepository, this._locationRepository)
    : super(AuthInitial()) {
    on<LoginUserEvent>(_loginWithPassword);
    on<VerifyLoginCode>(_verifyLoginCode);
    on<ResendLoginCode>(_resendLoginCode);
    on<CancelLoginChallenge>(_cancelLoginChallenge);
    on<LogoutEvent>(_logoutUser);
    on<DeleteAccountEvent>(_deleteAccount);
    on<GetMyProfileEvent>(_getMyProfile);
    on<GetSitesEvent>(_getSites);
    on<RegisterEvent>(_registerUser);
    on<ChangePasswordEvent>(_changePassword);
    on<GetNotificationListEvent>(_getNotificationList);
    on<GetNotificationCountEvent>(_getNotificationCount);
    on<MarkNotificationReadEvent>(_markNotificationRead);
    on<GetSecurityOverviewEvent>(_getSecurityOverview);
    on<ForgotPasswordEvent>(_forgotPassword);
    user = _authRepository.getUser();
  }

  FutureOr<void> _loginWithPassword(
    LoginUserEvent event,
    Emitter<AuthState> emit,
  ) async {
    if (_pendingLoginToken != null || state is AuthLoadingState) return;

    try {
      emit(AuthLoadingState());

      String fcmToken = await FcmService().getFcmToken();
      await _authRepository.saveFCMToken(fcmToken);
      final loginData = await _authRepository.loginUser(
        event.key,
        event.value,
        remember: event.remember,
      );

      if (loginData.token != null &&
          loginData.user != null &&
          loginData.user?.status == UserStatusEnum.active) {
        if (loginData.twoFactorRequired) {
          _pendingLoginToken = loginData.token;
          emit(const LoginCodeRequired());
        } else {
          await _finishLogin(loginData.token!, loginData.user!, emit);
        }
      } else {
        if (loginData.user?.status == UserStatusEnum.inactive &&
            loginData.user != null) {
          emit(LoginInActiveState(loginData.user!));
        } else {
          emit(AuthErrorState(loginData.message ?? "Something went wrong!"));
        }
      }
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
      return;
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }

  Future<void> _finishLogin(
    String token,
    User user,
    Emitter<AuthState> emit,
  ) async {
    await _authRepository.storeUser(user);
    await _authRepository.storeToken(token);
    this.user = user;
    _pendingLoginToken = null;
    // The push token, through the endpoint made for it (P1-21, MOB-08); never blocks sign-in.
    try {
      await _authRepository.registerDeviceToken();
    } catch (_) {}
    emit(LoginSuccessState(user));
  }

  Future<void> _verifyLoginCode(
    VerifyLoginCode event,
    Emitter<AuthState> emit,
  ) async {
    final token = _availableChallenge;
    if (token == null) return;

    emit(const LoginCodeRequired(LoginCodeStatus.busy));
    try {
      final session = await _authRepository.verifyLoginCode(token, event.code);
      if (session.token == null ||
          session.user == null ||
          session.twoFactorRequired) {
        emit(const LoginCodeRequired(LoginCodeStatus.failed));
        return;
      }
      await _finishLogin(session.token!, session.user!, emit);
    } on DioException catch (error) {
      _reportChallengeError(error, emit);
    } on Exception {
      emit(const LoginCodeRequired(LoginCodeStatus.failed));
    }
  }

  Future<void> _resendLoginCode(
    ResendLoginCode event,
    Emitter<AuthState> emit,
  ) async {
    final token = _availableChallenge;
    if (token == null) return;

    emit(const LoginCodeRequired(LoginCodeStatus.busy));
    try {
      await _authRepository.resendLoginCode(token);
      emit(const LoginCodeRequired(LoginCodeStatus.resent));
    } on DioException catch (error) {
      _reportChallengeError(error, emit);
    } on Exception {
      emit(const LoginCodeRequired(LoginCodeStatus.failed));
    }
  }

  Future<void> _cancelLoginChallenge(
    CancelLoginChallenge event,
    Emitter<AuthState> emit,
  ) async {
    final current = state;
    if (current is! LoginCodeRequired || current.status == LoginCodeStatus.busy)
      return;

    final token = _pendingLoginToken;
    _pendingLoginToken = null;
    emit(AuthInitial());
    if (token == null) return;

    try {
      await _authRepository.cancelLoginChallenge(token);
    } on DioException {
      // The pending token expires even if the sign-out request cannot reach the API.
    }
  }

  String? get _availableChallenge {
    final current = state;
    if (current is! LoginCodeRequired || current.status == LoginCodeStatus.busy)
      return null;
    return _pendingLoginToken;
  }

  void _reportChallengeError(DioException error, Emitter<AuthState> emit) {
    final status = switch (error.response?.statusCode) {
      401 => LoginCodeStatus.expired,
      422 => LoginCodeStatus.invalid,
      429 => LoginCodeStatus.limited,
      _ => LoginCodeStatus.failed,
    };
    if (status == LoginCodeStatus.expired) _pendingLoginToken = null;
    emit(LoginCodeRequired(status));
  }

  bool isLoggedIn() {
    user = _authRepository.getUser();
    return _authRepository.getToken().isNotEmpty;
  }

  Future<Position> getLocation() async {
    return await _locationRepository.getLocation();
  }

  // Sign-out always signs out on the device (P1-21, MOB-07): the server calls are best effort,
  // so no network or an ended session no longer leaves the user signed in.
  _logoutUser(LogoutEvent event, Emitter<AuthState> emit) async {
    emit(AuthLoadingState());
    // The logout call carries this device's push token, so the server removes it too.
    try {
      await _authRepository.logoutUser();
    } catch (_) {}
    await _authRepository.clearCache();
    try {
      await AppNotifications().signOut();
    } catch (_) {}
    user = null;
    emit(LogoutLoadedState());
  }

  Future<void> _deleteAccount(
    DeleteAccountEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      emit(AuthLoadingState());
      final res = await _authRepository.deleteAccount();
      if (res.success == true) {
        await _authRepository.clearCache();
        user = null;
        emit(LogoutLoadedState());
        return;
      }
      emit(
        AuthErrorState(
          res.message?.isNotEmpty == true
              ? res.message!
              : 'Failed to delete account',
        ),
      );
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getSites(GetSitesEvent event, Emitter<AuthState> emit) async {
    try {
      emit(AuthLoadingState());
      final results = await _authRepository.getSites(event.page);
      emit(SitesLoadedState(results.data ?? []));
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }

  FutureOr<void> _registerUser(
    RegisterEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      emit(AuthLoadingState());
      final results = await _authRepository.register(event.dto);
      if (results.user != null) {
        emit(UserRegisteredState(results.user!));
      } else {
        emit(AuthErrorState(results.message ?? "Something went wrong"));
      }
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }

  Future<void> refreshProfile() =>
      _refreshRead((completion) => GetMyProfileEvent(completion: completion));

  Future<void> refreshNotifications() => _refreshRead(
    (completion) => GetNotificationListEvent(completion: completion),
  );

  Future<void> refreshNotificationCount() => _refreshRead(
    (completion) => GetNotificationCountEvent(completion: completion),
  );

  Future<void> _refreshRead(AuthEvent Function(Completer<void>) event) {
    if (isClosed) return Future.value();
    final completion = Completer<void>();
    add(event(completion));
    return completion.future;
  }

  Future<void> _getMyProfile(
    GetMyProfileEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      await (_profileRead ??= _loadRead(
        emit,
        showLoading: event.completion == null,
        load: () async =>
            ProfileLoadedState(await _authRepository.getMyProfile()),
      ).whenComplete(() => _profileRead = null));
    } finally {
      event.completion?.complete();
    }
  }

  Future<void> _loadRead(
    Emitter<AuthState> emit, {
    required bool showLoading,
    required Future<AuthState> Function() load,
  }) async {
    final session = _authRepository.getToken();
    try {
      if (showLoading) emit(AuthLoadingState());
      final result = await load();
      if (!emit.isDone && session == _authRepository.getToken()) emit(result);
    } on Exception catch (error) {
      if (!emit.isDone && session == _authRepository.getToken()) {
        emit(AuthFailedWithException(error));
      }
    } catch (_) {
      if (!emit.isDone && session == _authRepository.getToken()) {
        emit(AuthFailedWithException(Exception()));
      }
    }
  }

  FutureOr<void> _changePassword(
    ChangePasswordEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      emit(AuthLoadingState());
      final results = await _authRepository.changePassword(
        event.currentPassword,
        event.newPassword,
        event.confirmPassword,
      );
      if (results.success == true) {
        emit(PasswordChangedState());
      } else {
        emit(AuthErrorState(results.message ?? 'Something went wrong!'));
      }
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }

  Future<void> _getNotificationList(
    GetNotificationListEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      await (_notificationListRead ??= _loadRead(
        emit,
        showLoading: event.completion == null,
        load: () async {
          final results = await _authRepository.getNotificationList();
          return NotificationListState(results.data ?? []);
        },
      ).whenComplete(() => _notificationListRead = null));
    } finally {
      event.completion?.complete();
    }
  }

  Future<void> _getNotificationCount(
    GetNotificationCountEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      await (_notificationCountRead ??= _loadRead(
        emit,
        showLoading: event.completion == null,
        load: () async {
          final results = await _authRepository.getNotificationCount();
          return NotificationCountLoadedState(results.count ?? 0);
        },
      ).whenComplete(() => _notificationCountRead = null));
    } finally {
      event.completion?.complete();
    }
  }

  FutureOr<void> _markNotificationRead(
    MarkNotificationReadEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      emit(AuthLoadingState());
      final results = await _authRepository.markNotificationRead(
        event.notification.id ?? 0,
      );
      emit(NotificationMarkLoadedState(event.notification));
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }

  FutureOr<void> _getSecurityOverview(
    GetSecurityOverviewEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      emit(AuthLoadingState());
      final results = await _authRepository.getSecurityOverview();
      emit(SecurityOverviewLoadedState(results));
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }

  FutureOr<void> _forgotPassword(
    ForgotPasswordEvent event,
    Emitter<AuthState> emit,
  ) async {
    try {
      emit(AuthLoadingState());
      final results = await _authRepository.forgotPassword(event.email);
      emit(const EmailSentLoadedState());
    } on Exception catch (e) {
      emit(AuthFailedWithException(e));
    } catch (e) {
      emit(AuthFailedWithException(Exception()));
    }
  }
}
