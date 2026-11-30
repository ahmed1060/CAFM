import 'package:auto_route/annotations.dart';
import 'package:auto_route/auto_route.dart';
import '../../../core/di/injection_container.dart';
import '../../../domain/gateways/local/local_gateway.dart';
import 'package:flutter/material.dart';
import 'package:smooth_page_indicator/smooth_page_indicator.dart';
import '../../../core/routes/app_router.dart';
import '../../../l10n/app_localizations.dart';
import 'onboarding_page_model.dart';
import 'widgets/page_one_illustration.dart';
import 'widgets/page_two_illustration.dart';
import 'widgets/page_three_illustration.dart';
import 'widgets/page_four_illustration.dart';
import 'package:flutter_screenutil/flutter_screenutil.dart';
import 'package:tameer_client/core/theme/app_colors.dart';

// ─── Color constants ───────────────────────────────────────────────────────────
const Color kBackground1 = AppColors.gray100;
const Color kBackground2 = AppColors.white;

@RoutePage()
class OnboardingPage extends StatefulWidget {
  const OnboardingPage({super.key});

  @override
  State<OnboardingPage> createState() => _OnboardingPageState();
}

class _OnboardingPageState extends State<OnboardingPage>
    with TickerProviderStateMixin {
  final PageController _pageController = PageController();
  int _currentPage = 0;
  late AnimationController _fadeController;
  late Animation<double> _fadeAnimation;

  @override
  void initState() {
    super.initState();
    _fadeController = AnimationController(
      duration: const Duration(milliseconds: 400),
      vsync: this,
    );
    _fadeAnimation = CurvedAnimation(
      parent: _fadeController,
      curve: Curves.easeIn,
    );
    _fadeController.forward();
  }

  @override
  void dispose() {
    _pageController.dispose();
    _fadeController.dispose();
    super.dispose();
  }

  void _onPageChanged(int index) {
    _fadeController.reset();
    setState(() => _currentPage = index);
    _fadeController.forward();
  }

  void _nextPage() {
    if (_currentPage < 3) {
      _pageController.nextPage(
        duration: const Duration(milliseconds: 500),
        curve: Curves.easeInOut,
      );
    } else {
      _onGetStarted();
    }
  }

  void _skip() {
    _pageController.animateToPage(
      3,
      duration: const Duration(milliseconds: 500),
      curve: Curves.easeInOut,
    );
  }

  Future<void> _onGetStarted() async {
    await getIt<LocalGateway>().setClientOnboardingCompleted(true);
    if (!mounted) return;
    context.router.replaceAll([const MainRoute()]);
  }

  Color get _bgColor {
    switch (_currentPage) {
      case 0:
        return kBackground1;
      case 1:
        return kBackground2;
      case 2:
        return AppColors.primary;
      case 3:
        return AppColors.primary;
      default:
        return kBackground1;
    }
  }

  bool get _isDarkBg => _currentPage >= 2;

  Color get _textColor => _isDarkBg ? AppColors.white : AppColors.textPrimary;
  Color get _subtitleColor => _isDarkBg ? AppColors.white : AppColors.primary;
  Color get _bodyColor =>
      _isDarkBg ? AppColors.white.withOpacity(0.85) : AppColors.textSecondary;
  Color get _skipColor =>
      _isDarkBg ? AppColors.white.withOpacity(0.8) : AppColors.textSecondary;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final isRtl = Directionality.of(context) == TextDirection.rtl;

    final pages = _buildPages(l10n);

    return Scaffold(
      body: AnimatedContainer(
        duration: const Duration(milliseconds: 500),
        curve: Curves.easeInOut,
        color: _bgColor,
        child: SafeArea(
          child: Column(
            children: [
              // ── Skip button ─────────────────────────────────────
              Align(
                alignment:
                    isRtl ? Alignment.centerLeft : Alignment.centerRight,
                child: Padding(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
                  child: AnimatedOpacity(
                    opacity: _currentPage < 3 ? 1.0 : 0.0,
                    duration: const Duration(milliseconds: 300),
                    child: TextButton(
                      onPressed: _currentPage < 3 ? _skip : null,
                      child: Text(
                        l10n.btnSkip,
                        style: TextStyle(
                          color: _skipColor,
                          fontSize: 17.sp,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                    ),
                  ),
                ),
              ),

              // ── Page view ────────────────────────────────────────
              Expanded(
                child: PageView.builder(
                  controller: _pageController,
                  onPageChanged: _onPageChanged,
                  itemCount: pages.length,
                  itemBuilder: (context, index) {
                    return FadeTransition(
                      opacity: _fadeAnimation,
                      child: pages[index],
                    );
                  },
                ),
              ),

              // ── Page indicator ───────────────────────────────────
              Padding(
                padding: const EdgeInsets.only(bottom: 24),
                child: SmoothPageIndicator(
                  controller: _pageController,
                  count: 4,
                  effect: ExpandingDotsEffect(
                    activeDotColor:
                        _isDarkBg ? AppColors.white : AppColors.primary,
                    dotColor: _isDarkBg
                        ? AppColors.white.withOpacity(0.3)
                        : AppColors.textSecondary.withOpacity(0.3),
                    dotHeight: 8,
                    dotWidth: 8,
                    expansionFactor: 4,
                    spacing: 6,
                  ),
                ),
              ),

              // ── CTA Button ───────────────────────────────────────
              Padding(
                padding:
                    const EdgeInsets.symmetric(horizontal: 24, vertical: 8)
                        .copyWith(bottom: 32),
                child: _buildCTAButton(l10n),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildCTAButton(AppLocalizations l10n) {
    final isLast = _currentPage == 3;
    final label = isLast ? l10n.btnGetStarted : l10n.btnNext;

    if (_isDarkBg) {
      // White outlined button on teal background
      return SizedBox(
        width: double.infinity,
        height: 56,
        child: OutlinedButton.icon(
          onPressed: _nextPage,
          icon: const Icon(Icons.arrow_forward, color: AppColors.primary),
          label: Text(
            label,
            style: TextStyle(
              color: AppColors.primary,
              fontSize: 17.sp,
              fontWeight: FontWeight.w600,
            ),
          ),
          style: OutlinedButton.styleFrom(
            backgroundColor: AppColors.white,
            side: BorderSide.none,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
          ),
        ),
      );
    } else {
      // Teal filled button on light background
      return SizedBox(
        width: double.infinity,
        height: 56,
        child: ElevatedButton.icon(
          onPressed: _nextPage,
          icon: const Icon(Icons.arrow_forward, color: AppColors.white),
          label: Text(
            label,
            style: TextStyle(
              color: AppColors.white,
              fontSize: 17.sp,
              fontWeight: FontWeight.w600,
            ),
          ),
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.primary,
            elevation: 0,
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(16),
            ),
          ),
        ),
      );
    }
  }

  List<Widget> _buildPages(AppLocalizations l10n) {
    return [
      _OnboardingPage(
        illustration: const PageOneIllustration(),
        title: l10n.onboarding1Title,
        subtitle: l10n.onboarding1Subtitle,
        body: l10n.onboarding1Body,
        textColor: _textColor,
        subtitleColor: _subtitleColor,
        bodyColor: _bodyColor,
      ),
      _OnboardingPage(
        illustration: const PageTwoIllustration(),
        title: l10n.onboarding2Title,
        subtitle: l10n.onboarding2Subtitle,
        body: l10n.onboarding2Body,
        textColor: _textColor,
        subtitleColor: _subtitleColor,
        bodyColor: _bodyColor,
      ),
      _OnboardingPage(
        illustration: PageThreeIllustration(l10n: l10n),
        title: l10n.onboarding3Title,
        subtitle: l10n.onboarding3Subtitle,
        body: l10n.onboarding3Body,
        textColor: _textColor,
        subtitleColor: _subtitleColor,
        bodyColor: _bodyColor,
      ),
      _OnboardingPage(
        illustration: const PageFourIllustration(),
        title: l10n.onboarding4Title,
        subtitle: l10n.onboarding4Subtitle,
        body: l10n.onboarding4Body,
        textColor: _textColor,
        subtitleColor: _subtitleColor,
        bodyColor: _bodyColor,
      ),
    ];
  }
}

// ─── Single onboarding page layout ─────────────────────────────────────────────
class _OnboardingPage extends StatelessWidget {
  final Widget illustration;
  final String title;
  final String subtitle;
  final String body;
  final Color textColor;
  final Color subtitleColor;
  final Color bodyColor;

  const _OnboardingPage({
    required this.illustration,
    required this.title,
    required this.subtitle,
    required this.body,
    required this.textColor,
    required this.subtitleColor,
    required this.bodyColor,
  });

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(horizontal: 24),
      child: Column(
        children: [
          Expanded(
            flex: 3,
            child: Center(child: illustration),
          ),
          Expanded(
            flex: 2,
            child: Column(
              children: [
                Text(
                  title,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: textColor,
                    fontSize: 28.sp,
                    fontWeight: FontWeight.w800,
                    height: 1.2,
                  ),
                ),
                const SizedBox(height: 10),
                Text(
                  subtitle,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: subtitleColor,
                    fontSize: 16.sp,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  body,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: bodyColor,
                    fontSize: 15.sp,
                    height: 1.6,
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
