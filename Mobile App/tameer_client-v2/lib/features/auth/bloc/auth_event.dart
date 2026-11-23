part of 'auth_bloc.dart';

abstract class AuthEvent extends Equatable {
  const AuthEvent();
}

class LoginUserEvent extends AuthEvent {
  final String key;
  final String value;

  const LoginUserEvent(this.key, this.value);

  @override
  List<Object?> get props => [key, value];
}

class ChangePasswordEvent extends AuthEvent {
  final String currentPassword;
  final String newPassword;
  final String confirmPassword;

  const ChangePasswordEvent(
      this.currentPassword, this.newPassword, this.confirmPassword);

  @override
  List<Object?> get props => [currentPassword, newPassword, confirmPassword];
}

class LogoutEvent extends AuthEvent {
  const LogoutEvent();

  @override
  List<Object?> get props => [];
}

class DeleteAccountEvent extends AuthEvent {
  const DeleteAccountEvent();

  @override
  List<Object?> get props => [];
}

class GetMyProfileEvent extends AuthEvent {
  const GetMyProfileEvent();

  @override
  List<Object?> get props => [];
}

class GetSitesEvent extends AuthEvent {
  final int page;

  const GetSitesEvent(this.page);

  @override
  List<Object?> get props => [page];
}

class RegisterEvent extends AuthEvent {
  final SignupDto dto;

  const RegisterEvent(this.dto);

  @override
  List<Object?> get props => [dto];
}

class CheckDeviceEvent extends AuthEvent {
  const CheckDeviceEvent();

  @override
  List<Object?> get props => [];
}

class AddDeviceEvent extends AuthEvent {
  const AddDeviceEvent();

  @override
  List<Object?> get props => [];
}

class LogoutExpiredSessionEvent extends AuthEvent {
  const LogoutExpiredSessionEvent();

  @override
  List<Object?> get props => [];
}
class GetNotificationListEvent extends AuthEvent {
  const GetNotificationListEvent();

  @override
  List<Object?> get props => [];
}

class GetNotificationCountEvent extends AuthEvent {
  const GetNotificationCountEvent();

  @override
  List<Object?> get props => [];
}
class MarkNotificationReadEvent extends AuthEvent {
  final Notification notification;
  const MarkNotificationReadEvent(this.notification);

  @override
  List<Object?> get props => [notification];
}
class ForgotPasswordEvent extends AuthEvent {
  final String email;
  const ForgotPasswordEvent(this.email);

  @override
  List<Object?> get props => [email];
}

class GetSecurityOverviewEvent extends AuthEvent {
  const GetSecurityOverviewEvent();

  @override
  List<Object?> get props => [];
}
