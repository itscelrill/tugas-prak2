class PermissionRequest {
  final String id;
  final String userId;
  final String employeeName;
  final String permissionType;
  final String date;
  final String duration;
  final String timeRange;
  final String reason;
  final String notes;
  final String status;
  final String? approvedBy;
  final String? approvedAt;
  final String approvalNote;

  const PermissionRequest({
    required this.id,
    required this.userId,
    required this.employeeName,
    required this.permissionType,
    required this.date,
    this.duration = '',
    this.timeRange = '',
    required this.reason,
    this.notes = '',
    this.status = 'Menunggu Persetujuan Atasan',
    this.approvedBy,
    this.approvedAt,
    this.approvalNote = '',
  });

  factory PermissionRequest.fromJson(Map<String, dynamic> json) {
    return PermissionRequest(
      id: (json['id'] ?? '').toString(),
      userId: (json['userId'] ?? json['user_id'] ?? '').toString(),
      employeeName: (json['employeeName'] ?? json['employee_name'] ?? 'Karyawan').toString(),
      permissionType: (json['permissionType'] ?? json['permission_type'] ?? 'Izin Terlambat').toString(),
      date: (json['date'] ?? '').toString(),
      duration: (json['duration'] ?? '').toString(),
      timeRange: (json['timeRange'] ?? json['time_range'] ?? '').toString(),
      reason: (json['reason'] ?? '').toString(),
      notes: (json['notes'] ?? '').toString(),
      status: (json['status'] ?? 'Menunggu Persetujuan Atasan').toString(),
      approvedBy: json['approvedBy']?.toString() ?? json['approved_by']?.toString(),
      approvedAt: json['approvedAt']?.toString() ?? json['approved_at']?.toString(),
      approvalNote: (json['approvalNote'] ?? json['approval_note'] ?? '').toString(),
    );
  }

  Map<String, dynamic> toJson() {
    return {
      'id': id,
      'userId': userId,
      'employeeName': employeeName,
      'permissionType': permissionType,
      'date': date,
      'duration': duration,
      'timeRange': timeRange,
      'reason': reason,
      'notes': notes,
      'status': status,
      'approvedBy': approvedBy,
      'approvedAt': approvedAt,
      'approvalNote': approvalNote,
    };
  }
}
