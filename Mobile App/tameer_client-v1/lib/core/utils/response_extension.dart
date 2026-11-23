import 'package:dio/dio.dart';
import 'package:retrofit/dio.dart';

import '../di/injection_container.dart';
import 'app_logger.dart';

extension ResponseOrError<T> on Future<HttpResponse<T>> {
  Future<T> getDateOrThrowException() async {
    return then((value) => value.data).catchError((Object obj) {
      print("HHHHHHHHHHHHHHHh $obj");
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

void handleAppException(Response? errorResponse) {
  switch (errorResponse?.statusCode) {
    case 403:
      throw ForbiddenException();

    case 409:
      throw ConflictException();

    case 501:
      throw UnKnownException();

    case 500:
      throw InternalServerErrorException();

    case 401:
      throw UnauthorizedException();

    case 422:
      throw UnauthorizedException();

    case 404:
      throw NotFoundedException();

    case 429:
      throw LimitException();

    case 498:
      throw RecordExpiredException();

    case 400:
      throw UnKnownException();

    default:
      throw HttpException(
        errorResponse?.statusCode,
        errorResponse?.data,
        errorResponse?.statusMessage,
      );
  }
}

//normal exceptions
class ForbiddenException implements Exception {}

class ConflictException implements Exception {}

class UnKnownException implements Exception {}

class InternalServerErrorException implements Exception {}

class UnauthorizedException implements Exception {}

class LimitException implements Exception {}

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
