import 'package:flutter/material.dart';
import '../../../core/constants/app_constants.dart';

class StatusBadge extends StatelessWidget {
  final String label;
  final Color foreground;
  final Color background;

  const StatusBadge({
    super.key,
    required this.label,
    required this.foreground,
    required this.background,
  });

  factory StatusBadge.fromAttendanceStatus(String status) {
    final s = status.toLowerCase();
    if (s.contains('tepat') || s == 'normal' || s.contains('disetujui')) {
      return StatusBadge(
        label: status,
        foreground: AppConstants.successFg,
        background: AppConstants.successBg,
      );
    }
    if (s.contains('terlambat') || s.contains('menunggu') || s.contains('ditahan')) {
      return StatusBadge(
        label: status,
        foreground: AppConstants.warningFg,
        background: AppConstants.warningBg,
      );
    }
    if (s.contains('pulang cepat') || s.contains('lembur')) {
      return StatusBadge(
        label: status,
        foreground: AppConstants.infoFg,
        background: AppConstants.infoBg,
      );
    }
    if (s.contains('tolak') || s.contains('terputus')) {
      return StatusBadge(
        label: status,
        foreground: AppConstants.dangerFg,
        background: AppConstants.dangerBg,
      );
    }
    return StatusBadge(
      label: status,
      foreground: AppConstants.textMuted,
      background: const Color(0xFFF1F5F9),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: foreground.withValues(alpha: 0.22)),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w700,
          color: foreground,
        ),
      ),
    );
  }
}

class SummaryStatCard extends StatefulWidget {
  final String label;
  final String value;
  final String subtitle;
  final Color accentColor;
  final IconData icon;

  const SummaryStatCard({
    super.key,
    required this.label,
    required this.value,
    required this.subtitle,
    required this.accentColor,
    required this.icon,
  });

  @override
  State<SummaryStatCard> createState() => _SummaryStatCardState();
}

class _SummaryStatCardState extends State<SummaryStatCard> {
  bool _hovered = false;

