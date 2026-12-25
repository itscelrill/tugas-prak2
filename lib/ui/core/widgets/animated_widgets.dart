import 'dart:async';
import 'dart:math' as math;
import 'package:flutter/material.dart';
import '../../../core/constants/app_constants.dart';

/// Loader resmi SinerGo Bank Mandiri Taspen dengan dual-ring berputar terus-menerus.
class SpinningSinerGoLoader extends StatefulWidget {
  final String title;
  final String subtitle;
  final double size;
  final bool darkBackground;

  const SpinningSinerGoLoader({
    super.key,
    this.title = 'SinerGo — Bank Mandiri Taspen',
    this.subtitle = 'Menghubungkan ke server & MySQL...',
    this.size = 112,
    this.darkBackground = true,
  });

  @override
  State<SpinningSinerGoLoader> createState() => _SpinningSinerGoLoaderState();
}

class _SpinningSinerGoLoaderState extends State<SpinningSinerGoLoader>
    with TickerProviderStateMixin {
  late final AnimationController _outerCtrl;
  late final AnimationController _innerCtrl;
  late final AnimationController _pulseCtrl;

  @override
  void initState() {
    super.initState();
    _outerCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1300),
    )..repeat();

    _innerCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1900),
    )..repeat();

    _pulseCtrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1400),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _outerCtrl.dispose();
    _innerCtrl.dispose();
    _pulseCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final titleColor = widget.darkBackground ? Colors.white : AppConstants.navyPrimary;
    final subColor = widget.darkBackground ? AppConstants.goldBright : AppConstants.navyBlue;

    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        SizedBox(
          width: widget.size,
          height: widget.size,
          child: Stack(
            alignment: Alignment.center,
            children: [
              // Pulsing glow halo
              AnimatedBuilder(
                animation: _pulseCtrl,
                builder: (_, _) {
                  final scale = 0.94 + (_pulseCtrl.value * 0.14);
                  return Transform.scale(
                    scale: scale,
                    child: Container(
                      width: widget.size,
                      height: widget.size,
                      decoration: BoxDecoration(
                        shape: BoxShape.circle,
                        gradient: RadialGradient(
                          colors: [
                            AppConstants.goldBright.withValues(alpha: 0.28),
                            AppConstants.goldBright.withValues(alpha: 0.0),
                          ],
                        ),
                      ),
                    ),
                  );
                },
              ),
              // Outer clockwise rotating gold arc
              AnimatedBuilder(
                animation: _outerCtrl,
                builder: (_, _) => Transform.rotate(
                  angle: _outerCtrl.value * 2 * math.pi,
                  child: CustomPaint(
                    size: Size(widget.size * 0.92, widget.size * 0.92),
                    painter: _ArcRingPainter(
                      color: AppConstants.goldBright,
                      trackColor: widget.darkBackground
                          ? Colors.white.withValues(alpha: 0.16)
                          : AppConstants.navyBlue.withValues(alpha: 0.14),
                      strokeWidth: 4.5,
                      sweepRadians: math.pi * 1.25,
                    ),
                  ),
                ),
              ),
              // Inner counter-clockwise rotating arc
              AnimatedBuilder(
                animation: _innerCtrl,
                builder: (_, _) => Transform.rotate(
                  angle: -_innerCtrl.value * 2 * math.pi,
                  child: CustomPaint(
                    size: Size(widget.size * 0.72, widget.size * 0.72),
                    painter: _ArcRingPainter(
                      color: const Color(0xFF38BDF8),
                      trackColor: widget.darkBackground
                          ? Colors.white.withValues(alpha: 0.08)
                          : AppConstants.navyBlue.withValues(alpha: 0.08),
                      strokeWidth: 3.2,
                      sweepRadians: math.pi * 0.9,
                    ),
                  ),
                ),
              ),
              // Center Emblem (transparan elegan menyatu dengan backdrop)
              Container(
                width: widget.size * 0.48,
                height: widget.size * 0.48,
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  color: widget.darkBackground
                      ? Colors.white.withValues(alpha: 0.10)
                      : AppConstants.navyBlue.withValues(alpha: 0.06),
                  border: Border.all(
                    color: widget.darkBackground
                        ? Colors.white.withValues(alpha: 0.22)
                        : AppConstants.navyBlue.withValues(alpha: 0.12),
                  ),
                ),
                padding: const EdgeInsets.all(5),
                child: Image.asset(
                  'assets/icons/app-symbol.png',
                  fit: BoxFit.contain,
                  errorBuilder: (_, _, _) => const Icon(
                    Icons.account_balance_rounded,
                    color: AppConstants.goldBright,
                    size: 24,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Text(
          widget.title,
          textAlign: TextAlign.center,
          style: TextStyle(
            color: titleColor,
            fontWeight: FontWeight.w800,
            fontSize: 17,
            letterSpacing: 0.2,
          ),
        ),
        const SizedBox(height: 5),
        Text(
          widget.subtitle,
          textAlign: TextAlign.center,
          style: TextStyle(
            color: subColor,
            fontSize: 12.5,
            fontWeight: FontWeight.w600,
          ),
        ),
      ],
    );
  }
}

class _ArcRingPainter extends CustomPainter {
  final Color color;
  final Color trackColor;
  final double strokeWidth;
  final double sweepRadians;

  const _ArcRingPainter({
    required this.color,
    required this.trackColor,
    required this.strokeWidth,
    required this.sweepRadians,
  });

  @override
  void paint(Canvas canvas, Size size) {
    final rect = Offset.zero & size;
    final trackPaint = Paint()
      ..color = trackColor
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth;
    canvas.drawArc(rect.deflate(strokeWidth), 0, math.pi * 2, false, trackPaint);

    final arcPaint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth
      ..strokeCap = StrokeCap.round;
    canvas.drawArc(rect.deflate(strokeWidth), 0, sweepRadians, false, arcPaint);
  }

  @override
  bool shouldRepaint(covariant _ArcRingPainter oldDelegate) {
    return oldDelegate.color != color ||
        oldDelegate.strokeWidth != strokeWidth ||
        oldDelegate.sweepRadians != sweepRadians;
  }
}

/// Host transisi halaman dengan loading spinner berputar singkat setiap kali berganti halaman/tab.
class PageSwitchLoadingHost extends StatefulWidget {
  final int currentIndex;
  final List<String> pageTitles;
  final Widget child;
  final Duration loaderDuration;

  const PageSwitchLoadingHost({
    super.key,
    required this.currentIndex,
    required this.pageTitles,
    required this.child,
    this.loaderDuration = const Duration(milliseconds: 220),
  });

  @override
  State<PageSwitchLoadingHost> createState() => _PageSwitchLoadingHostState();
}

class _PageSwitchLoadingHostState extends State<PageSwitchLoadingHost> {
  bool _isSwitching = false;
  Timer? _timer;

  @override
  void didUpdateWidget(covariant PageSwitchLoadingHost oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.currentIndex != widget.currentIndex) {
      _timer?.cancel();
      setState(() => _isSwitching = true);
      _timer = Timer(widget.loaderDuration, () {
        if (mounted) {
          setState(() => _isSwitching = false);
        }
      });
    }
  }

  @override
  void dispose() {
    _timer?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final maxIdx = widget.pageTitles.isEmpty ? 0 : widget.pageTitles.length - 1;
    final idx = widget.currentIndex.clamp(0, maxIdx).toInt();
    final title = widget.pageTitles.isNotEmpty ? widget.pageTitles[idx] : 'Halaman';

    return Stack(
      children: [
        AnimatedSwitcher(
          duration: const Duration(milliseconds: 300),
          switchInCurve: Curves.easeOutCubic,
          switchOutCurve: Curves.easeInCubic,
          transitionBuilder: (child, anim) {
            return FadeTransition(
              opacity: anim,
              child: SlideTransition(
                position: Tween<Offset>(
                  begin: const Offset(0, 0.025),
                  end: Offset.zero,
                ).animate(anim),
                child: child,
              ),
            );
          },
          child: KeyedSubtree(
            key: ValueKey<int>(widget.currentIndex),
            child: widget.child,
          ),
        ),
        Positioned.fill(
          child: IgnorePointer(
            ignoring: !_isSwitching,
            child: AnimatedOpacity(
              opacity: _isSwitching ? 1.0 : 0.0,
              duration: const Duration(milliseconds: 160),
              curve: Curves.easeOutCubic,
              child: _isSwitching
                  ? Container(
                      color: AppConstants.navyDeep.withValues(alpha: 0.72),
                      alignment: Alignment.center,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 28,
                          vertical: 22,
                        ),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(24),
                          color: AppConstants.navyPrimary.withValues(alpha: 0.94),
                          border: Border.all(
                            color: Colors.white.withValues(alpha: 0.2),
                          ),
                          boxShadow: [
                            BoxShadow(
                              color: Colors.black.withValues(alpha: 0.32),
                              blurRadius: 24,
                              offset: const Offset(0, 10),
                            ),
                          ],
                        ),
                        child: SpinningSinerGoLoader(
                          title: 'Membuka $title...',
                          subtitle: 'Menyiapkan tampilan & animasi',
                          size: 86,
                          darkBackground: true,
                        ),
                      ),
                    )
                  : const SizedBox.shrink(),
            ),
          ),
        ),
      ],
    );
  }
}

