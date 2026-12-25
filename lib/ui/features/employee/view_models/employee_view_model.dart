import 'package:flutter/foundation.dart';
import '../../../../core/utils/date_time_utils.dart';
import '../../../../core/utils/uuid_helper.dart';
import '../../../../data/models/announcement.dart';
import '../../../../data/models/attendance_record.dart';
import '../../../../data/models/branch_policy.dart';
import '../../../../data/models/leave_request.dart';
import '../../../../data/models/permission_request.dart';
import '../../../../data/models/user_account.dart';
import '../../../../data/repositories/attendance_repository.dart';
import '../../../../data/services/camera_service.dart';
import '../../../../data/services/location_service.dart';

class EmployeeViewModel extends ChangeNotifier {
  EmployeeViewModel({
    required AttendanceRepository repository,
    required LocationService locationService,
    required CameraService cameraService,
    required UserAccount currentUser,
  })  : _repo = repository,
        _location = locationService,
        _camera = cameraService,
        _user = currentUser;

  final AttendanceRepository _repo;
  final LocationService _location;
  final CameraService _camera;

  UserAccount _user;
  UserAccount get user => _user;

  bool _isBusy = false;
  bool get isBusy => _isBusy;

  String? _statusMessage;
  String? get statusMessage => _statusMessage;

  bool _statusIsError = false;
  bool get statusIsError => _statusIsError;

  CameraService get cameraService => _camera;

  String? _lastCapturedPhoto;
  String? get lastCapturedPhoto => _lastCapturedPhoto;

  bool _isCapturedFromLiveCamera = false;
  bool get isCapturedFromLiveCamera => _isCapturedFromLiveCamera;

  String _gpsNote = 'Lokasi default: Bank Mandiri Taspen KCP Cibinong';
  String get gpsNote => _gpsNote;

  bool get isDbConnected => _repo.isConnected;
  String get dbName => _repo.dbName;
  String get apiUrl => _repo.apiUrl;
  BranchPolicy get branchPolicy => _repo.bundle.branchPolicy;

  List<AttendanceRecord> get myAttendance {
    final rows = _repo.bundle.attendance
        .where((r) =>
            r.userId == _user.id ||
            r.name.trim().toLowerCase() == _user.fullName.trim().toLowerCase())
        .toList();
    rows.sort((a, b) => b.date.compareTo(a.date));
    return rows;
  }

  AttendanceRecord? get todayRecord {
    final today = DateTimeUtils.toIsoDate(DateTimeUtils.nowWib());
    for (final r in myAttendance) {
      if (r.date == today) return r;
    }
    return null;
  }

  bool get hasCheckedIn => (todayRecord?.checkIn ?? '').trim().isNotEmpty;
  bool get hasCheckedOut => (todayRecord?.checkOut ?? '').trim().isNotEmpty;
  bool get hasStartedOvertime =>
      (todayRecord?.overtimeCheckIn ?? '').trim().isNotEmpty;
  bool get hasFinishedOvertime =>
      (todayRecord?.overtimeCheckOut ?? '').trim().isNotEmpty;
  bool get isOvertimeActive => hasStartedOvertime && !hasFinishedOvertime;

  /// Bisa Absen Masuk jika belum check-in hari ini.
  bool get canCheckIn => !hasCheckedIn;

  /// Bisa Mulai Lembur langsung setelah Absen Masuk (tidak perlu Absen Pulang dulu),
  /// namun tidak bisa lembur jika sudah langsung Absen Pulang.
  bool get canStartOvertime =>
      hasCheckedIn && !hasCheckedOut && !hasStartedOvertime;

  /// Bisa Selesai Lembur jika sedang dalam sesi lembur dan belum Absen Pulang.
  bool get canFinishOvertime =>
      hasCheckedIn && !hasCheckedOut && isOvertimeActive;

  /// Jika tidak lembur -> bisa langsung Absen Pulang.
  /// Jika mulai lembur -> harus Selesai Lembur dulu baru bisa Absen Pulang.
  bool get canCheckOut =>
      hasCheckedIn && !hasCheckedOut && !isOvertimeActive;

  List<LeaveRequest> get myLeaves {
    final rows = _repo.bundle.leaves
        .where((l) =>
            l.userId == _user.id ||
            l.employeeName.trim().toLowerCase() == _user.fullName.trim().toLowerCase())
        .toList();
    rows.sort((a, b) => b.startDate.compareTo(a.startDate));
    return rows;
  }

  List<PermissionRequest> get myPermissions {
    final rows = _repo.bundle.permissions
        .where((p) =>
            p.userId == _user.id ||
            p.employeeName.trim().toLowerCase() == _user.fullName.trim().toLowerCase())
        .toList();
    rows.sort((a, b) => b.date.compareTo(a.date));
    return rows;
  }

  List<Announcement> get activeAnnouncements =>
      _repo.bundle.announcements.where((a) => a.isActive).toList();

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

  void prefetchLocation() {
    _location.prefetchLocation(geofenceRadiusMeters: branchPolicy.geofenceRadius);
  }

