part of 'auth_bloc.dart';

abstract class AuthState extends Equatable {
  const AuthState();
}

class AuthInitial extends AuthState {
  @override
  List<Object> get props => [];
}

enum LoginCodeStatus { ready, busy, resent, invalid, limited, expired, failed }

class LoginCodeRequired extends AuthState {
  const LoginCodeRequired([this.status = LoginCodeStatus.ready]);

  final LoginCodeStatus status;

  @override
  List<Object?> get props => [status];
}

class LoginSuccessState extends AuthState {
  final User user;

  const LoginSuccessState(this.user);

  @override
  List<Object?> get props => [user];
}

class ProfileLoadedState extends AuthState {
  final ProfileResponse profileResponse;
  const ProfileLoadedState(this.profileResponse);

  @override
  List<Object?> get props => [profileResponse];
}

class LoginInActiveState extends AuthState {
  final User user;

  const LoginInActiveState(this.user);

  @override
  List<Object?> get props => [user];
}

class AuthErrorState extends AuthState {
  final String error;

  const AuthErrorState(this.error);

  @override
  List<Object?> get props => [error];
}

class AuthLoadingState extends AuthState {
  @override
  List<Object?> get props => [];
}

class AuthFailedWithException extends AuthState {
  final Exception exception;

  const AuthFailedWithException(this.exception);

  @override
  List<Object> get props => [exception];
}

class TokenSuccessState extends AuthState {
  final String token;

  const TokenSuccessState(this.token);

  @override
  List<Object?> get props => [token];
}

class LogoutLoadedState extends AuthState {
  @override
  List<Object> get props => [];
}

class PasswordChangedState extends AuthState {
  @override
  List<Object> get props => [];
}

class SitesLoadedState extends AuthState {
  final List<RegisterSite> list;

  const SitesLoadedState(this.list);

  @override
  List<Object> get props => [list];
}

class UserRegisteredState extends AuthState {
  final User user;

  const UserRegisteredState(this.user);

  @override
  List<Object> get props => [];
}

class NotificationListState extends AuthState {
  final List<Notification> list;

  const NotificationListState(this.list);

  @override
  List<Object> get props => [list];
}
class NotificationMarkLoadedState extends AuthState {
  final Notification notification;
  const NotificationMarkLoadedState(this.notification);

  @override
  List<Object> get props => [notification];
}
class NotificationCountLoadedState extends AuthState {
  final int count;
  const NotificationCountLoadedState(this.count);

  @override
  List<Object> get props => [count];
}

class SecurityOverviewLoadedState extends AuthState {
  final SecurityOverviewResponse overview;

  const SecurityOverviewLoadedState(this.overview);

  @override
  List<Object> get props => [override];
}

class EmailSentLoadedState extends AuthState {
  const EmailSentLoadedState();

  @override
  List<Object> get props => [];
}
