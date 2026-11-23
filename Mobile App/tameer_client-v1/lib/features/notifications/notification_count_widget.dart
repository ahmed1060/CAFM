import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/features/app/bloc/app_bloc.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

import '../../core/routes/app_router.dart';

class NotificationCountWidget extends StatefulWidget {
  const NotificationCountWidget({super.key});

  @override
  State<NotificationCountWidget> createState() => _NotificationCountWidgetState();
}

class _NotificationCountWidgetState extends State<NotificationCountWidget> {
  @override
  void initState() {
    context.read<AuthBloc>().add(const GetNotificationCountEvent());
    super.initState();
  }
  @override
  Widget build(BuildContext context) {
    return BlocListener<AuthBloc,AuthState>(
      listener: _listenToAuthBloc,
      child: InkWell(
        onTap: () {
          context.router.push(const NotificationsRoute());
        },
        child: BlocSelector<AppBloc, AppState, int>(
          selector: (state) => state.unreadNotificationsCount,
          builder: (context, count) {
            return Badge(
              backgroundColor: Colors.red,
              label: Text('$count',
                style: const TextStyle(color: Colors.white, fontSize: 10),
              ),
              isLabelVisible: count > 0,
              child: const Icon(Icons.notifications,color: Colors.white, size: 28,),
            );
          },
        )
      ),
    );

  }

  void _listenToAuthBloc(BuildContext context, AuthState state) {
    if(state is NotificationCountLoadedState){
      context.read<AppBloc>().add(ChangeNotificationCountEvent(state.count));
    }
  }
}