/// Titik indikator status Live yang berdenyut halus.
class AnimatedPulseDot extends StatefulWidget {
  final Color color;
  final double size;

  const AnimatedPulseDot({
    super.key,
    this.color = const Color(0xFF22C55E),
    this.size = 8,
  });

  @override
  State<AnimatedPulseDot> createState() => _AnimatedPulseDotState();
}

class _AnimatedPulseDotState extends State<AnimatedPulseDot>
    with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1400),
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _ctrl,
      builder: (_, _) {
        final scale = 0.88 + (_ctrl.value * 0.26);
        return Transform.scale(
          scale: scale,
          child: Container(
            width: widget.size,
            height: widget.size,
            decoration: BoxDecoration(
              shape: BoxShape.circle,
              color: widget.color,
              boxShadow: [
                BoxShadow(
                  color: widget.color.withValues(alpha: 0.48),
                  blurRadius: 6 + (_ctrl.value * 4),
                  spreadRadius: 1,
                ),
              ],
            ),
          ),
        );
      },
    );
  }
}

/// Tombol interaktif dengan animasi tekan (scale), hover elevation, & state kontras tinggi.
class AnimatedPressButton extends StatefulWidget {
  final VoidCallback? onPressed;
  final Widget icon;
  final Widget label;
  final Color backgroundColor;
  final Color foregroundColor;
  final Color? borderColor;
  final Color? disabledBackgroundColor;
  final Color? disabledForegroundColor;
  final Color? disabledBorderColor;
  final bool isLoading;

