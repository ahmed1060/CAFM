import 'package:flutter/material.dart';
import 'package:flutter_bloc/flutter_bloc.dart';
import 'package:smooth_page_indicator/smooth_page_indicator.dart';
import 'package:tameer_client/core/utils/enums.dart';
import 'package:tameer_client/features/auth/bloc/auth_bloc.dart';

import '../../../../l10n/app_localizations.dart';

const Color kTeal = Color(0xFF2A7F8F);
const Color kTealCard = Color(0xFF3A9FAF);
const Color kTealBtn = Color(0xFF236E7D);

enum StaffRole { supervisor, technician, manager, admin }

class Page4Role extends StatefulWidget {
  final AppLocalizations l10n;
  final ValueChanged<StaffRole> onRoleSelected;

  const Page4Role({
    super.key,
    required this.l10n,
    required this.onRoleSelected,
  });

  @override
  State<Page4Role> createState() => _Page4RoleState();
}

class _Page4RoleState extends State<Page4Role> {
  StaffRole? _selected;

  @override
  Widget build(BuildContext context) {
    final user = context
        .read<AuthBloc>()
        .user;
    final l10n = widget.l10n;

    final roles = [
      if(user?.role == UserRoleEnum.supervisor)
        _RoleOption(
          role: StaffRole.supervisor,
          label: l10n.roleSupervisor,
          icon: Icons.supervisor_account_rounded,
        ),
      if(user?.role == UserRoleEnum.technician)
        _RoleOption(
          role: StaffRole.technician,
          label: l10n.roleTechnician,
          icon: Icons.build_rounded,
        ),
      if(user?.role == UserRoleEnum.siteManager)
        _RoleOption(
          role: StaffRole.manager,
          label: l10n.roleManager,
          icon: Icons.work_rounded,
        ),
      if(user?.role == UserRoleEnum.admin)
        _RoleOption(
          role: StaffRole.admin,
          label: l10n.roleAdmin,
          icon: Icons.shield_rounded,
        ),
    ];

    final continueLabels = {
      if(user?.role == UserRoleEnum.technician)
        StaffRole.technician: l10n.continueAsTechnician,
      if(user?.role == UserRoleEnum.supervisor)
        StaffRole.supervisor: l10n.continueAsSupervisor,
      if(user?.role == UserRoleEnum.siteManager)
        StaffRole.manager: l10n.continueAsManager,
      if(user?.role == UserRoleEnum.admin)
        StaffRole.admin: l10n.continueAsAdmin,
    };
    if (user?.role == UserRoleEnum.technician){
      _selected = StaffRole.technician;
    }else if (user?.role == UserRoleEnum.supervisor){
      _selected = StaffRole.supervisor;
    }else if (user?.role == UserRoleEnum.siteManager){
      _selected = StaffRole.manager;
    }else if (user?.role == UserRoleEnum.admin) {
      _selected = StaffRole.admin;
    }
      return SingleChildScrollView(
      padding: const EdgeInsets.symmetric(horizontal: 20),
      child: Column(
        children: [
          const SizedBox(height: 8),

          // 2×2 Role grid
          GridView.count(
            crossAxisCount: 2,
            shrinkWrap: true,
            physics: const NeverScrollableScrollPhysics(),
            crossAxisSpacing: 14,
            mainAxisSpacing: 14,
            children: roles.map((r) {
              final selected = _selected == r.role;
              return GestureDetector(
                onTap: () => setState(() => _selected = r.role),
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 200),
                  decoration: BoxDecoration(
                    color: selected
                        ? Colors.white.withOpacity(0.3)
                        : kTealCard.withOpacity(0.55),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: selected
                          ? Colors.white
                          : Colors.white.withOpacity(0.15),
                      width: selected ? 2 : 1,
                    ),
                  ),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.center,
                    children: [
                      Container(
                        width: 56,
                        height: 56,
                        decoration: BoxDecoration(
                          color: Colors.white.withOpacity(0.18),
                          shape: BoxShape.circle,
                        ),
                        child: Icon(r.icon, color: Colors.white, size: 28),
                      ),
                      const SizedBox(height: 10),
                      Text(
                        r.label,
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 14,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
              );
            }).toList(),
          ),

          const SizedBox(height: 28),

          // Title & body
          Text(
            l10n.onboardingStaff4Title,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 26,
              fontWeight: FontWeight.w800,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 8),
          Text(
            l10n.onboardingStaff4Subtitle,
            textAlign: TextAlign.center,
            style: const TextStyle(
              fontSize: 16,
              fontWeight: FontWeight.w600,
              color: Colors.white,
            ),
          ),
          const SizedBox(height: 10),
          Text(
            l10n.onboardingStaff4Body,
            textAlign: TextAlign.center,
            style: TextStyle(
              fontSize: 13,
              height: 1.6,
              color: Colors.white.withOpacity(0.8),
            ),
          ),

          const SizedBox(height: 24),

          // Continue buttons
          ...continueLabels.entries.map((e) {
            final isSelected = _selected == e.key;
            return Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: SizedBox(
                width: double.infinity,
                height: 52,
                child: ElevatedButton(
                  onPressed: () {
                    setState(() => _selected = e.key);
                    widget.onRoleSelected(e.key);
                  },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: isSelected
                        ? Colors.white
                        : kTealBtn.withOpacity(0.7),
                    elevation: 0,
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(14),
                    ),
                  ),
                  child: Text(
                    e.value,
                    style: TextStyle(
                      color: isSelected ? kTeal : Colors.white,
                      fontSize: 15,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ),
            );
          }),

          // Page indicator at bottom
          const SizedBox(height: 12),
          const AnimatedSmoothIndicator(
            activeIndex: 3,
            count: 4,
            effect: ExpandingDotsEffect(
              activeDotColor: Colors.white,
              dotColor: Colors.white30,
              dotHeight: 8,
              dotWidth: 8,
              expansionFactor: 4,
              spacing: 6,
            ),
          ),
          const SizedBox(height: 24),
        ],
      ),
    );
  }
}

class _RoleOption {
  final StaffRole role;
  final String label;
  final IconData icon;

  const _RoleOption({
    required this.role,
    required this.label,
    required this.icon,
  });
}
