import 'dart:async';
import '../../core/constants/app_constants.dart';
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

  DateTime? _lastSyncedAt;

  Future<void> init() async {
    _apiUrl = await _storage.getApiUrl();
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> setApiUrl(String url) async {
    await _storage.setApiUrl(url);
    _apiUrl = await _storage.getApiUrl();
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<String?> getSavedUserId() => _storage.getActiveUserId();
  Future<void> saveUserId(String? uid) => _storage.setActiveUserId(uid);
  Future<String?> getLastIdentifier() => _storage.getLastIdentifier();
  Future<void> saveLastIdentifier(String? id) => _storage.setLastIdentifier(id);

  Future<void> refreshStatusAndData({
    bool lite = true,
    bool omitPhotos = true,
    String? userId,
  }) async {
    try {
      final fetched = await _api.fetchAll(
        _apiUrl,
        lite: lite,
        omitPhotos: omitPhotos,
        userId: userId,
      );
      _bundle = _mergePreservedPhotos(fetched, _bundle);
      _isConnected = true;
      _dbName = fetched.databaseName.isNotEmpty
          ? fetched.databaseName
          : (_dbName.isNotEmpty ? _dbName : AppConstants.dbName);
      _connectionMessage = 'Terhubung ke database MySQL Laragon ($_dbName)';
      _lastSyncedAt = DateTime.now();
    } catch (e) {
      _isConnected = false;
      _connectionMessage = e.toString().replaceFirst('Exception: ', '');
      // Jika fetch_all gagal, cek status ringan untuk diagnosa koneksi.
      try {
        final status = await _api.checkStatus(_apiUrl);
        _dbName = status.database;
        if (!status.connected) {
          _connectionMessage = status.message;
        }
      } catch (_) {}
    }
  }

  SyncBundle _mergePreservedPhotos(SyncBundle incoming, SyncBundle previous) {
    if (previous.attendance.isEmpty) return incoming;
    final prevById = <String, AttendanceRecord>{
      for (final r in previous.attendance) r.id: r,
    };
    final mergedAttendance = incoming.attendance.map((rec) {
      final prev = prevById[rec.id];
      if (prev == null) return rec;
      return rec.copyWith(
        checkInPhoto: _pickNonEmpty(rec.checkInPhoto, prev.checkInPhoto),
        checkOutPhoto: _pickNonEmpty(rec.checkOutPhoto, prev.checkOutPhoto),
        overtimeCheckInPhoto: _pickNonEmpty(
          rec.overtimeCheckInPhoto,
          prev.overtimeCheckInPhoto,
        ),
        overtimeCheckOutPhoto: _pickNonEmpty(
          rec.overtimeCheckOutPhoto,
          prev.overtimeCheckOutPhoto,
        ),
      );
    }).toList();
    return incoming.copyWith(attendance: mergedAttendance);
  }

  String? _pickNonEmpty(String? primary, String? fallback) {
    if (primary != null && primary.trim().isNotEmpty) return primary;
    if (fallback != null && fallback.trim().isNotEmpty) return fallback;
    return primary;
  }

  void _upsertLocalAttendance(AttendanceRecord saved, AttendanceRecord submitted) {
    final merged = saved.copyWith(
      checkInPhoto: _pickNonEmpty(saved.checkInPhoto, submitted.checkInPhoto),
      checkOutPhoto: _pickNonEmpty(saved.checkOutPhoto, submitted.checkOutPhoto),
      overtimeCheckInPhoto: _pickNonEmpty(
        saved.overtimeCheckInPhoto,
        submitted.overtimeCheckInPhoto,
      ),
      overtimeCheckOutPhoto: _pickNonEmpty(
        saved.overtimeCheckOutPhoto,
        submitted.overtimeCheckOutPhoto,
      ),
    );
    final updated = List<AttendanceRecord>.from(_bundle.attendance);
    final idx = updated.indexWhere((r) => r.id == merged.id);
    if (idx != -1) {
      updated[idx] = merged;
    } else {
      updated.insert(0, merged);
    }
    _bundle = _bundle.copyWith(attendance: updated);
    _isConnected = true;
  }

  Future<void> _silentRefreshLite() async {
    try {
      await refreshStatusAndData(lite: true, omitPhotos: true);
    } catch (_) {}
  }

  Future<AttendanceRecord> loadAttendancePhotosIfNeeded(
    AttendanceRecord record,
  ) async {
    final hasAnyPhoto = (record.checkInPhoto ?? '').isNotEmpty ||
        (record.checkOutPhoto ?? '').isNotEmpty ||
        (record.overtimeCheckInPhoto ?? '').isNotEmpty ||
        (record.overtimeCheckOutPhoto ?? '').isNotEmpty;
    if (hasAnyPhoto) return record;

    // Cek cache memori lokal terlebih dahulu.
    for (final existing in _bundle.attendance) {
      if (existing.id == record.id &&
          ((existing.checkInPhoto ?? '').isNotEmpty ||
              (existing.checkOutPhoto ?? '').isNotEmpty ||
              (existing.overtimeCheckInPhoto ?? '').isNotEmpty ||
              (existing.overtimeCheckOutPhoto ?? '').isNotEmpty)) {
        return existing;
      }
    }

    try {
      final photos = await _api.fetchAttendancePhotos(_apiUrl, record.id);
      final enriched = record.copyWith(
        checkInPhoto: photos['checkInPhoto'],
        checkOutPhoto: photos['checkOutPhoto'],
        overtimeCheckInPhoto: photos['overtimeCheckInPhoto'],
        overtimeCheckOutPhoto: photos['overtimeCheckOutPhoto'],
      );
      _upsertLocalAttendance(enriched, enriched);
      return enriched;
    } catch (_) {
      return record;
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
    final cacheFresh = _lastSyncedAt != null &&
        DateTime.now().difference(_lastSyncedAt!) < const Duration(seconds: 20);
    var account = cacheFresh ? findUserByIdentifier(identifier) : null;
    var didRefresh = false;

    if (!cacheFresh || _bundle.accounts.isEmpty || account == null) {
      await refreshStatusAndData(lite: true, omitPhotos: true);
      didRefresh = true;
      account = findUserByIdentifier(identifier);
    }

    if (!_isConnected && _bundle.accounts.isEmpty) {
      throw Exception(
        'Tidak dapat terhubung ke backend PHP/MySQL ($_apiUrl). Pastikan Apache & MySQL di Laragon aktif.',
      );
    }

    if (account == null) {
      throw Exception('Email, NIP, atau username tidak ditemukan di database.');
    }

    var valid = await PasswordHasher.verifyPassword(
      password: password,
      saltBase64: account.passwordSalt,
      expectedHashBase64: account.passwordHash,
    );

    if (!valid && !didRefresh) {
      await refreshStatusAndData(lite: true, omitPhotos: true);
      account = findUserByIdentifier(identifier) ?? account;
      valid = await PasswordHasher.verifyPassword(
        password: password,
        saltBase64: account.passwordSalt,
        expectedHashBase64: account.passwordHash,
      );
    }

    if (!valid) {
      throw Exception('Kata sandi tidak sesuai.');
    }

    final authenticated = account;
    await Future.wait([
      saveUserId(authenticated.id),
      saveLastIdentifier(identifier),
    ]);

    unawaited(
      _api.sendPresence(
        _apiUrl,
        userId: authenticated.id,
        employeeName: authenticated.fullName,
        event: 'login',
      ),
    );
    return authenticated;
  }

  Future<void> registerAccount(UserAccount newAccount) async {
    await _api.syncAll(
      _apiUrl,
      accounts: [newAccount],
      activeUserId: newAccount.id,
    );
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> saveAttendance(AttendanceRecord record) async {
    final saved = await _api.saveAttendance(_apiUrl, record);
    _upsertLocalAttendance(saved, record);
    unawaited(_silentRefreshLite());
  }

  Future<void> submitLeave(LeaveRequest leave) async {
    await _api.syncAll(
      _apiUrl,
      leaves: [leave],
      activeUserId: leave.userId,
    );
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> submitPermission(PermissionRequest perm) async {
    await _api.syncAll(
      _apiUrl,
      permissions: [perm],
      activeUserId: perm.userId,
    );
    await refreshStatusAndData(lite: true, omitPhotos: true);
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
    await refreshStatusAndData(lite: true, omitPhotos: true);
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
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> updateUser(Map<String, dynamic> payload) async {
    await _api.updateUser(_apiUrl, payload);
    await refreshStatusAndData(lite: true, omitPhotos: true);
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
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> deleteAttendance(String id) async {
    await _api.deleteAttendance(_apiUrl, id);
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> deleteUser(String userId) async {
    await _api.deleteUser(_apiUrl, userId);
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> saveBranchPolicy(BranchPolicy policy) async {
    await _api.saveBranchPolicy(_apiUrl, policy);
    await refreshStatusAndData(lite: true, omitPhotos: true);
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
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> toggleAnnouncement(String id, bool isActive) async {
    await _api.toggleAnnouncement(_apiUrl, id, isActive);
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> deleteAnnouncement(String id) async {
    await _api.deleteAnnouncement(_apiUrl, id);
    await refreshStatusAndData(lite: true, omitPhotos: true);
  }

  Future<void> logout(UserAccount? user) async {
    await saveUserId(null);
    if (user != null) {
      unawaited(
        _api.sendPresence(
          _apiUrl,
          userId: user.id,
          employeeName: user.fullName,
          event: 'logout',
        ),
      );
    }
  }
}