  const AnimatedPressButton({
    super.key,
    required this.onPressed,
    required this.icon,
    required this.label,
    required this.backgroundColor,
    required this.foregroundColor,
    this.borderColor,
    this.disabledBackgroundColor,
    this.disabledForegroundColor,
    this.disabledBorderColor,
    this.isLoading = false,
  });

  @override
  State<AnimatedPressButton> createState() => _AnimatedPressButtonState();
}

class _AnimatedPressButtonState extends State<AnimatedPressButton> {
  bool _isPressed = false;
  bool _isHovered = false;

  @override
  Widget build(BuildContext context) {
    final enabled = widget.onPressed != null && !widget.isLoading;
    final bg = enabled
        ? widget.backgroundColor
        : (widget.disabledBackgroundColor ?? widget.backgroundColor);
    final fg = enabled
        ? widget.foregroundColor
        : (widget.disabledForegroundColor ?? widget.foregroundColor);
    final border = enabled
        ? widget.borderColor
        : (widget.disabledBorderColor ?? widget.borderColor);

    return MouseRegion(
      cursor: enabled ? SystemMouseCursors.click : SystemMouseCursors.basic,
      onEnter: (_) => setState(() => _isHovered = true),
      onExit: (_) => setState(() {
        _isHovered = false;
        _isPressed = false;
      }),
      child: GestureDetector(
        onTapDown: enabled ? (_) => setState(() => _isPressed = true) : null,
        onTapUp: enabled ? (_) => setState(() => _isPressed = false) : null,
        onTapCancel: enabled ? () => setState(() => _isPressed = false) : null,
        onTap: enabled ? widget.onPressed : null,
        child: AnimatedScale(
          scale: _isPressed ? 0.95 : (_isHovered && enabled ? 1.02 : 1.0),
          duration: const Duration(milliseconds: 140),
          curve: Curves.easeOutCubic,
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 200),
            curve: Curves.easeOutCubic,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 11),
            decoration: BoxDecoration(
              color: bg,
              borderRadius: BorderRadius.circular(12),
              border: border != null ? Border.all(color: border, width: 1.4) : null,
              boxShadow: enabled
                  ? [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: _isHovered ? 0.24 : 0.14),
                        blurRadius: _isHovered ? 14 : 8,
                        offset: Offset(0, _isHovered ? 5 : 3),
                      ),
                    ]
                  : null,
            ),
            child: IconTheme(
              data: IconThemeData(color: fg, size: 18),
              child: DefaultTextStyle.merge(
                style: TextStyle(
                  color: fg,
                  fontSize: 13.5,
                  fontWeight: FontWeight.w700,
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    if (widget.isLoading)
                      SizedBox(
                        width: 16,
                        height: 16,
                        child: CircularProgressIndicator(
                          strokeWidth: 2.2,
                          color: fg,
                        ),
                      )
                    else
                      widget.icon,
                    const SizedBox(width: 8),
                    Flexible(child: widget.label),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}

/// Animasi masuk halus (fade + slide + scale ringan) saat card/halaman tampil.
class AnimatedEntrance extends StatefulWidget {
  final Widget child;
  final Duration delay;

  const AnimatedEntrance({
    super.key,
    required this.child,
    this.delay = Duration.zero,
  });

  @override
  State<AnimatedEntrance> createState() => _AnimatedEntranceState();
}

class _AnimatedEntranceState extends State<AnimatedEntrance>
    with SingleTickerProviderStateMixin {
  late final AnimationController _ctrl;
  late final Animation<double> _opacity;
  late final Animation<Offset> _offset;
  late final Animation<double> _scale;
  Timer? _delayTimer;

  @override
  void initState() {
    super.initState();
    _ctrl = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 380),
    );
    _opacity = CurvedAnimation(parent: _ctrl, curve: Curves.easeOut);
    _offset = Tween<Offset>(
      begin: const Offset(0, 0.04),
      end: Offset.zero,
    ).animate(CurvedAnimation(parent: _ctrl, curve: Curves.easeOutCubic));
    _scale = Tween<double>(begin: 0.98, end: 1.0).animate(
      CurvedAnimation(parent: _ctrl, curve: Curves.easeOutCubic),
    );

    if (widget.delay == Duration.zero) {
      _ctrl.forward();
    } else {
      _delayTimer = Timer(widget.delay, () {
        if (mounted) _ctrl.forward();
      });
    }
  }

  @override
  void dispose() {
    _delayTimer?.cancel();
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return FadeTransition(
      opacity: _opacity,
      child: SlideTransition(
        position: _offset,
        child: ScaleTransition(
          scale: _scale,
          child: widget.child,
        ),
      ),
    );
  }
}
