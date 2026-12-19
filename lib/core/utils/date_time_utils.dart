import 'dart:math';
import '../constants/app_constants.dart';

class AttendanceEvalResult {
  final String checkInStatus;
  final int lateMinutes;
  final String checkOutStatus;
  final int earlyLeaveMinutes;
  final int workDurationMinutes;

  const AttendanceEvalResult({
    required this.checkInStatus,
    required this.lateMinutes,
    required this.checkOutStatus,
    required this.earlyLeaveMinutes,
    required this.workDurationMinutes,
  });
}

class DateTimeUtils {
  static const List<String> _daysId = [
    'Senin',
    'Selasa',
    'Rabu',
    'Kamis',
    'Jumat',
    'Sabtu',
    'Minggu',
  ];

  static const List<String> _monthsId = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
  ];

  static const List<String> _monthsFullId = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
  ];

  /// Mengembalikan waktu WIB saat ini (UTC+7).
  static DateTime nowWib() {
    return DateTime.now().toUtc().add(const Duration(hours: 7));
  }

  static String toIsoDate(DateTime dt) {
    final y = dt.year.toString().padLeft(4, '0');
    final m = dt.month.toString().padLeft(2, '0');
    final d = dt.day.toString().padLeft(2, '0');
    return '$y-$m-$d';
  }

  /// Format standar di db_absensi: `HH.mm` (misal `07.35`).
  static String formatDotTime(DateTime dt) {
    final h = dt.hour.toString().padLeft(2, '0');
    final m = dt.minute.toString().padLeft(2, '0');
    return '$h.$m';
  }

  static String formatClockSeconds(DateTime dt) {
    final h = dt.hour.toString().padLeft(2, '0');
    final m = dt.minute.toString().padLeft(2, '0');
    final s = dt.second.toString().padLeft(2, '0');
    return '$h:$m:$s WIB';
  }

  static String formatDateId(String? isoDate, {bool withDay = false, bool fullMonth = false}) {
    if (isoDate == null || isoDate.trim().isEmpty) return '-';
    final parsed = DateTime.tryParse(isoDate.trim());
    if (parsed == null) return isoDate;
    final monthNames = fullMonth ? _monthsFullId : _monthsId;
    final datePart =
        '${parsed.day.toString().padLeft(2, '0')} ${monthNames[parsed.month - 1]} ${parsed.year}';
    if (!withDay) return datePart;
    return '${_daysId[parsed.weekday - 1]}, $datePart';
  }

  static String formatDuration(int minutes) {
    if (minutes <= 0) return '-';
    final h = minutes ~/ 60;
    final m = minutes % 60;
    if (h == 0) return '$m mnt';
    return '${h}j ${m}m';
  }

  /// Mengonversi `07.30` atau `07:30` ke total menit sejak 00:00.
  static int? parseTimeMinutes(String? timeStr) {
    if (timeStr == null || timeStr.trim().isEmpty) return null;
    final cleaned = timeStr.trim().replaceAll('.', ':');
    final parts = cleaned.split(':');
    if (parts.length < 2) return null;
    final h = int.tryParse(parts[0]);
    final m = int.tryParse(parts[1]);
    if (h == null || m == null || h < 0 || h > 23 || m < 0 || m > 59) return null;
    return h * 60 + m;
  }

  static AttendanceEvalResult evaluateAttendance({
    required String? checkIn,
    required String? checkOut,
    required String policyCheckIn,
    required int lateToleranceMinutes,
    required String policyCheckOut,
  }) {
    final inMin = parseTimeMinutes(checkIn);
    final outMin = parseTimeMinutes(checkOut);
    final targetIn = parseTimeMinutes(policyCheckIn) ?? (7 * 60 + 30);
    final targetOut = parseTimeMinutes(policyCheckOut) ?? (17 * 60);

    var checkInStatus = 'Belum Masuk';
    var lateMinutes = 0;
    if (inMin != null) {
      if (inMin <= targetIn + lateToleranceMinutes) {
        checkInStatus = 'Tepat Waktu';
      } else {
        checkInStatus = 'Terlambat';
        lateMinutes = inMin - targetIn;
      }
    }

    var checkOutStatus = inMin != null ? 'Belum Pulang' : '-';
    var earlyLeaveMinutes = 0;
    var workDurationMinutes = 0;

    if (outMin != null) {
      if (outMin < targetOut) {
        checkOutStatus = 'Pulang Cepat';
        earlyLeaveMinutes = targetOut - outMin;
      } else {
        checkOutStatus = 'Normal';
      }
      if (inMin != null) {
        workDurationMinutes = outMin >= inMin ? (outMin - inMin) : ((24 * 60 - inMin) + outMin);
      }
    }

    return AttendanceEvalResult(
      checkInStatus: checkInStatus,
      lateMinutes: lateMinutes,
      checkOutStatus: checkOutStatus,
      earlyLeaveMinutes: earlyLeaveMinutes,
      workDurationMinutes: workDurationMinutes,
    );
  }

  /// Menghitung jarak meter antara lokasi pegawai dan KCP Cibinong (Haversine).
  static int distanceMetersFromOffice(double lat, double lng) {
    const earthRadius = 6371000.0;
    double toRad(double deg) => deg * pi / 180.0;
    final dLat = toRad(lat - AppConstants.officeLatitude);
    final dLng = toRad(lng - AppConstants.officeLongitude);
    final a = pow(sin(dLat / 2), 2) +
        cos(toRad(AppConstants.officeLatitude)) *
            cos(toRad(lat)) *
            pow(sin(dLng / 2), 2);
    final c = 2 * asin(sqrt(a));
    return (earthRadius * c).round();
  }
}
