import '../../core/security/password_hasher.dart';
import '../models/attendance_record.dart';
import '../models/branch_policy.dart';
import '../models/leave_request.dart';
import '../models/permission_request.dart';
import '../models/sync_bundle.dart';
import '../models/user_account.dart';
import '../services/api_service.dart';
import '../services/local_storage_service.dart';

class AttendanceRepository {
  AttendanceRepository({
    required ApiService apiService,
    required LocalStorageService storageService,
  })  : _api = apiService,
        _storage = storageService;

  final ApiService _api;
  final LocalStorageService _storage;

  SyncBundle _bundle = SyncBundle.empty();
  SyncBundle get bundle => _bundle;

  String _apiUrl = LocalStorageService.defaultApiUrl();
  String get apiUrl => _apiUrl;

  bool _isConnected = false;
  bool get isConnected => _isConnected;

  String _dbName = '';
  String get dbName => _dbName;

  String _connectionMessage = '';
  String get connectionMessage => _connectionMessage;

  Future<void> init() async {
    _apiUrl = await _storage.getApiUrl();
    await refreshStatusAndData();
  }

  Future<void> setApiUrl(String url) async {
    await _storage.setApiUrl(url);
    _apiUrl = await _storage.getApiUrl();
    await refreshStatusAndData();
  }

  Future<String?> getSavedUserId() => _storage.getActiveUserId();
  Future<void> saveUserId(String? uid) => _storage.setActiveUserId(uid);
  Future<String?> getLastIdentifier() => _storage.getLastIdentifier();
  Future<void> saveLastIdentifier(String? id) => _storage.setLastIdentifier(id);

  Future<void> refreshStatusAndData({bool lite = false, String? userId}) async {
    try {
      final status = await _api.checkStatus(_apiUrl);
      _isConnected = status.connected;
      _dbName = status.database;
      _connectionMessage = status.message;
    } catch (e) {
      _isConnected = false;
      _dbName = '';
      _connectionMessage = e.toString().replaceFirst('Exception: ', '');
    }

    try {
      _bundle = await _api.fetchAll(_apiUrl, lite: lite, userId: userId);
      _isConnected = true;
    } catch (e) {
      _isConnected = false;
      _connectionMessage = e.toString().replaceFirst('Exception: ', '');
    }
  }

  UserAccount? findUserById(String id) {
    for (final u in _bundle.accounts) {
      if (u.id == id) return u;
    }
    return null;
  }

  UserAccount? findUserByIdentifier(String rawIdentifier) {
    final target = rawIdentifier.trim().toLowerCase();
    if (target.isEmpty) return null;
    for (final u in _bundle.accounts) {
      if (u.email.trim().toLowerCase() == target ||
          u.username.trim().toLowerCase() == target ||
          (u.nip ?? '').trim().toLowerCase() == target) {
        return u;
      }
    }
    return null;
  }

  Future<UserAccount> authenticate(String identifier, String password) async {
    await refreshStatusAndData();
    if (!_isConnected && _bundle.accounts.isEmpty) {
      throw Exception(
        'Tidak dapat terhubung ke backend PHP/MySQL ($_apiUrl). Pastikan Apache & MySQL di Laragon aktif.',
      );
    }

    final account = findUserByIdentifier(identifier);
    if (account == null) {
      throw Exception('Email, NIP, atau username tidak ditemukan di database.');
    }

    final valid = await PasswordHasher.verifyPassword(
      password: password,
      saltBase64: account.passwordSalt,
      expectedHashBase64: account.passwordHash,
    );
    if (!valid) {
      throw Exception('Kata sandi tidak sesuai.');
    }

    await saveUserId(account.id);
    await saveLastIdentifier(identifier);
    await _api.sendPresence(
      _apiUrl,
      userId: account.id,
      employeeName: account.fullName,
      event: 'login',
    );
    return account;
  }

  Future<void> registerAccount(UserAccount newAccount) async {
    await _api.syncAll(
      _apiUrl,
      accounts: [newAccount],
      activeUserId: newAccount.id,
    );
    await refreshStatusAndData();
  }

  Future<void> saveAttendance(AttendanceRecord record) async {
    await _api.saveAttendance(_apiUrl, record);
    await refreshStatusAndData();
  }

  Future<void> submitLeave(LeaveRequest leave) async {
    await _api.syncAll(
      _apiUrl,
      leaves: [leave],
      activeUserId: leave.userId,
    );
    await refreshStatusAndData();
  }

  Future<void> submitPermission(PermissionRequest perm) async {
    await _api.syncAll(
      _apiUrl,
      permissions: [perm],
      activeUserId: perm.userId,
    );
    await refreshStatusAndData();
  }

  Future<void> decideLeave({
    required String leaveId,
    required String status,
    required String approvedBy,
    String approvalNote = '',
  }) async {
    await _api.approveLeave(
      _apiUrl,
      leaveId: leaveId,
      status: status,
      approvedBy: approvedBy,
      approvalNote: approvalNote,
    );
    await refreshStatusAndData();
  }

  Future<void> decidePermission({
    required String permId,
    required String status,
    required String approvedBy,
    String approvalNote = '',
  }) async {
    await _api.approvePermission(
      _apiUrl,
      permId: permId,
      status: status,
      approvedBy: approvedBy,
      approvalNote: approvalNote,
    );
    await refreshStatusAndData();
  }

  Future<void> updateUser(Map<String, dynamic> payload) async {
    await _api.updateUser(_apiUrl, payload);
    await refreshStatusAndData();
  }

  Future<void> updatePassword({
    required String userId,
    required String email,
    required String newPassword,
  }) async {
    final pair = await PasswordHasher.hashNewPassword(newPassword);
    await _api.updatePassword(
      _apiUrl,
      userId: userId,
      email: email,
      passwordSalt: pair.saltBase64,
      passwordHash: pair.hashBase64,
    );
    await refreshStatusAndData();
  }

  Future<void> deleteAttendance(String id) async {
    await _api.deleteAttendance(_apiUrl, id);
    await refreshStatusAndData();
  }

  Future<void> deleteUser(String userId) async {
    await _api.deleteUser(_apiUrl, userId);
    await refreshStatusAndData();
  }

  Future<void> saveBranchPolicy(BranchPolicy policy) async {
    await _api.saveBranchPolicy(_apiUrl, policy);
    await refreshStatusAndData();
  }

  Future<void> saveAnnouncement({
    String? id,
    required String title,
    String letterNumber = '',
    String category = 'Pengumuman Operasional',
    String? eventDate,
    String content = '',
    required String createdBy,
  }) async {
    await _api.saveAnnouncement(
      _apiUrl,
      id: id,
      title: title,
      letterNumber: letterNumber,
      category: category,
      eventDate: eventDate,
      content: content,
      createdBy: createdBy,
    );
    await refreshStatusAndData();
  }

  Future<void> toggleAnnouncement(String id, bool isActive) async {
    await _api.toggleAnnouncement(_apiUrl, id, isActive);
    await refreshStatusAndData();
  }

  Future<void> deleteAnnouncement(String id) async {
    await _api.deleteAnnouncement(_apiUrl, id);
    await refreshStatusAndData();
  }

  Future<void> logout(UserAccount? user) async {
    if (user != null) {
      await _api.sendPresence(
        _apiUrl,
        userId: user.id,
        employeeName: user.fullName,
        event: 'logout',
      );
    }
    await saveUserId(null);
  }
}
