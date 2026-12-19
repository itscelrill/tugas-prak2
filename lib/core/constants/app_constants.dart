import 'package:flutter/material.dart';

class AppConstants {
  static const String appName = 'SinerGo';
  static const String appTitle = 'SinerGo — Absensi Karyawan Bank Mandiri Taspen';
  static const String branchName = 'Bank Mandiri Taspen KCP Cibinong';
  static const String branchAddress =
      'Jl. Raya Mayor Oking, Cirimekar, Cibinong, Kab. Bogor';
  static const String branchSupervisorDefault = 'Kepala Cabang Cibinong';

  static const double officeLatitude = -6.471597;
  static const double officeLongitude = 106.862024;
  static const int defaultGeofenceRadius = 1000;
  static const int passwordHashIterations = 210000;

  static const String dbName = 'db_absensi_tugas2';

  // Brand Colors (Mandiri Taspen Navy & Gold)
  static const Color navyDeep = Color(0xFF071F40);
  static const Color navyPrimary = Color(0xFF092F59);
  static const Color navyBlue = Color(0xFF003D79);
  static const Color navyLight = Color(0xFF0B5394);
  static const Color goldPrimary = Color(0xFFF4A900);
  static const Color goldBright = Color(0xFFFFC400);
  static const Color goldSoft = Color(0xFFFFF5DB);

  static const Color canvasBg = Color(0xFFF3F6FA);
  static const Color surfaceWhite = Color(0xFFFFFFFF);
  static const Color borderSlate = Color(0xFFE2E8F0);
  static const Color textPrimary = Color(0xFF0F172A);
  static const Color textMuted = Color(0xFF64748B);

  static const Color successFg = Color(0xFF15803D);
  static const Color successBg = Color(0xFFDCFCE7);
  static const Color warningFg = Color(0xFFB45309);
  static const Color warningBg = Color(0xFFFEF3C7);
  static const Color dangerFg = Color(0xFFB91C1C);
  static const Color dangerBg = Color(0xFFFEE2E2);
  static const Color infoFg = Color(0xFF0369A1);
  static const Color infoBg = Color(0xFFE0F2FE);
  static const Color purpleFg = Color(0xFF7E22CE);
  static const Color purpleBg = Color(0xFFF3E8FF);
}
