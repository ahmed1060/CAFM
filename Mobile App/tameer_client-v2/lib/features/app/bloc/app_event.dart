// lib/features/app/presentation/bloc/app_event.dart
part of 'app_bloc.dart';

abstract class AppEvent extends Equatable {
  const AppEvent();

  @override
  List<Object> get props => [];
}

class ChangeThemeEvent extends AppEvent {
  final ThemeMode themeMode;

  const ChangeThemeEvent(this.themeMode);

  @override
  List<Object> get props => [themeMode];
}

class ChangeLanguageEvent extends AppEvent {
  final Locale locale;

  const ChangeLanguageEvent(this.locale);

  @override
  List<Object> get props => [locale];
}
class ChangeNotificationCountEvent extends AppEvent {
  final int count;

  const ChangeNotificationCountEvent(this.count);

  @override
  List<Object> get props => [count];
}