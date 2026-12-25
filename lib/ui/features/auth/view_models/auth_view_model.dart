import 'dart:async';
import 'package:flutter/foundation.dart';
import '../../../../core/security/password_hasher.dart';
import '../../../../core/utils/uuid_helper.dart';
import '../../../../data/models/user_account.dart';
import '../../../../data/repositories/attendance_repository.dart';

class AuthViewModel extends ChangeNotifier {
  AuthViewModel({required AttendanceRepository repository}) : _repo = repository;

  final AttendanceRepository _repo;

  UserAccount? _currentUser;
  UserAccount? get currentUser => _currentUser;

  bool _isInitializing = true;
  bool get isInitializing => _isInitializing;

  bool _isBusy = false;
  bool get isBusy => _isBusy;

  String? _errorMessage;
  String? get errorMessage => _errorMessage;

  String? _lastIdentifier;
  String? get lastIdentifier => _lastIdentifier;

  bool get isDbConnected => _repo.isConnected;
  String get dbName => _repo.dbName;
  String get apiUrl => _repo.apiUrl;
  String get connectionMessage => _repo.connectionMessage;
  int get totalAccounts => _repo.bundle.accounts.length;
  int get totalAttendance => _repo.bundle.attendance.length;

  Future<void> initialize() async {
    _isInitializing = true;
    notifyListeners();
    try {
      await _repo.init();
      _lastIdentifier = await _repo.getLastIdentifier();
      final savedId = await _repo.getSavedUserId();
      if (savedId != null) {
        _currentUser = _repo.findUserById(savedId);
      }
    } finally {
      _isInitializing = false;
      notifyListeners();
    }
  }

  Future<void> refreshConnection() async {
    _isBusy = true;
    _errorMessage = null;
    notifyListeners();
    try {
      await _repo.refreshStatusAndData();
      if (_currentUser != null) {
        _currentUser = _repo.findUserById(_currentUser!.id) ?? _currentUser;
      }
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<void> updateServerUrl(String url) async {
    _isBusy = true;
    _errorMessage = null;
    notifyListeners();
    try {
      await _repo.setApiUrl(url);
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<bool> login(String identifier, String password) async {
    _isBusy = true;
    _errorMessage = null;
    notifyListeners();
    try {
      final account = await _repo.authenticate(identifier, password);
      _currentUser = account;
      _lastIdentifier = identifier.trim();
      return true;
    } catch (e) {
      _errorMessage = e.toString().replaceFirst('Exception: ', '');
      return false;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<bool> register({
    required String fullName,
    required String nip,
    required String username,
    required String email,
    required String phone,
    required String specialization,
    required String domicile,
    required String password,
  }) async {
    _isBusy = true;
    _errorMessage = null;
    notifyListeners();
    try {
      await _repo.refreshStatusAndData();
      if (_repo.findUserByIdentifier(email) != null ||
          _repo.findUserByIdentifier(username) != null ||
          (nip.trim().isNotEmpty && _repo.findUserByIdentifier(nip) != null)) {
        throw Exception('Email, Username, atau NIP sudah terdaftar di database.');
      }

      final pair = await PasswordHasher.hashNewPassword(password);
      final acc = UserAccount(
        id: UuidHelper.v4(),
        username: username.trim(),
        fullName: fullName.trim(),
        nip: nip.trim().isEmpty ? null : nip.trim(),
        email: email.trim().toLowerCase(),
        phone: phone.trim(),
        domicile: domicile.trim(),
        specialization: specialization.trim().isEmpty ? 'Pegawai Cabang' : specialization.trim(),
        institution: 'Mandiri Taspen Cibinong',
        role: 'karyawan',
        isPhoneVerified: true,
        isEmailVerified: true,
        passwordSalt: pair.saltBase64,
        passwordHash: pair.hashBase64,
      );

      await _repo.registerAccount(acc);
      final saved = _repo.findUserByIdentifier(acc.email) ?? acc;
      await _repo.saveUserId(saved.id);
      await _repo.saveLastIdentifier(saved.email);
      _currentUser = saved;
      return true;
    } catch (e) {
      _errorMessage = e.toString().replaceFirst('Exception: ', '');
      return false;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  void syncCurrentUser(UserAccount? updated) {
    if (updated == null) return;
    _currentUser = updated;
    notifyListeners();
  }

  Future<void> logout() async {
    final user = _currentUser;
    _currentUser = null;
    notifyListeners();
    unawaited(_repo.logout(user));
  }
}
