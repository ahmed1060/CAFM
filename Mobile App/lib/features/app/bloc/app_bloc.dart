// lib/features/app/presentation/bloc/app_bloc.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/domain/gateways/local/local_gateway.dart';

part 'app_event.dart';
part 'app_state.dart';

// One AppBloc for the whole app (P1-20, MOB-11): the request headers read the same language the
// screens show. It was a factory, so every request built a new bloc on the device language.
@lazySingleton
class AppBloc extends Bloc<AppEvent, AppState> {
  final LocalGateway _localGateway;

  AppBloc(this._localGateway) : super(AppState(locale: _startLocale(_localGateway))) {
    on<ChangeThemeEvent>(_onChangeTheme);
    on<ChangeLanguageEvent>(_onChangeLanguage);
    on<ChangeNotificationCountEvent>(_onChangeNotificationCount);
  }

  void _onChangeTheme(ChangeThemeEvent event, Emitter<AppState> emit) {
    emit(state.copyWith(themeMode: event.themeMode));
  }

  // The language the user chose last time, else the device's.
  static Locale _startLocale(LocalGateway localGateway) {
    if (localGateway.hasSavedLanguage()) {
      return Locale(localGateway.getSavedLanguage());
    }
    return AppConstants.getSystemLocale();
  }

  Future<void> _onChangeLanguage(
    ChangeLanguageEvent event,
    Emitter<AppState> emit,
  ) async {
    await _localGateway.saveLanguage(event.locale.languageCode);
    emit(state.copyWith(locale: event.locale));
  }

  void _onChangeNotificationCount(ChangeNotificationCountEvent event,
      Emitter<AppState> emit) {
    emit(state.copyWith(unreadCount: event.count));
  }
}