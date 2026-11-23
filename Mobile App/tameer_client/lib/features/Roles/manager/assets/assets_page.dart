import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/manager/assets_categories_reponse.dart';
import 'package:tameer_client/features/Roles/manager/assets/components/list_of_assets_widget.dart';
import 'package:tameer_client/features/general_components/app_filter_chip.dart';

import '../../../../core/di/injection_container.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import '../../../../domain/entities/orders/order.dart';
import '../../../../l10n/app_localizations.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../bloc/manager_bloc.dart';
import 'components/asset_card.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class AssetsPage extends StatefulWidget {
  const AssetsPage({super.key});

  @override
  State<AssetsPage> createState() => _AssetsPageState();
}

class _AssetsPageState extends State<AssetsPage> {
  final loading = LoadingOverlay();
  final managerBloc = getIt<ManagerBloc>();

  @override
  void initState() {
    super.initState();
    managerBloc.add(GetAssetsCategoriesEvent());
    managerBloc.add(const GetAssetsEvent(null, null, 1, 20));
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => managerBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          centerTitle: false,
          title: Text(
            AppLocalizations.of(context)!.nav_assets,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
          backgroundColor: AppColors.scaffoldBackground,
        ),
        body: BlocConsumer<ManagerBloc, ManagerState>(
          listener: _listenToManagerBloc,
          bloc: managerBloc,
          buildWhen: (previous, current) => current is AssetsCategoriesLoaded,
          builder: (context, state) {
            if (state is AssetsCategoriesLoaded) {
              final list = state.list;
              list.insert(
                0,
                const AssetCategory(
                  name: Name(ar: "الكل", en: "All"),
                ),
              );
              return ListOfAssetsWidget(list: list);
            } else {
              return const SizedBox.shrink();
            }
          },
        ),
      ),
    );
  }

  void _listenToManagerBloc(BuildContext context, ManagerState state) {
    if (state is ManagerLoadingState) {
      loading.show(context);
    } else if (state is ManagerFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is ManagerErrorState) {
      loading.hide();
      AlertMessages(context).showErrorMessage(state.error);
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
