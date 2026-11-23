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

// ─── Color constants ───────────────────────────────────────────────────────────
const Color kTeal = Color(0xFF2A7F8F);
const Color kTealDark = Color(0xFF1F6370);
const Color kTealLight = Color(0xFF3A9FAF);
const Color kBackground1 = Color(0xFFEFEFEB);
const Color kBackground2 = Color(0xFFFFFFFF);
const Color kBackground3 = Color(0xFF2A7F8F);
const Color kBackground4 = Color(0xFF2A7F8F);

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
        return kBackground3;
      case 3:
        return kBackground4;
      default:
        return kBackground1;
    }
  }

  bool get _isDarkBg => _currentPage >= 2;

  Color get _textColor => _isDarkBg ? Colors.white : const Color(0xFF1A1A1A);
  Color get _subtitleColor => _isDarkBg ? Colors.white : kTeal;
  Color get _bodyColor =>
      _isDarkBg ? Colors.white.withOpacity(0.85) : const Color(0xFF555555);
  Color get _skipColor =>
      _isDarkBg ? Colors.white.withOpacity(0.8) : const Color(0xFF888888);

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
                          fontSize: 16,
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
                        _isDarkBg ? Colors.white : kTeal,
                    dotColor: _isDarkBg
                        ? Colors.white.withOpacity(0.3)
                        : Colors.grey.withOpacity(0.3),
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
          icon: const Icon(Icons.arrow_forward, color: kTeal),
          label: Text(
            label,
            style: const TextStyle(
              color: kTeal,
              fontSize: 17,
              fontWeight: FontWeight.w600,
            ),
          ),
          style: OutlinedButton.styleFrom(
            backgroundColor: Colors.white,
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
          icon: const Icon(Icons.arrow_forward, color: Colors.white),
          label: Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 17,
              fontWeight: FontWeight.w600,
            ),
          ),
          style: ElevatedButton.styleFrom(
            backgroundColor: kTeal,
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
                    fontSize: 26,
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
                    fontSize: 16,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  body,
                  textAlign: TextAlign.center,
                  style: TextStyle(
                    color: bodyColor,
                    fontSize: 14,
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
