import 'package:auto_route/annotations.dart';
import 'package:flutter/material.dart';
import 'package:tameer_client/core/theme/app_colors.dart';
import 'package:tameer_client/features/general_components/app_filter_chip.dart';

@RoutePage()
class UserManagementPage extends StatefulWidget {
  const UserManagementPage({super.key});

  @override
  State<UserManagementPage> createState() => _UserManagementPageState();
}

enum UserRole { all, admin, manager, supervisor, technician }

enum UserStatus { active, inactive, suspended }

class AppUser {
  final String name;
  final String email;
  final String site;
  final UserRole role;
  final UserStatus status;

  const AppUser({
    required this.name,
    required this.email,
    required this.site,
    required this.role,
    required this.status,
  });
}

class _UserManagementPageState extends State<UserManagementPage> {
  UserRole _selectedFilter = UserRole.all;

  static const List<AppUser> _allUsers = [
    AppUser(
      name: 'Sarah Ahmed',
      email: 'sarah@tameer.eg',
      site: 'All Sites',
      role: UserRole.manager,
      status: UserStatus.active,
    ),
    AppUser(
      name: 'Omar Abdullah',
      email: 'omar@tameer.eg',
      site: 'Cairo Industrial',
      role: UserRole.supervisor,
      status: UserStatus.active,
    ),
    AppUser(
      name: 'Khalid Ibrahim',
      email: 'khalid@tameer.eg',
      site: 'Alexandria',
      role: UserRole.technician,
      status: UserStatus.active,
    ),
    AppUser(
      name: 'Ahmed Hassan',
      email: 'ahmed@tameer.eg',
      site: 'Cairo Factory',
      role: UserRole.technician,
      status: UserStatus.active,
    ),
  ];

  List<AppUser> get _filteredUsers {
    if (_selectedFilter == UserRole.all) return _allUsers;
    return _allUsers.where((u) => u.role == _selectedFilter).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF5F5F7),
      appBar: AppBar(
        backgroundColor: const Color(0xFFF5F5F7),
        elevation: 0,
        leading: const BackButton(color: Color(0xFF1A1A2E)),
        title: const Text(
          'User Management',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w600,
            color: Color(0xFF1A1A2E),
          ),
        ),
        actions: [
          Padding(
            padding: const EdgeInsets.only(right: 16),
            child: GestureDetector(
              onTap: () {},
              child: Container(
                width: 38,
                height: 38,
                decoration: BoxDecoration(
                  color: AppColors.primary,
                  borderRadius: BorderRadius.circular(10),
                ),
                child: const Icon(Icons.add, color: Colors.white, size: 24),
              ),
            ),
          ),
        ],
      ),
      body: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          _FilterBar(
            selected: _selectedFilter,
            onSelected: (role) => setState(() => _selectedFilter = role),
          ),
          const SizedBox(height: 16),
          Expanded(
            child: ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 16),
              itemCount: _filteredUsers.length,
              separatorBuilder: (_, __) => const SizedBox(height: 12),
              itemBuilder: (context, index) =>
                  _UserCard(user: _filteredUsers[index]),
            ),
          ),
        ],
      ),
    );
  }
}

// --- Filter Bar ---

class _FilterBar extends StatelessWidget {
  final UserRole selected;
  final ValueChanged<UserRole> onSelected;

  const _FilterBar({required this.selected, required this.onSelected});

  static const List<(UserRole, String)> _filters = [
    (UserRole.all, 'All'),
    (UserRole.admin, 'Admin'),
    (UserRole.manager, 'Manager'),
    (UserRole.supervisor, 'Supervisor'),
  ];

  @override
  Widget build(BuildContext context) {
    return SingleChildScrollView(
      scrollDirection: Axis.horizontal,
      padding: const EdgeInsets.symmetric(horizontal: 16),
      child: Row(
        children: _filters.map((filter) {
          final (role, label) = filter;
          final isSelected = selected == role;
          return Padding(
            padding: const EdgeInsets.only(right: 8),
            child: AppFilterChip(label: label, onTap: (){
              onSelected(role);
            }, isSelected: isSelected,),
          );
        }).toList(),
      ),
    );
  }
}

