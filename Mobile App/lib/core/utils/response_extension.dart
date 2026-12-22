import 'package:dio/dio.dart';
import 'package:retrofit/dio.dart';

import '../di/injection_container.dart';
import 'app_logger.dart';

extension ResponseOrError<T> on Future<HttpResponse<T>> {
  Future<T> getDateOrThrowException() async {
    return then((value) => value.data).catchError((Object obj) {
      if (obj is DioException) {
        getIt<AppLogger>().error((obj));
        if (obj.type == DioExceptionType.connectionTimeout ||
            obj.type == DioExceptionType.receiveTimeout ||
            obj.type == DioExceptionType.sendTimeout) {
          throw ConnectionTimeOut();
        } else if (obj.type == DioExceptionType.badResponse) {
          handleAppException(obj.response);
          getIt<AppLogger>().fatalError("DIO ERROR ${obj.response}");
        } else if (obj.type == DioExceptionType.unknown) {
          throw CantReachServerException();
        } else if (obj.type == DioExceptionType.connectionError) {
          throw CantReachServerException();
        } else {
          getIt<AppLogger>().fatalError("$obj ${obj.runtimeType}");
          throw obj;
        }
      } else {
        throw UnKnownException();
      }
    });
  }
}

/// The server's own words for a failed request (P1-20, MOB-03, API-02): the first per-field
/// message of a Laravel validation error, else its `message`. Null when the body has neither.
String? serverMessage(dynamic body) {
  if (body is! Map) return null;
  final errors = body['errors'];
  if (errors is Map) {
    for (final value in errors.values) {
      if (value is List && value.isNotEmpty && value.first is String) {
        return value.first as String;
      }
      if (value is String && value.isNotEmpty) return value;
    }
  }
  final message = body['message'];
  return message is String && message.trim().isNotEmpty ? message : null;
}

Map<String, List<String>> _fieldErrors(dynamic body) {
  final result = <String, List<String>>{};
  final errors = body is Map ? body['errors'] : null;
  if (errors is Map) {
    errors.forEach((field, value) {
      if (value is List) {
        result['$field'] = value.whereType<String>().toList();
      } else if (value is String) {
        result['$field'] = [value];
      }
    });
  }
  return result;
}

void handleAppException(Response? errorResponse) {
  final body = errorResponse?.data;
  switch (errorResponse?.statusCode) {
    case 403:
      // The role's mobile.access switch is off: the server signs nothing more in from the app.
      if (body is Map && body['code'] == MobileAccessDeniedException.code) {
        throw MobileAccessDeniedException(serverMessage(body));
      }
      throw ForbiddenException(serverMessage(body));

    case 409:
      throw ConflictException(serverMessage(body));

    case 501:
      throw UnKnownException();

    case 500:
      throw InternalServerErrorException();

    // Only a 401 means the session is gone (and sends the user to sign-in).
    case 401:
      throw UnauthorizedException();

    // Validation and business-rule failures: show the server's message, stay on the screen.
    case 422:
      throw ValidationException(serverMessage(body), _fieldErrors(body));

    case 404:
      throw NotFoundedException();

    case 429:
      throw LimitException(serverMessage(body));

    case 498:
      throw RecordExpiredException();

    case 400:
      throw UnKnownException(serverMessage(body));

    default:
      throw HttpException(
        errorResponse?.statusCode,
        errorResponse?.data,
        errorResponse?.statusMessage,
      );
  }
}

/// An error that may carry the server's own message, shown instead of the generic text.
abstract class ServerMessageException implements Exception {
  String? get message;
}

//normal exceptions
class ForbiddenException implements ServerMessageException {
  @override
  final String? message;

  ForbiddenException([this.message]);
}

/// HTTP 403 with code `mobile_access_denied`: this user's role may not use the mobile app.
/// The app signs out and shows the server's message.
class MobileAccessDeniedException implements ServerMessageException {
  static const String code = 'mobile_access_denied';

  @override
  final String? message;

  MobileAccessDeniedException([this.message]);
}

class ConflictException implements ServerMessageException {
  @override
  final String? message;

  ConflictException([this.message]);
}

class UnKnownException implements ServerMessageException {
  @override
  final String? message;

  UnKnownException([this.message]);
}

/// HTTP 422: the request was refused (validation or a business rule), the session is fine.
class ValidationException implements ServerMessageException {
  @override
  final String? message;
  final Map<String, List<String>> errors;

  ValidationException(this.message, [this.errors = const {}]);
}

class InternalServerErrorException implements Exception {}

class UnauthorizedException implements Exception {}

class LimitException implements ServerMessageException {
  @override
  final String? message;

  LimitException([this.message]);
}

class RecordExpiredException implements Exception {}

class NotFoundedException implements Exception {}

class ConnectionTimeOut implements Exception {}

class CantReachServerException implements Exception {}

class MaxStoresException implements Exception {}

class HttpException<T> implements Exception {
  final int? statusCode;
  final T? body;
  final String? message;

  HttpException(this.statusCode, this.body, this.message);
}

class CantGetLocation implements Exception {}
