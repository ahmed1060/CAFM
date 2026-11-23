import 'package:flutter/material.dart';

import '../../../../l10n/app_localizations.dart';

class Page3Tasks extends StatelessWidget {
  final AppLocalizations l10n;
  final bool dark;

  const Page3Tasks({super.key, required this.l10n, required this.dark});

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24),
      child: Column(
        children: [
          Expanded(
            flex: 3,
            child: Center(
              child: _TaskPhoneMockup(l10n: l10n),
            ),
          ),
          Expanded(
            flex: 2,
            child: Column(
              children: [
                Text(
                  l10n.onboardingStaff3Title,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 26,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                  l10n.onboardingStaff3Subtitle,
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                    color: Colors.white,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  l10n.onboardingStaff3Body,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    fontSize: 14,
                    height: 1.6,
                    color: Colors.white.withOpacity(0.85),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _TaskPhoneMockup extends StatelessWidget {
  final AppLocalizations l10n;

  const _TaskPhoneMockup({required this.l10n});

  @override
  Widget build(BuildContext context) {
    return Container(
      width: 230,
      height: 310,
      decoration: BoxDecoration(
        color: Colors.white.withOpacity(0.15),
        borderRadius: BorderRadius.circular(38),
        border: Border.all(color: Colors.white.withOpacity(0.35), width: 2.5),
      ),
      padding: const EdgeInsets.all(10),
      child: ClipRRect(
        borderRadius: BorderRadius.circular(28),
        child: Container(
          color: const Color(0xFF2A7F8F),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              // Notch
              Container(
                width: 40,
                height: 5,
                margin: const EdgeInsets.only(bottom: 16),
                decoration: BoxDecoration(
                  color: Colors.white.withOpacity(0.25),
                  borderRadius: BorderRadius.circular(3),
                ),
              ),
              _TaskCard(
                title: l10n.task1Title,
                location: l10n.task1Location,
                dotColor: const Color(0xFFFFC107),
              ),
              const SizedBox(height: 8),
              _TaskCard(
                title: l10n.task2Title,
                location: l10n.task2Location,
                dotColor: const Color(0xFF4CAF50),
              ),
              const SizedBox(height: 8),
              _TaskCard(
                title: l10n.task3Title,
                location: l10n.task3Location,
                dotColor: const Color(0xFF2196F3),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _TaskCard extends StatelessWidget {
  final String title;
  final String location;
  final Color dotColor;

  const _TaskCard({
    required this.title,
    required this.location,
    required this.dotColor,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.symmetric(horizontal: 12),
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.only(top: 3),
            child: Container(
              width: 10,
              height: 10,
              decoration: BoxDecoration(color: dotColor, shape: BoxShape.circle),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF1A1A1A),
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  location,
                  style: TextStyle(
                    fontSize: 10,
                    color: Colors.grey[500],
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