// --- User Card ---

class _UserCard extends StatelessWidget {
  final AppUser user;

  const _UserCard({required this.user});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withOpacity(0.05),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Avatar
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: const Color(0xFFF0F0F5),
              borderRadius: BorderRadius.circular(12),
            ),
            child: const Icon(
              Icons.person_outline,
              color: Color(0xFFAAAAAA),
              size: 24,
            ),
          ),
          const SizedBox(width: 12),
          // Info
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Name + status
                Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    Text(
                      user.name,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w600,
                        color: Color(0xFF1A1A2E),
                      ),
                    ),
                    _StatusBadge(status: user.status),
                  ],
                ),
                const SizedBox(height: 3),
                Text(
                  user.email,
                  style: const TextStyle(
                    fontSize: 12,
                    color: Color(0xFF6B7280),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  user.site,
                  style: const TextStyle(
                    fontSize: 12,
                    color: Color(0xFF6B7280),
                  ),
                ),
                const SizedBox(height: 8),
                _RoleBadge(role: user.role),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

// --- Status Badge ---

class _StatusBadge extends StatelessWidget {
  final UserStatus status;

  const _StatusBadge({required this.status});

  String get _label {
    switch (status) {
      case UserStatus.active:
        return 'Active';
      case UserStatus.inactive:
        return 'Inactive';
      case UserStatus.suspended:
        return 'Suspended';
    }
  }

  Color get _bg {
    switch (status) {
      case UserStatus.active:
        return const Color(0xFFE8F5E9);
      case UserStatus.inactive:
        return const Color(0xFFF5F5F5);
      case UserStatus.suspended:
        return const Color(0xFFFFEBEE);
    }
  }

  Color get _text {
    switch (status) {
      case UserStatus.active:
        return const Color(0xFF2E7D32);
      case UserStatus.inactive:
        return const Color(0xFF9E9E9E);
      case UserStatus.suspended:
        return const Color(0xFFD32F2F);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: _bg,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: _text.withOpacity(0.25)),
      ),
      child: Text(
        _label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w500,
          color: _text,
        ),
      ),
    );
  }
}

// --- Role Badge ---

class _RoleBadge extends StatelessWidget {
  final UserRole role;

  const _RoleBadge({required this.role});

  String get _label {
    switch (role) {
      case UserRole.admin:
        return 'Admin';
      case UserRole.manager:
        return 'Manager';
      case UserRole.supervisor:
        return 'Supervisor';
      case UserRole.technician:
        return 'Technician';
      case UserRole.all:
        return '';
    }
  }

  Color get _bg {
    switch (role) {
      case UserRole.manager:
        return const Color(0xFFF3EEFE);
      case UserRole.supervisor:
        return const Color(0xFFE3F2FD);
      case UserRole.technician:
        return const Color(0xFFE8F5E9);
      case UserRole.admin:
        return const Color(0xFFFFEBEE);
      default:
        return const Color(0xFFF5F5F5);
    }
  }

  Color get _text {
    switch (role) {
      case UserRole.manager:
        return const Color(0xFF7C3AED);
      case UserRole.supervisor:
        return const Color(0xFF1565C0);
      case UserRole.technician:
        return const Color(0xFF2E7D32);
      case UserRole.admin:
        return const Color(0xFFD32F2F);
      default:
        return const Color(0xFF9E9E9E);
    }
  }

  @override
  Widget build(BuildContext context) {
    if (role == UserRole.all) return const SizedBox.shrink();
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: _bg,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(color: _text.withOpacity(0.2)),
      ),
      child: Text(
        _label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w500,
          color: _text,
        ),
      ),
    );
  }
}
