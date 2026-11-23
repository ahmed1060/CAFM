import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import '../../../core/di/injection_container.dart';
import '../../../domain/gateways/local/local_gateway.dart';
import 'package:flutter/material.dart';
import 'package:smooth_page_indicator/smooth_page_indicator.dart';
import '../../../core/routes/app_router.dart';
import '../../../l10n/app_localizations.dart';
import 'pages/page1_welcome.dart';
import 'pages/page2_scan.dart';
import 'pages/page3_tasks.dart';
import 'pages/page4_role.dart';

const Color kTeal = Color(0xFF2A7F8F);
const Color kTealDark = Color(0xFF1F6370);
const Color kBg1 = Color(0xFFEFEFEB);
const Color kBg2 = Color(0xFFFFFFFF);
const Color kBg34 = Color(0xFF2A7F8F);

@RoutePage()
class OnboardingStaffPage extends StatefulWidget {
  const OnboardingStaffPage({super.key});

  @override
  State<OnboardingStaffPage> createState() => _OnboardingStaffPageState();
}

class _OnboardingStaffPageState extends State<OnboardingStaffPage>
    with SingleTickerProviderStateMixin {
  final PageController _ctrl = PageController();
  int _page = 0;
  late AnimationController _fadeCtrl;
  late Animation<double> _fade;

  @override
  void initState() {
    super.initState();
    _fadeCtrl = AnimationController(
        vsync: this, duration: const Duration(milliseconds: 350));
    _fade = CurvedAnimation(parent: _fadeCtrl, curve: Curves.easeIn);
    _fadeCtrl.forward();
  }

  @override
  void dispose() {
    _ctrl.dispose();
    _fadeCtrl.dispose();
    super.dispose();
  }

  void _onPageChanged(int i) {
    _fadeCtrl.reset();
    setState(() => _page = i);
    _fadeCtrl.forward();
  }

  void _next() {
    if (_page < 3) {
      _ctrl.nextPage(
          duration: const Duration(milliseconds: 500), curve: Curves.easeInOut);
    }
  }

  void _skip() => _ctrl.animateToPage(3,
      duration: const Duration(milliseconds: 500), curve: Curves.easeInOut);

  Color get _bg {
    switch (_page) {
      case 0:
        return kBg1;
      case 1:
        return kBg2;
      default:
        return kBg34;
    }
  }

  bool get _dark => _page >= 2;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final pages = <Widget>[
      Page1Welcome(l10n: l10n, dark: false),
      Page2Scan(l10n: l10n, dark: false),
      Page3Tasks(l10n: l10n, dark: true),
      Page4Role(
        l10n: l10n,
        onRoleSelected: (_) {
          (() async {
            await getIt<LocalGateway>().setStaffOnboardingCompleted(true);
            if (!context.mounted) return;
            context.router.replaceAll([const MainRoute()]);
          })();
        },
      ),
    ];

    return Scaffold(
      body: AnimatedContainer(
        duration: const Duration(milliseconds: 500),
        curve: Curves.easeInOut,
        color: _bg,
        child: SafeArea(
          child: Column(
            children: [
              // Skip
              Align(
                alignment:
                    isRtl ? Alignment.centerLeft : Alignment.centerRight,
                child: Padding(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                  child: AnimatedOpacity(
                    opacity: _page < 3 ? 1 : 0,
                    duration: const Duration(milliseconds: 250),
                    child: TextButton(
                      onPressed: _page < 3 ? _skip : null,
                      child: Text(
                        l10n.btnSkip,
                        style: TextStyle(
                          color: _dark
                              ? Colors.white70
                              : const Color(0xFF888888),
                          fontSize: 16,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ),
                  ),
                ),
              ),

              // Pages
              Expanded(
                child: PageView.builder(
                  controller: _ctrl,
                  onPageChanged: _onPageChanged,
                  itemCount: pages.length,
                  itemBuilder: (_, i) =>
                      FadeTransition(opacity: _fade, child: pages[i]),
                ),
              ),

              // Indicator
              if (_page < 3)
                Padding(
                  padding: const EdgeInsets.only(bottom: 20),
                  child: SmoothPageIndicator(
                    controller: _ctrl,
                    count: 4,
                    effect: ExpandingDotsEffect(
                      activeDotColor: _dark ? Colors.white : kTeal,
                      dotColor: _dark
                          ? Colors.white30
                          : Colors.grey.withOpacity(0.3),
                      dotHeight: 8,
                      dotWidth: 8,
                      expansionFactor: 4,
                      spacing: 6,
                    ),
                  ),
                ),

              // CTA
              if (_page < 3)
                Padding(
                  padding: const EdgeInsets.fromLTRB(24, 0, 24, 32),
                  child: _CTAButton(
                    label: l10n.btnNext,
                    isDark: _dark,
                    onTap: _next,
                  ),
                ),
            ],
          ),
        ),
      ),
    );
  }
}

class _CTAButton extends StatelessWidget {
  final String label;
  final bool isDark;
  final VoidCallback onTap;

  const _CTAButton(
      {required this.label, required this.isDark, required this.onTap});

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: double.infinity,
      height: 56,
      child: isDark
          ? OutlinedButton.icon(
              onPressed: onTap,
              icon: const Icon(Icons.arrow_forward, color: kTeal),
              label: Text(label,
                  style: const TextStyle(
                      color: kTeal,
                      fontSize: 17,
                      fontWeight: FontWeight.w600)),
              style: OutlinedButton.styleFrom(
                  backgroundColor: Colors.white,
                  side: BorderSide.none,
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16))),
            )
          : ElevatedButton.icon(
              onPressed: onTap,
              icon: const Icon(Icons.arrow_forward, color: Colors.white),
              label: Text(label,
                  style: const TextStyle(
                      color: Colors.white,
                      fontSize: 17,
                      fontWeight: FontWeight.w600)),
              style: ElevatedButton.styleFrom(
                  backgroundColor: kTeal,
                  elevation: 0,
                  shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(16))),
            ),
    );
  }
}
