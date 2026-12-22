import 'package:auto_route/auto_route.dart';
import 'package:awesome_dialog/awesome_dialog.dart';
import 'package:flutter/material.dart' hide ModalBottomSheetRoute;
import 'package:flutter_bloc/flutter_bloc.dart';

import '../../core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../core/utils/response_extension.dart';
import '../../l10n/app_localizations.dart';
import '../auth/bloc/auth_bloc.dart';

class AlertMessages {
  final BuildContext _context;

  AlertMessages(this._context);

  showError(Exception exception) {
    // The role may no longer use the app: show why, then sign out.
    if (exception is MobileAccessDeniedException) {
      _showExpiredSessionAlert(
        exception.message ?? AppLocalizations.of(_context)!.forbidden_exception,
        _context,
      );
      return;
    }
    // The server's own message when it gave one (P1-20, MOB-03).
    final serverText = exception is ServerMessageException ? exception.message : null;
    if (serverText != null && serverText.trim().isNotEmpty) {
      _showAlert(serverText);
      return;
    }
    switch (exception.runtimeType) {
      case ForbiddenException:
        _showAlert(AppLocalizations.of(_context)!.forbidden_exception);
        break;
      case ConflictException:
        _showAlert(AppLocalizations.of(_context)!.conflict_exception);
        break;
      case UnKnownException:
        _showAlert(AppLocalizations.of(_context)!.unknown_exception);
        break;
      case InternalServerErrorException:
        _showAlert(AppLocalizations.of(_context)!.internal_server_error);
        break;
      case NotFoundedException:
        _showAlert(AppLocalizations.of(_context)!.not_found_exception);
        break;
      case UnauthorizedException:
        _showAlert(AppLocalizations.of(_context)!.unauthorized_exception);
        _context.router.replaceAll([LoginRoute()]);
        break;
      case ValidationException:
        _showAlert(AppLocalizations.of(_context)!.unknown_exception);
        break;
      case LimitException:
        _showAlert(AppLocalizations.of(_context)!.limit_exception);
        break;
      case RecordExpiredException:
        _showAlert(AppLocalizations.of(_context)!.record_exception);
        break;
      case CantReachServerException:
        _showAlert(AppLocalizations.of(_context)!.cant_reach_exception);
        break;
      case CantGetLocation:
        _showAlert(AppLocalizations.of(_context)!.location_exception);
        break;
      default:
        _showAlert(
            AppLocalizations.of(_context)!.dialog_msg_some_thing_went_wrong);
        break;
    }
  }

  showErrorMessage(String message) => _showAlert(message);

  showErrorExpiredSessionMessage(String message) =>
      _showExpiredSessionAlert(message, _context);

  // showErrorPermissionLocation(String message) =>
  //     _showExpiredPermissionLocationAlert(message, _context);

  _showAlert(String message) {
    AwesomeDialog(
      context: _context,
      dialogType: DialogType.error,
      animType: AnimType.rightSlide,
      title: AppLocalizations.of(_context)!.dialog_msg_sorry,
      desc: message,
      descTextStyle: TextStyle(height: 1.5),
      btnOkText: AppLocalizations.of(_context)!.button_ok,
      btnOkOnPress: () {},
      btnOkColor: AppColors.primary,
      headerAnimationLoop: true,
    ).show();
  }

  _showExpiredSessionAlert(String message, BuildContext context,) {
    AwesomeDialog(
      context: _context,
      dismissOnTouchOutside: false,
      dismissOnBackKeyPress: false,
      dialogType: DialogType.error,
      animType: AnimType.rightSlide,
      title: AppLocalizations.of(_context)!.dialog_msg_sorry,
      desc: message,
      descTextStyle: TextStyle(height: 1.5),
      btnOkText: AppLocalizations.of(_context)!.button_ok,
      btnOkOnPress: () {
        _context.router.replaceAll([LoginRoute()]);
        context.read<AuthBloc>().add(LogoutEvent());
      },
      btnOkColor:  AppColors.primary,
      headerAnimationLoop: true,
    ).show();
  }

  //
  // _showExpiredPermissionLocationAlert(String message, BuildContext context) {
  //   AwesomeDialog(
  //     context: _context,
  //     dismissOnTouchOutside: false,
  //     dismissOnBackKeyPress: false,
  //     dialogType: DialogType.error,
  //     animType: AnimType.rightSlide,
  //     title: AppLocalizations.of(_context)!.dialog_msg_sorry,
  //     desc: message,
  //     descTextStyle: TextStyle(height: 1.5),
  //     btnOkText: AppLocalizations.of(_context)!.button_ok,
  //     btnOkOnPress: () async {
  //       await Geolocator.openAppSettings();
  //     },
  //     btnOkColor: colorPrimary,
  //     headerAnimationLoop: true,
  //   ).show();
  // }

  showInfoMessage(String message, {String? title, String? buttonTitle}) {
    AwesomeDialog(
      context: _context,
      dialogType: DialogType.info,
      animType: AnimType.rightSlide,
      title: title ?? AppLocalizations.of(_context)!.dialog_msg_sorry,
      desc: message,
      descTextStyle: TextStyle(height: 1.5),
      btnOkText: buttonTitle ?? AppLocalizations.of(_context)!.button_ok,
      btnOkOnPress: () {},
      btnOkColor:  AppColors.primary,
      headerAnimationLoop: true,
    ).show();
  }

  showWarningDialog(String? message, {String? title, String? buttonTitle}) {
    AwesomeDialog(
      context: _context,
      dialogType: DialogType.warning,
      animType: AnimType.rightSlide,
      desc: message,
      title: title,
      descTextStyle: TextStyle(height: 1.5),
      dismissOnTouchOutside: false,
      dismissOnBackKeyPress: false,
      btnOkText: buttonTitle ?? AppLocalizations.of(_context)!.button_ok,
      btnOkOnPress: () {},
      btnOkColor:  AppColors.primary,
      headerAnimationLoop: true,
    ).show();
  }

  showAlertSuccess(String? message,
      {String? title, String? buttonTitle, bool onlyBack = false, int? data}) {
    AwesomeDialog(
      context: _context,
      dialogType: DialogType.success,
      animType: AnimType.rightSlide,
      desc: message,
      title: title,
      descTextStyle: TextStyle(height: 1.5),
      dismissOnTouchOutside: false,
      dismissOnBackKeyPress: false,
      btnOkText: buttonTitle ?? AppLocalizations.of(_context)!.button_ok,
      btnOkOnPress: () {
        if (onlyBack) {
          _context.router.back();
        } else {
          _context.router.replaceAll([const MainRoute()]);
        }
      },
      btnOkColor:  AppColors.primary,
      headerAnimationLoop: true,
    ).show();
  }

  showConfirmDialog(String? message,
      {String? title, String? buttonTitle, required Function() onPressOk}) {
    AwesomeDialog(
      context: _context,
      dialogType: DialogType.question,
      animType: AnimType.rightSlide,
      desc: message,
      title: title,
      descTextStyle: TextStyle(height: 1.5),
      dismissOnTouchOutside: false,
      dismissOnBackKeyPress: false,
      btnOkText: AppLocalizations.of(_context)!.button_yes,
      btnOkOnPress: () {
        onPressOk();
      },
      btnCancelText: AppLocalizations.of(_context)!.button_no,
      btnCancelOnPress: () {},
      btnOkColor:  AppColors.primary,
      headerAnimationLoop: true,
    ).show();
  }
}
