// lib/features/app/presentation/bloc/app_state.dart
part of 'app_bloc.dart';

class AppState extends Equatable {
  final ThemeMode themeMode;
  final Locale locale;
  final int unreadNotificationsCount;
  const AppState({
    this.themeMode = ThemeMode.system,
    required this.locale,
    this.unreadNotificationsCount = 0,
  });

  AppState copyWith({
    ThemeMode? themeMode,
    Locale? locale,
    int? unreadCount,
  }) {
    return AppState(
      themeMode: themeMode ?? this.themeMode,
      locale: locale ?? this.locale,
      unreadNotificationsCount: unreadCount ?? unreadNotificationsCount
    );
  }

  @override
  List<Object> get props => [themeMode, locale,unreadNotificationsCount];
}