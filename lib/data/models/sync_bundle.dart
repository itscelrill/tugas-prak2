import 'announcement.dart';
import 'attendance_record.dart';
import 'branch_policy.dart';
import 'leave_request.dart';
import 'permission_request.dart';
import 'user_account.dart';

class SyncBundle {
  final String databaseName;
  final List<UserAccount> accounts;
  final List<AttendanceRecord> attendance;
  final List<LeaveRequest> leaves;
  final List<PermissionRequest> permissions;
  final List<Announcement> announcements;
  final BranchPolicy branchPolicy;

  const SyncBundle({
    this.databaseName = '',
    required this.accounts,
    required this.attendance,
    required this.leaves,
    required this.permissions,
    required this.announcements,
    required this.branchPolicy,
  });

  factory SyncBundle.empty() {
    return const SyncBundle(
      databaseName: '',
      accounts: [],
      attendance: [],
      leaves: [],
      permissions: [],
      announcements: [],
      branchPolicy: BranchPolicy(),
    );
  }

  SyncBundle copyWith({
    String? databaseName,
    List<UserAccount>? accounts,
    List<AttendanceRecord>? attendance,
    List<LeaveRequest>? leaves,
    List<PermissionRequest>? permissions,
    List<Announcement>? announcements,
    BranchPolicy? branchPolicy,
  }) {
    return SyncBundle(
      databaseName: databaseName ?? this.databaseName,
      accounts: accounts ?? this.accounts,
      attendance: attendance ?? this.attendance,
      leaves: leaves ?? this.leaves,
      permissions: permissions ?? this.permissions,
      announcements: announcements ?? this.announcements,
      branchPolicy: branchPolicy ?? this.branchPolicy,
    );
  }

  factory SyncBundle.fromJson(Map<String, dynamic> json) {
    List<T> parseList<T>(dynamic raw, T Function(Map<String, dynamic>) mapper) {
      if (raw is! List) return [];
      return raw
          .whereType<Map>()
          .map((e) => mapper(Map<String, dynamic>.from(e)))
          .toList();
    }

    final policyRaw = json['branchPolicy'];
    final policy = policyRaw is Map
        ? BranchPolicy.fromJson(Map<String, dynamic>.from(policyRaw))
        : const BranchPolicy();

    return SyncBundle(
      databaseName: (json['database'] ?? '').toString(),
      accounts: parseList(json['accounts'], UserAccount.fromJson),
      attendance: parseList(json['attendance'], AttendanceRecord.fromJson),
      leaves: parseList(json['leaves'], LeaveRequest.fromJson),
      permissions: parseList(json['permissions'], PermissionRequest.fromJson),
      announcements: parseList(json['announcements'], Announcement.fromJson),
      branchPolicy: policy,
    );
  }
}