  Future<AttendanceRecord> loadRecordPhotos(AttendanceRecord record) {
    return _repo.loadAttendancePhotosIfNeeded(record);
  }

  void setCapturedPhoto(String dataUrl, {bool fromLiveCamera = true}) {
    if (dataUrl.trim().isEmpty || !fromLiveCamera) return;
    _lastCapturedPhoto = dataUrl;
    _isCapturedFromLiveCamera = true;
    _statusMessage = 'Foto kamera live berhasil diambil dan siap untuk presensi.';
    _statusIsError = false;
    notifyListeners();
  }

  void reportCameraCancelled(String actionLabel) {
    _statusMessage =
        '$actionLabel dibatalkan. Presensi wajib mengambil foto kamera secara live (tanpa album/galeri).';
    _statusIsError = true;
    notifyListeners();
  }

  void clearSelfie() {
    _lastCapturedPhoto = null;
    _isCapturedFromLiveCamera = false;
    notifyListeners();
  }

  Future<void> recordAttendance({
    required String actionType,
    required String note,
  }) async {
    _isBusy = true;
    _statusMessage = null;
    _statusIsError = false;
    notifyListeners();

    try {
      final photo = _lastCapturedPhoto?.trim() ?? '';
      if (photo.isEmpty || !_isCapturedFromLiveCamera) {
        throw Exception(
          'Mode Kamera Live Wajib: Ambil foto wajah langsung melalui kamera live (tidak diperbolehkan dari album/galeri).',
        );
      }

      final locRes = await _location.captureCurrentLocation(
        geofenceRadiusMeters: branchPolicy.geofenceRadius,
      );
      _gpsNote = locRes.statusNote;

      final nowWib = DateTimeUtils.nowWib();
      final today = DateTimeUtils.toIsoDate(nowWib);
      final dotTime = DateTimeUtils.formatDotTime(nowWib);
      final existing = todayRecord;

      late AttendanceRecord nextRecord;
      late String successText;

      if (actionType == 'check-in') {
        if (existing != null && (existing.checkIn ?? '').isNotEmpty) {
          throw Exception('Anda sudah melakukan Check-In hari ini pukul ${existing.checkIn} WIB.');
        }
        nextRecord = AttendanceRecord(
          id: existing?.id ?? UuidHelper.v4(),
          userId: _user.id,
          name: _user.fullName,
          date: today,
          checkIn: dotTime,
          checkOut: existing?.checkOut,
          overtimeCheckIn: existing?.overtimeCheckIn,
          overtimeCheckOut: existing?.overtimeCheckOut,
          note: note.trim(),
          checkInPhoto: photo,
          checkInLocation: locRes.location,
        );
        successText = 'Absen Masuk (Mode Kamera) berhasil dicatat pukul $dotTime WIB ke MySQL.';
      } else if (actionType == 'check-out') {
        if (existing == null || (existing.checkIn ?? '').trim().isEmpty) {
          throw Exception('Anda belum melakukan Absen Masuk hari ini.');
        }
        if ((existing.checkOut ?? '').trim().isNotEmpty) {
          throw Exception('Anda sudah melakukan Absen Pulang hari ini pukul ${existing.checkOut} WIB.');
        }
        final otIn = (existing.overtimeCheckIn ?? '').trim();
        final otOut = (existing.overtimeCheckOut ?? '').trim();
        if (otIn.isNotEmpty && otOut.isEmpty) {
          throw Exception(
            'Anda sedang dalam sesi lembur (mulai $otIn WIB). Tekan Selesai Lembur terlebih dahulu sebelum Absen Pulang.',
          );
        }
        nextRecord = existing.copyWith(
          checkOut: dotTime,
          checkOutPhoto: photo,
          checkOutLocation: locRes.location,
          note: note.trim().isNotEmpty ? note.trim() : existing.note,
        );
        successText = 'Absen Pulang (Mode Kamera) berhasil dicatat pukul $dotTime WIB ke MySQL.';
      } else if (actionType == 'overtime-in') {
        if (existing == null || (existing.checkIn ?? '').trim().isEmpty) {
          throw Exception('Anda harus Absen Masuk terlebih dahulu sebelum Mulai Lembur.');
        }
        if ((existing.checkOut ?? '').trim().isNotEmpty) {
          throw Exception(
            'Tidak dapat menekan lembur karena Anda sudah melakukan Absen Pulang pukul ${existing.checkOut} WIB.',
          );
        }
        if ((existing.overtimeCheckIn ?? '').trim().isNotEmpty) {
          throw Exception('Lembur masuk sudah tercatat pukul ${existing.overtimeCheckIn} WIB.');
        }
        nextRecord = existing.copyWith(
          overtimeCheckIn: dotTime,
          overtimeCheckInPhoto: photo,
          overtimeCheckInLocation: locRes.location,
          note: note.trim().isNotEmpty ? note.trim() : existing.note,
        );
        successText = 'Mulai Lembur (Mode Kamera) dicatat pukul $dotTime WIB. Selesaikan lembur terlebih dahulu sebelum Absen Pulang.';
      } else if (actionType == 'overtime-out') {
        if (existing == null || (existing.overtimeCheckIn ?? '').trim().isEmpty) {
          throw Exception('Belum ada catatan Mulai Lembur hari ini.');
        }
        if ((existing.checkOut ?? '').trim().isNotEmpty) {
          throw Exception('Anda sudah melakukan Absen Pulang hari ini pukul ${existing.checkOut} WIB.');
        }
        if ((existing.overtimeCheckOut ?? '').trim().isNotEmpty) {
          throw Exception('Selesai Lembur sudah tercatat pukul ${existing.overtimeCheckOut} WIB.');
        }
        nextRecord = existing.copyWith(
          overtimeCheckOut: dotTime,
          overtimeCheckOutPhoto: photo,
          overtimeCheckOutLocation: locRes.location,
          note: note.trim().isNotEmpty ? note.trim() : existing.note,
        );
        successText = 'Selesai Lembur (Mode Kamera) dicatat pukul $dotTime WIB. Sekarang Anda dapat melakukan Absen Pulang.';
      } else {
        throw Exception('Aksi presensi tidak dikenali.');
      }

      await _repo.saveAttendance(nextRecord);
      _lastCapturedPhoto = null;
      _isCapturedFromLiveCamera = false;
      _statusMessage = successText;
      _statusIsError = false;
    } catch (e) {
      _statusMessage = e.toString().replaceFirst('Exception: ', '');
      _statusIsError = true;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<bool> submitLeave({
    required String leaveType,
    required DateTime startDate,
    required DateTime endDate,
    required String reason,
    required String emergencyContact,
  }) async {
    _isBusy = true;
    _statusMessage = null;
    notifyListeners();
    try {
      if (endDate.isBefore(startDate)) {
        throw Exception('Tanggal selesai tidak boleh sebelum tanggal mulai.');
      }
      final days = endDate.difference(startDate).inDays + 1;
      final startIso = DateTimeUtils.toIsoDate(startDate);
      final endIso = DateTimeUtils.toIsoDate(endDate);

      final req = LeaveRequest(
        id: UuidHelper.v4(),
        userId: _user.id,
        employeeName: _user.fullName,
        leaveType: leaveType,
        date: startIso,
        startDate: startIso,
        endDate: endIso,
        days: days.toDouble(),
        reason: reason.trim(),
        emergencyContact: emergencyContact.trim(),
        supervisorName: 'Kepala Cabang Cibinong',
      );
      await _repo.submitLeave(req);
      _statusMessage = 'Pengajuan $leaveType ($days hari) berhasil dikirim ke Kepala Cabang.';
      _statusIsError = false;
      return true;
    } catch (e) {
      _statusMessage = e.toString().replaceFirst('Exception: ', '');
      _statusIsError = true;
      return false;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<bool> submitPermission({
    required String permissionType,
    required DateTime date,
    required String duration,
    required String timeRange,
    required String reason,
  }) async {
    _isBusy = true;
    _statusMessage = null;
    notifyListeners();
    try {
      final req = PermissionRequest(
        id: UuidHelper.v4(),
        userId: _user.id,
        employeeName: _user.fullName,
        permissionType: permissionType,
        date: DateTimeUtils.toIsoDate(date),
        duration: duration.trim(),
        timeRange: timeRange.trim(),
        reason: reason.trim(),
      );
      await _repo.submitPermission(req);
      _statusMessage = 'Pengajuan $permissionType berhasil dikirim dan tersimpan di MySQL.';
      _statusIsError = false;
      return true;
    } catch (e) {
      _statusMessage = e.toString().replaceFirst('Exception: ', '');
      _statusIsError = true;
      return false;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<bool> updateProfile({
    required String fullName,
    required String nip,
    required String phone,
    required String domicile,
    required String specialization,
  }) async {
    _isBusy = true;
    _statusMessage = null;
    notifyListeners();
    try {
      await _repo.updateUser({
        'user_id': _user.id,
        'full_name': fullName.trim(),
        'nip': nip.trim(),
        'phone': phone.trim(),
        'domicile': domicile.trim(),
        'specialization': specialization.trim(),
      });
      _user = _repo.findUserById(_user.id) ?? _user;
      _statusMessage = 'Profil berhasil diperbarui di database MySQL.';
      _statusIsError = false;
      return true;
    } catch (e) {
      _statusMessage = e.toString().replaceFirst('Exception: ', '');
      _statusIsError = true;
      return false;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }

  Future<bool> changePassword(String newPassword) async {
    _isBusy = true;
    _statusMessage = null;
    notifyListeners();
    try {
      await _repo.updatePassword(
        userId: _user.id,
        email: _user.email,
        newPassword: newPassword,
      );
      _user = _repo.findUserById(_user.id) ?? _user;
      _statusMessage = 'Kata sandi baru berhasil disimpan ke MySQL.';
      _statusIsError = false;
      return true;
    } catch (e) {
      _statusMessage = e.toString().replaceFirst('Exception: ', '');
      _statusIsError = true;
      return false;
    } finally {
      _isBusy = false;
      notifyListeners();
    }
  }
}
