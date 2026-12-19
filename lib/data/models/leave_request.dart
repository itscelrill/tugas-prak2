class LeaveRequest {
  final String id;
  final String userId;
  final String employeeName;
  final String leaveType;
  final String date;
  final String startDate;
  final String endDate;
  final double days;
  final String reason;
  final String emergencyContact;
  final String supervisorName;
  final String status;
  final String? approvedBy;
  final String? approvedAt;
  final String approvalNote;

  const LeaveRequest({
    required this.id,
    required this.userId,
    required this.employeeName,
    required this.leaveType,
    required this.date,
    required this.startDate,
    required this.endDate,
    required this.days,
    required this.reason,
    this.emergencyContact = '',
    this.supervisorName = '',
    this.status = 'Menunggu Persetujuan Atasan',
    this.approvedBy,
    this.approvedAt,
    this.approvalNote = '',
  });

  factory LeaveRequest.fromJson(Map<String, dynamic> json) {
    final start = (json['startDate'] ?? json['start_date'] ?? json['date'] ?? '').toString();
    final end = (json['endDate'] ?? json['end_date'] ?? start).toString();
    final rawDays = json['days'];
    final daysVal = rawDays is num ? rawDays.toDouble() : (double.tryParse(rawDays?.toString() ?? '1') ?? 1.0);
    return LeaveRequest(
      id: (json['id'] ?? '').toString(),
      userId: (json['userId'] ?? json['user_id'] ?? '').toString(),
      employeeName: (json['employeeName'] ?? json['employee_name'] ?? 'Karyawan').toString(),
      leaveType: (json['leaveType'] ?? json['leave_type'] ?? 'Cuti Tahunan').toString(),
      date: (json['date'] ?? start).toString(),
      startDate: start,
      endDate: end,
      days: daysVal,
      reason: (json['reason'] ?? '').toString(),
      emergencyContact: (json['emergencyContact'] ?? json['emergency_contact'] ?? '').toString(),
      supervisorName: (json['supervisorName'] ?? json['supervisor_name'] ?? '').toString(),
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
      'leaveType': leaveType,
      'date': date,
      'startDate': startDate,
      'endDate': endDate,
      'days': days,
      'reason': reason,
      'emergencyContact': emergencyContact,
      'supervisorName': supervisorName,
      'status': status,
      'approvedBy': approvedBy,
      'approvedAt': approvedAt,
      'approvalNote': approvalNote,
    };
  }
}
