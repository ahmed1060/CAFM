import 'package:flutter/cupertino.dart';
import 'package:json_annotation/json_annotation.dart';
import 'package:tameer_client/core/utils/app_constants.dart';
import 'package:tameer_client/domain/entities/orders/order.dart';
import 'package:tameer_client/l10n/app_localizations.dart';
part 'notification.g.dart';

@JsonSerializable()
class Notification {
  @JsonKey(name: "id")
  int? id;
  @JsonKey(name: "user_id")
  int? userId;
  @JsonKey(name: "title")
  Map<String, String>? title;
  @JsonKey(name: "content")
  Map<String, String>? content;
  @JsonKey(name: "reference_id")
  int? referenceId;
  @JsonKey(name: "reference_kind")
  String? referenceKind;
  @JsonKey(name: "read_at")
  String? readAt;
  @JsonKey(name: "created_at")
  String? createdAt;

  Notification();

  factory Notification.fromJson(Map<String, dynamic> json) => _$NotificationFromJson(json);

  Map<String, dynamic> toJson() => _$NotificationToJson(this);

  String getTitle(BuildContext context){
    if(AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
      return title?['ar']??'';
    } else {
      return title?['en']??'';
    }
  }
  String getContent(BuildContext context){
    if(AppLocalizations.of(context)!.localeName == AppConstants.ARABIC) {
      return content?['ar']??'';
    } else {
      return content?['en']??'';
    }
  }
}
