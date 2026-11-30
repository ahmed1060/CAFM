import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart' hide Notification;
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/domain/entities/notification/notification.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

import 'package:tameer_client/core/theme/app_colors.dart';
import '../../l10n/app_localizations.dart';
import '../general_components/alert_messages.dart';
import '../general_components/overlay_loading.dart';
import 'notification_item_list.dart';

@RoutePage()
class NotificationsPage extends StatefulWidget {
  const NotificationsPage({super.key});

  @override
  State<NotificationsPage> createState() => _NotificationsPageState();
}

class _NotificationsPageState extends State<NotificationsPage> {
  final loading = LoadingOverlay();

  @override
  Widget build(BuildContext context) {
    context.read<AuthBloc>().add(const GetNotificationListEvent());
    return Scaffold(
      backgroundColor: AppColors.background,
      appBar: AppBar(
        backgroundColor: AppColors.primary,
        foregroundColor: AppColors.white,
        surfaceTintColor: Colors.transparent,
        actionsIconTheme: const IconThemeData(color: AppColors.white),
        iconTheme: const IconThemeData(
          color: AppColors.white, // Change your color here
        ),
        title: Text(
          AppLocalizations.of(context)!.nav_notifications,
          style: Theme.of(context).textTheme.titleSmall?.copyWith(
            color: AppColors.white,
            fontWeight: FontWeight.bold,
            fontSize: 18.sp,
          ),
        ),
        centerTitle: false,
      ),
      body: BlocConsumer<AuthBloc,AuthState>(
        listener: _listenToBloc,
        buildWhen: (previous,current) => current is NotificationListState,
        builder: (context,state) {
          if(state is NotificationListState){
           return _buildNotificationList(context, state.list);
         }else {
            return const SizedBox.shrink();
          }
        }
      ),
    );
  }

  _buildNotificationList(BuildContext context,List<Notification> list){
    return ListView.builder(
        padding: EdgeInsets.all(16.w),
        itemCount: list.length,
        itemBuilder: (context,index) {
          return NotificationCard(notification: list[index]);
        }
    );
  }

  void _listenToBloc(BuildContext context, AuthState state) {
    if (state is AuthLoadingState) {
      loading.show(context);
    } else if (state is NotificationMarkLoadedState) {
      loading.hide();
      NotificationCard.goToScreen(state.notification,context);
    } else if (state is AuthErrorState) {
      AlertMessages(context).showErrorMessage(state.error);
      loading.hide();
    } else if (state is AuthFailedWithException) {
      AlertMessages(context).showError(state.exception);
      loading.hide();
    } else {
      loading.hide();
    }
  }

  @override
  void dispose() {
    loading.hide();
    super.dispose();
  }


}
