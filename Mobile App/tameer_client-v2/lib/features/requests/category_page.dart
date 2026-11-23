import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/core/di/injection_container.dart';
import 'package:tameer_client/core/routes/app_router.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/features/requests/bloc/request_bloc.dart';

import '../../l10n/app_localizations.dart';
import '../general_components/alert_messages.dart';
import '../general_components/overlay_loading.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';

@RoutePage()
class CategoryPage extends StatefulWidget {
  const CategoryPage({super.key});

  @override
  State<CategoryPage> createState() => _CategoryPageState();
}

class _CategoryPageState extends State<CategoryPage> {
  final requestBloc = getIt<RequestBloc>();
  final loading = LoadingOverlay();

  @override
  Widget build(BuildContext context) {
    requestBloc.add(const GetRequestCategoryEvent());
    return BlocProvider(
      create: (context) => requestBloc,
      child: Scaffold(
        backgroundColor: AppColors.white,
        appBar: AppBar(
          backgroundColor: AppColors.primary,
          foregroundColor: AppColors.white,
          surfaceTintColor: Colors.transparent,
          actionsIconTheme: const IconThemeData(color: AppColors.white),
          iconTheme: const IconThemeData(
            color: AppColors.white, // Change your color here
          ),
          title: Text(
            AppLocalizations.of(context)!.select_category,
            style: Theme.of(context).textTheme.titleSmall?.copyWith(
              color: AppColors.white,
              fontWeight: FontWeight.bold,
              fontSize: 18.sp,
            ),
          ),
          centerTitle: false,
        ),
        body: Padding(
          padding: const EdgeInsets.all(16.0),
          child: _buildCategoryList(context),
        ),
        bottomNavigationBar: Padding(
          padding: const EdgeInsets.all(16.0),
          child: RoundedButton(
            color: AppColors.white,
            borderColor: AppColors.textSecondary,
            borderRadius: 16,
            textStyle: TextStyle(color: AppColors.textPrimary),
            text: AppLocalizations.of(context)!.cancel,
            press: () {
              context.router.back();
            },
          ),
        ),
      ),
    );
  }

  Widget? _buildCategoryList(BuildContext context) {
    return BlocConsumer<RequestBloc, RequestState>(
      bloc: requestBloc,
      listener: _listToRequestBloc,
      builder: (context, state) {
        if (state is RequestLoadingState) {
          return const CircularProgressIndicator();
        } else if (state is RequestCategoryLoaded) {
          final categories = state.list;
          return GridView.builder(
            itemCount: categories.length,
            gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
              crossAxisCount: 2,
              mainAxisSpacing: 16,
              crossAxisSpacing: 16,
              childAspectRatio: 1.1,
            ),
            itemBuilder: (context, index) {
              final category = categories[index];
              return _buildCategory(context, category);
            },
          );
        } else {
          return const SizedBox();
        }
      },
    );
  }

  Widget _buildCategory(BuildContext context, Category category) {
    return CardView(
      elevation: 1,
      onTap: () {
        context.router.push(AddRequestRoute(category: category));
      },
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: category.color,
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(category.icon, size: 30, color: category.iconColor),
          ),
          const SizedBox(height: 12),
          Text(
            category.serviceTypeEnum.getName(context),
            style: Theme.of(context).textTheme.titleMedium?.copyWith(
              color: AppColors.textSecondary,
              fontWeight: FontWeight.w600,
              fontSize: 16.sp,
            ),
          ),
        ],
      ),
    );
  }

  void _listToRequestBloc(BuildContext context, RequestState state) {
    if (state is RequestFailedWithException) {
      AlertMessages(context).showError(state.exception);
    } else if (state is RequestErrorState) {
      AlertMessages(context).showErrorMessage(state.error);
    }
  }
}

class Category {
  final ServiceTypeEnum serviceTypeEnum;
  final IconData icon;
  final Color color;
  final Color iconColor;
  final List<MaintenanceCategoryEnum>? list;

  Category(
    this.serviceTypeEnum,
    this.icon,
    this.color,
    this.iconColor, {
    this.list,
  });
}
