import 'package:flutter/foundation.dart';
import '../../../../core/utils/date_time_utils.dart';
import '../../../../data/models/announcement.dart';
import '../../../../data/models/attendance_record.dart';
import '../../../../data/models/branch_policy.dart';
import '../../../../data/models/leave_request.dart';
import '../../../../data/models/permission_request.dart';
import '../../../../data/models/user_account.dart';
import '../../../../data/repositories/attendance_repository.dart';
import '../../../../data/services/pdf_export_service.dart';

class AdminViewModel extends ChangeNotifier {
  AdminViewModel({
    required AttendanceRepository repository,
    required UserAccount currentUser,
  })  : _repo = repository,
        _user = currentUser;

  final AttendanceRepository _repo;

  UserAccount _user;
  UserAccount get user => _user;

  bool _isBusy = false;
  bool get isBusy => _isBusy;

  String? _statusMessage;
  String? get statusMessage => _statusMessage;

  bool _statusIsError = false;
  bool get statusIsError => _statusIsError;

  bool get isDbConnected => _repo.isConnected;
  String get dbName => _repo.dbName;
  String get apiUrl => _repo.apiUrl;

  List<UserAccount> get accounts => _repo.bundle.accounts;
  List<AttendanceRecord> get attendance => _repo.bundle.attendance;
  List<LeaveRequest> get leaves => _repo.bundle.leaves;
  List<PermissionRequest> get permissions => _repo.bundle.permissions;
  List<Announcement> get announcements => _repo.bundle.announcements;
  BranchPolicy get branchPolicy => _repo.bundle.branchPolicy;

  int get pendingLeaveCount => leaves
      .where((l) => l.status.toLowerCase().contains('menunggu') || l.status.toLowerCase().contains('ditahan'))
      .length;

  int get pendingPermissionCount => permissions
      .where((p) => p.status.toLowerCase().contains('menunggu') || p.status.toLowerCase().contains('ditahan'))
      .length;

  int get totalPendingApprovals => pendingLeaveCount + pendingPermissionCount;

  List<AttendanceRecord> get todayAttendance {
    final today = DateTimeUtils.toIsoDate(DateTimeUtils.nowWib());
    return attendance.where((a) => a.date == today).toList();
  }

  Future<void> refreshData() async {
    _isBusy = true;
    notifyListeners();
    try {
      await _repo.refreshStatusAndData(lite: true, omitPhotos: true);
      _user = _repo.findUserById(_user.id) ?? _user;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<AttendanceRecord> loadRecordPhotos(AttendanceRecord record) {
    return _repo.loadAttendancePhotosIfNeeded(record);
  }

  Future<void> decideLeave({
    required String leaveId,
    required String status,
    String approvalNote = '',
  }) async {
    await _runAction(
      () => _repo.decideLeave(
        leaveId: leaveId,
        status: status,
        approvedBy: _user.fullName,
        approvalNote: approvalNote,
      ),
      'Status cuti diperbarui menjadi "$status" di MySQL.',
    );
  }

  Future<void> decidePermission({
    required String permId,
    required String status,
    String approvalNote = '',
  }) async {
    await _runAction(
      () => _repo.decidePermission(
        permId: permId,
        status: status,
        approvedBy: _user.fullName,
        approvalNote: approvalNote,
      ),
      'Status izin diperbarui menjadi "$status" di MySQL.',
    );
  }

  Future<void> deleteAttendance(String id) async {
    await _runAction(
      () => _repo.deleteAttendance(id),
      'Catatan absensi berhasil dihapus dari database.',
    );
  }

  Future<void> updateUser({
    required String userId,
    required String fullName,
    required String nip,
    required String phone,
    required String specialization,
    required String role,
  }) async {
    await _runAction(
      () => _repo.updateUser({
        'user_id': userId,
        'full_name': fullName.trim(),
        'nip': nip.trim(),
        'phone': phone.trim(),
        'specialization': specialization.trim(),
        'role': role,
      }),
      'Data pegawai berhasil diperbarui di database.',
    );
  }

  Future<void> deleteUser(String userId) async {
    await _runAction(
      () => _repo.deleteUser(userId),
      'Akun pegawai beserta datanya berhasil dihapus.',
    );
  }

  Future<void> saveBranchPolicy(BranchPolicy policy) async {
    await _runAction(
      () => _repo.saveBranchPolicy(policy),
      'Kebijakan jam kerja & lembur cabang berhasil disimpan ke MySQL.',
    );
  }

  Future<void> saveAnnouncement({
    required String title,
    String letterNumber = '',
    String category = 'Pengumuman Operasional',
    String content = '',
  }) async {
    await _runAction(
      () => _repo.saveAnnouncement(
        title: title,
        letterNumber: letterNumber,
        category: category,
        eventDate: DateTimeUtils.toIsoDate(DateTimeUtils.nowWib()),
        content: content,
        createdBy: _user.fullName,
      ),
      'Pengumuman berhasil dipublikasikan ke semua pegawai.',
    );
  }

  Future<void> toggleAnnouncement(String id, bool isActive) async {
    await _runAction(
      () => _repo.toggleAnnouncement(id, isActive),
      isActive ? 'Pengumuman diaktifkan.' : 'Pengumuman dinonaktifkan.',
    );
  }

  Future<void> deleteAnnouncement(String id) async {
    await _runAction(
      () => _repo.deleteAnnouncement(id),
      'Pengumuman diarsipkan dan dihapus dari daftar aktif.',
    );
  }

  Future<void> exportPdf(List<AttendanceRecord> filtered, String subtitle) async {
    await PdfExportService.printAttendanceReport(
      records: filtered,
      policy: branchPolicy,
      titleSubtitle: subtitle,
      printedBy: _user.fullName,
    );
  }

  Future<void> _runAction(Future<void> Function() op, String successMsg) async {
    _isBusy = true;
    _statusMessage = null;
    _statusIsError = false;
    notifyListeners();
    try {
      await op();
      _statusMessage = successMsg;
      _statusIsError = false;
    } catch (e) {
      _statusMessage = e.toString().replaceFirst('Exception: ', '');
      _statusIsError = true;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }
}
