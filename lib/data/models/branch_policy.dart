class BranchPolicy {
  final String checkinTime;
  final int lateTolerance;
  final String checkoutTime;
  final int geofenceRadius;
  final String overtimeStartTime;
  final String overtimeEndTime;
  final int overtimeMaxMinutes;
  final int overtimeWarningMinutes;
  final bool autoCheckoutEnabled;

  const BranchPolicy({
    this.checkinTime = '07:30',
    this.lateTolerance = 15,
    this.checkoutTime = '17:00',
    this.geofenceRadius = 1000,
    this.overtimeStartTime = '17:00',
    this.overtimeEndTime = '21:00',
    this.overtimeMaxMinutes = 180,
    this.overtimeWarningMinutes = 15,
    this.autoCheckoutEnabled = true,
  });

  factory BranchPolicy.fromJson(Map<String, dynamic> json) {
    int toInt(dynamic v, int fb) => v is num ? v.toInt() : (int.tryParse(v?.toString() ?? '') ?? fb);
    bool toBool(dynamic v, bool fb) {
      if (v is bool) return v;
      if (v is num) return v != 0;
      return fb;
    }

    return BranchPolicy(
      checkinTime: (json['checkinTime'] ?? json['checkin_time'] ?? '07:30').toString(),
      lateTolerance: toInt(json['lateTolerance'] ?? json['late_tolerance'], 15),
      checkoutTime: (json['checkoutTime'] ?? json['checkout_time'] ?? '17:00').toString(),
      geofenceRadius: toInt(json['geofenceRadius'] ?? json['geofence_radius'], 1000),
      overtimeStartTime: (json['overtimeStartTime'] ?? json['overtime_start_time'] ?? '17:00').toString(),
      overtimeEndTime: (json['overtimeEndTime'] ?? json['overtime_end_time'] ?? '21:00').toString(),
      overtimeMaxMinutes: toInt(json['overtimeMaxMinutes'] ?? json['overtime_max_minutes'], 180),
      overtimeWarningMinutes: toInt(json['overtimeWarningMinutes'] ?? json['overtime_warning_minutes'], 15),
      autoCheckoutEnabled: toBool(json['autoCheckoutEnabled'] ?? json['auto_checkout_enabled'], true),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'checkinTime': checkinTime,
      'lateTolerance': lateTolerance,
      'checkoutTime': checkoutTime,
      'geofenceRadius': geofenceRadius,
      'overtimeStartTime': overtimeStartTime,
      'overtimeEndTime': overtimeEndTime,
      'overtimeMaxMinutes': overtimeMaxMinutes,
      'overtimeWarningMinutes': overtimeWarningMinutes,
      'autoCheckoutEnabled': autoCheckoutEnabled ? 1 : 0,
    };
  }
}
