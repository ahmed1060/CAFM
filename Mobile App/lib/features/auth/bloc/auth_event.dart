part of 'auth_bloc.dart';

abstract class AuthEvent extends Equatable {
  const AuthEvent();
}

class LoginUserEvent extends AuthEvent {
  final String key;
  final String value;

  /// Keep this sign-in for 30 days instead of 7 (P1-14).
  final bool remember;

  const LoginUserEvent(this.key, this.value, {this.remember = false});

  @override
  List<Object?> get props => [key, value, remember];
}

class VerifyLoginCode extends AuthEvent {
  final String code;

  const VerifyLoginCode(this.code);

  @override
  List<Object?> get props => [code];
}

class ResendLoginCode extends AuthEvent {
  const ResendLoginCode();

  @override
  List<Object?> get props => [];
}

class CancelLoginChallenge extends AuthEvent {
  const CancelLoginChallenge();

  @override
  List<Object?> get props => [];
}

class ChangePasswordEvent extends AuthEvent {
  final String currentPassword;
  final String newPassword;
  final String confirmPassword;

  const ChangePasswordEvent(
    this.currentPassword,
    this.newPassword,
    this.confirmPassword,
  );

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
  const GetMyProfileEvent({this.completion});

  final Completer<void>? completion;

  @override
  List<Object?> get props => [completion];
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
  const GetNotificationListEvent({this.completion});

  final Completer<void>? completion;

  @override
  List<Object?> get props => [completion];
}

class GetNotificationCountEvent extends AuthEvent {
  const GetNotificationCountEvent({this.completion});

  final Completer<void>? completion;

  @override
  List<Object?> get props => [completion];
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