  @override
  Widget build(BuildContext context) {
    final parsedTarget = int.tryParse(widget.value.trim());

    return MouseRegion(
      onEnter: (_) => setState(() => _hovered = true),
      onExit: (_) => setState(() => _hovered = false),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        curve: Curves.easeOutCubic,
        transform: Matrix4.translationValues(0, _hovered ? -2 : 0, 0),
        decoration: BoxDecoration(
          color: AppConstants.surfaceWhite,
          borderRadius: BorderRadius.circular(18),
          border: Border.all(
            color: _hovered
                ? widget.accentColor.withValues(alpha: 0.42)
                : AppConstants.borderSlate,
          ),
          boxShadow: [
            BoxShadow(
              color: widget.accentColor.withValues(alpha: _hovered ? 0.14 : 0.06),
              blurRadius: _hovered ? 16 : 10,
              offset: Offset(0, _hovered ? 6 : 3),
            ),
          ],
        ),
        child: Container(
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(18),
            border: Border(top: BorderSide(color: widget.accentColor, width: 3.5)),
          ),
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(5),
                    decoration: BoxDecoration(
                      color: widget.accentColor.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: Icon(widget.icon, size: 15, color: widget.accentColor),
                  ),
                  const SizedBox(width: 7),
                  Expanded(
                    child: Text(
                      widget.label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppConstants.textMuted,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 8),
              if (parsedTarget != null)
                TweenAnimationBuilder<int>(
                  tween: IntTween(begin: 0, end: parsedTarget),
                  duration: const Duration(milliseconds: 520),
                  curve: Curves.easeOutCubic,
                  builder: (_, val, _) => Text(
                    '$val',
                    style: const TextStyle(
                      fontSize: 24,
                      fontWeight: FontWeight.w800,
                      color: AppConstants.navyPrimary,
                    ),
                  ),
                )
              else
                Text(
                  widget.value,
                  style: const TextStyle(
                    fontSize: 24,
                    fontWeight: FontWeight.w800,
                    color: AppConstants.navyPrimary,
                  ),
                ),
              const SizedBox(height: 2),
              Text(
                widget.subtitle,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 11, color: AppConstants.textMuted),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class StyledDropdownPill<T> extends StatelessWidget {
  final T value;
  final List<DropdownMenuItem<T>> items;
  final ValueChanged<T?> onChanged;
  final IconData prefixIcon;

  const StyledDropdownPill({
    super.key,
    required this.value,
    required this.items,
    required this.onChanged,
    this.prefixIcon = Icons.calendar_month_rounded,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: const Color(0xFFCBD5E1), width: 1.2),
        boxShadow: [
          BoxShadow(
            color: AppConstants.navyPrimary.withValues(alpha: 0.06),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: DropdownButtonHideUnderline(
        child: DropdownButton<T>(
          value: value,
          items: items,
          onChanged: onChanged,
          isDense: true,
          borderRadius: BorderRadius.circular(14),
          dropdownColor: Colors.white,
          focusColor: Colors.transparent,
          icon: const Padding(
            padding: EdgeInsets.only(left: 6),
            child: Icon(
              Icons.keyboard_arrow_down_rounded,
              color: AppConstants.navyBlue,
              size: 20,
            ),
          ),
          style: Theme.of(context).textTheme.bodyMedium?.copyWith(
                fontSize: 13.5,
                fontWeight: FontWeight.w700,
                color: AppConstants.navyPrimary,
              ),
          selectedItemBuilder: (ctx) {
            return items.map((item) {
              return Row(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(prefixIcon, size: 16, color: AppConstants.navyBlue),
                  const SizedBox(width: 7),
                  item.child,
                ],
              );
            }).toList();
          },
        ),
      ),
    );
  }
}

class SinerGoAppEmblem extends StatelessWidget {
  final double height;
  final bool animated;
  final bool squareSymbolOnly;

  const SinerGoAppEmblem({
    super.key,
    this.height = 40,
    this.animated = false,
    this.squareSymbolOnly = false,
  });

  @override
  Widget build(BuildContext context) {
    final asset = squareSymbolOnly
        ? 'assets/icons/app-symbol.png'
        : (animated
            ? 'assets/icons/sinergo-logo-motion.webp'
            : 'assets/icons/sinergo-logo.png');

    return SizedBox(
      height: height,
      child: Image.asset(
        asset,
        height: height,
        fit: BoxFit.contain,
        errorBuilder: (_, _, _) => const Icon(
          Icons.account_balance_rounded,
          color: AppConstants.goldBright,
          size: 22,
        ),
      ),
    );
  }
}

class BrandLogosRow extends StatelessWidget {
  final double height;
  final bool darkBackground;

  const BrandLogosRow({
    super.key,
    this.height = 28,
    this.darkBackground = false,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: darkBackground ? Colors.white : const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppConstants.borderSlate),
        boxShadow: darkBackground
            ? [
                BoxShadow(
                  color: Colors.black.withValues(alpha: 0.14),
                  blurRadius: 10,
                  offset: const Offset(0, 3),
                ),
              ]
            : null,
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Image.asset(
            'assets/icons/danantara-indonesia.png',
            height: height * 0.85,
            fit: BoxFit.contain,
            errorBuilder: (_, _, _) => const Text(
              'DANANTARA',
              style: TextStyle(fontWeight: FontWeight.w800, fontSize: 11),
            ),
          ),
          const SizedBox(width: 10),
          Container(width: 1, height: height * 0.75, color: const Color(0xFFCBD5E1)),
          const SizedBox(width: 10),
          Image.asset(
            'assets/icons/mandiri-taspen-logo.png',
            height: height,
            fit: BoxFit.contain,
            errorBuilder: (_, _, _) => const Text(
              'MANDIRI TASPEN',
              style: TextStyle(
                fontWeight: FontWeight.w800,
                fontSize: 11,
                color: AppConstants.navyBlue,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class DbStatusChip extends StatelessWidget {
  final bool connected;
  final String dbName;
  final VoidCallback? onTap;

  const DbStatusChip({
    super.key,
    required this.connected,
    required this.dbName,
    this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    final label = connected
        ? 'MySQL (${dbName.isEmpty ? AppConstants.dbName : dbName})'
        : 'MySQL Terputus';
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(999),
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 220),
        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
        decoration: BoxDecoration(
          color: connected ? AppConstants.successBg : AppConstants.dangerBg,
          borderRadius: BorderRadius.circular(999),
          border: Border.all(
            color: (connected ? AppConstants.successFg : AppConstants.dangerFg)
                .withValues(alpha: 0.35),
          ),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(
              connected ? Icons.cloud_done_rounded : Icons.cloud_off_rounded,
              size: 14,
              color: connected ? AppConstants.successFg : AppConstants.dangerFg,
            ),
            const SizedBox(width: 5),
            Text(
              label,
              style: TextStyle(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: connected ? AppConstants.successFg : AppConstants.dangerFg,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
