// lib/features/app/presentation/bloc/app_bloc.dart
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:equatable/equatable.dart';
import 'package:injectable/injectable.dart';
import 'package:tameer_client/core/utils/app_constants.dart';

part 'app_event.dart';
part 'app_state.dart';

@injectable
class AppBloc extends Bloc<AppEvent, AppState> {
  AppBloc() : super( AppState(locale: AppConstants.getSystemLocale())) {
    on<ChangeThemeEvent>(_onChangeTheme);
    on<ChangeLanguageEvent>(_onChangeLanguage);
    on<ChangeNotificationCountEvent>(_onChangeNotificationCount);
  }

  void _onChangeTheme(ChangeThemeEvent event, Emitter<AppState> emit) {
    emit(state.copyWith(themeMode: event.themeMode));
  }

  void _onChangeLanguage(ChangeLanguageEvent event, Emitter<AppState> emit) {
    emit(state.copyWith(locale: event.locale));
  }

  void _onChangeNotificationCount(ChangeNotificationCountEvent event,
      Emitter<AppState> emit) {
    emit(state.copyWith(unreadCount: event.count));
  }
}