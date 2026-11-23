import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:tameer_client/domain/entities/tasks/team_member_response.dart';
import 'package:tameer_client/features/general_components/card_view.dart';
import 'package:tameer_client/features/general_components/rounded_button.dart';
import 'package:tameer_client/l10n/app_localizations.dart';

import '../../../../core/di/injection_container.dart';
import '../../../../core/theme/app_colors.dart';
import '../../../general_components/alert_messages.dart';
import '../../../general_components/overlay_loading.dart';
import '../tasks/bloc/tasks_bloc.dart';

@RoutePage()
class TeamsPage extends StatefulWidget {
  const TeamsPage({super.key});

  @override
  State<TeamsPage> createState() => _TeamsPageState();
}

class _TeamsPageState extends State<TeamsPage> {
  final loading = LoadingOverlay();
  final tasksBloc = getIt<TasksBloc>();

  @override
  void initState() {
    super.initState();
    tasksBloc.add(GetTeamMembersEvent());
  }

  @override
  Widget build(BuildContext context) {
    return BlocProvider(
      create: (context) => tasksBloc,
      child: Scaffold(
        backgroundColor: AppColors.scaffoldBackground,
        appBar: AppBar(
          backgroundColor: AppColors.scaffoldBackground,
          elevation: 0,
          leading: const BackButton(color: Color(0xFF1A1A2E)),
          title: const Text(
            'Team Members',
            style: TextStyle(
              fontSize: 18,
              fontWeight: FontWeight.w600,
              color: Color(0xFF1A1A2E),
            ),
          ),
        ),
        body: BlocConsumer<TasksBloc, TasksState>(
          listener: _listenToTasksBloc,
          bloc: tasksBloc,
          builder: (context, state) {
            if (state is TeamMembersLoaded) {
              return _buildPageContent(context, state.teamMembers.data ?? []);
            } else {
              return const SizedBox.shrink();
            }
          },
        ),
      ),
    );
  }

  _buildPageContent(BuildContext context, List<TeamMember> members) {
    return ListView.separated(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
      itemCount: members.length,
      separatorBuilder: (_, __) => const SizedBox(height: 12),
      itemBuilder: (context, index) => TeamMemberCard(
        member: members[index],
        onAssign: () {
          // Handle assign action
        },
      ),
    );
  }

  void _listenToTasksBloc(BuildContext context, TasksState state) {
    if (state is TasksLoadingState) {
      loading.show(context);
    } else if (state is TasksFailedWithException) {
      loading.hide();
      AlertMessages(context).showError(state.exception);
    } else if (state is TasksErrorState) {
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

// --- Card ---

class TeamMemberCard extends StatelessWidget {
  final TeamMember member;
  final VoidCallback onAssign;

  const TeamMemberCard({
    super.key,
    required this.member,
    required this.onAssign,
  });

  @override
  Widget build(BuildContext context) {
    return CardView(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Top row: avatar + info + status badge
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              _Avatar(initials: member.initials ?? ''),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      member.fullName ?? '',
                      style: const TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF1A1A2E),
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      member.title?.getName(context) ?? '',
                      style: const TextStyle(
                        fontSize: 13,
                        color: Color(0xFF6B7280),
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      member.site?.name?.getName(context) ?? '',
                      style: const TextStyle(
                        fontSize: 13,
                        color: Color(0xFF6B7280),
                      ),
                    ),
                  ],
                ),
              ),
              _StatusBadge(teamMember: member),
            ],
          ),

          const SizedBox(height: 12),

          // Bottom row: active tasks + assign button
          Text(
            '${AppLocalizations.of(context)!.open_tasks}: ${member.activeTasksCount}',
            style: const TextStyle(fontSize: 13, color: Color(0xFF6B7280)),
          ),
        ],
      ),
    );
  }
}

// --- Avatar ---

class _Avatar extends StatelessWidget {
  final String initials;

  const _Avatar({required this.initials});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 46,
      height: 46,
      decoration: BoxDecoration(
        color: const Color(0xFFEAF0FB),
        borderRadius: BorderRadius.circular(12),
      ),
      alignment: Alignment.center,
      child: Text(
        initials,
        style: const TextStyle(
          fontSize: 15,
          fontWeight: FontWeight.w600,
          color: Color(0xFF4A6FA5),
        ),
      ),
    );
  }
}

// --- Status Badge ---
enum TechnicianStatus { active, offDuty }

class _StatusBadge extends StatelessWidget {
  final TeamMember teamMember;

  const _StatusBadge({required this.teamMember});

  bool get _isActive => teamMember.status == 1;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
      decoration: BoxDecoration(
        color: _isActive ? const Color(0xFFE8F5E9) : const Color(0xFFF5F5F5),
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: _isActive
              ? const Color(0xFF4CAF50).withOpacity(0.35)
              : const Color(0xFFCCCCCC),
        ),
      ),
      child: Text(
        teamMember.statusLabel ?? '',
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w500,
          color: _isActive ? const Color(0xFF2E7D32) : const Color(0xFF9E9E9E),
        ),
      ),
    );
  }
}
