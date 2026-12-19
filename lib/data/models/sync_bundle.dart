import 'announcement.dart';
import 'attendance_record.dart';
import 'branch_policy.dart';
import 'leave_request.dart';
import 'permission_request.dart';
import 'user_account.dart';

class SyncBundle {
  final List<UserAccount> accounts;
  final List<AttendanceRecord> attendance;
  final List<LeaveRequest> leaves;
  final List<PermissionRequest> permissions;
  final List<Announcement> announcements;
  final BranchPolicy branchPolicy;

  const SyncBundle({
    required this.accounts,
    required this.attendance,
    required this.leaves,
    required this.permissions,
    required this.announcements,
    required this.branchPolicy,
  });

  factory SyncBundle.empty() {
    return const SyncBundle(
      accounts: [],
      attendance: [],
      leaves: [],
      permissions: [],
      announcements: [],
      branchPolicy: BranchPolicy(),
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
      accounts: parseList(json['accounts'], UserAccount.fromJson),
      attendance: parseList(json['attendance'], AttendanceRecord.fromJson),
      leaves: parseList(json['leaves'], LeaveRequest.fromJson),
      permissions: parseList(json['permissions'], PermissionRequest.fromJson),
      announcements: parseList(json['announcements'], Announcement.fromJson),
      branchPolicy: policy,
    );
  }
}
