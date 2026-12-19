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
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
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

class SummaryStatCard extends StatelessWidget {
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
  Widget build(BuildContext context) {
    return Card(
      child: Container(
        decoration: BoxDecoration(
          borderRadius: BorderRadius.circular(16),
          border: Border(top: BorderSide(color: accentColor, width: 3.5)),
        ),
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(icon, size: 17, color: accentColor),
                const SizedBox(width: 6),
                Expanded(
                  child: Text(
                    label,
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
            Text(
              value,
              style: const TextStyle(
                fontSize: 24,
                fontWeight: FontWeight.w800,
                color: AppConstants.navyPrimary,
              ),
            ),
            const SizedBox(height: 2),
            Text(
              subtitle,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 11, color: AppConstants.textMuted),
            ),
          ],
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
      child: Container(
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
