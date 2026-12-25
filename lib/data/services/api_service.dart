import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;
import '../models/attendance_record.dart';
import '../models/branch_policy.dart';
import '../models/leave_request.dart';
import '../models/permission_request.dart';
import '../models/sync_bundle.dart';
import '../models/user_account.dart';

class ApiStatusResult {
  final bool connected;
  final String database;
  final String message;

  const ApiStatusResult({
    required this.connected,
    required this.database,
    required this.message,
  });
}

SyncBundle _parseSyncBundle(String body) {
  final decoded = jsonDecode(body);
  if (decoded is! Map<String, dynamic>) {
    throw const FormatException('Respon server tidak berupa objek JSON.');
  }
  if (decoded['success'] != true) {
    throw Exception(decoded['message']?.toString() ?? 'Gagal mengambil data dari MySQL.');
  }
  return SyncBundle.fromJson(decoded);
}

class ApiService {
  ApiService({http.Client? client}) : _client = client ?? http.Client();

  final http.Client _client;

  Uri _buildUri(String baseUrl, String action, [Map<String, String>? extra]) {
    final uri = Uri.parse(baseUrl);
    final params = <String, String>{
      ...uri.queryParameters,
      'action': action,
      ...?extra,
    };
    return uri.replace(queryParameters: params);
  }

  Future<ApiStatusResult> checkStatus(String baseUrl) async {
    final response = await _client
        .get(_buildUri(baseUrl, 'status'))
        .timeout(const Duration(seconds: 8));
    if (response.statusCode != 200) {
      throw Exception('HTTP ${response.statusCode}');
    }
    final decoded = jsonDecode(response.body) as Map<String, dynamic>;
    return ApiStatusResult(
      connected: decoded['connected'] == true && decoded['success'] == true,
      database: (decoded['database'] ?? '').toString(),
      message: (decoded['message'] ?? '').toString(),
    );
  }

  Future<SyncBundle> fetchAll(
    String baseUrl, {
    bool lite = true,
    bool omitPhotos = true,
    String? userId,
  }) async {
    final query = <String, String>{};
    if (lite) query['lite'] = '1';
    if (lite && omitPhotos) query['photos'] = '0';
    if (userId != null && userId.isNotEmpty) query['user_id'] = userId;

    final response = await _client
        .get(_buildUri(baseUrl, 'fetch_all', query))
        .timeout(const Duration(seconds: 15));
    if (response.statusCode != 200) {
      throw Exception('Gagal mengambil data (HTTP ${response.statusCode}).');
    }
    if (response.body.length < 250000) {
      return _parseSyncBundle(response.body);
    }
    return compute(_parseSyncBundle, response.body);
  }

  Future<Map<String, dynamic>> _postJson(
    String baseUrl,
    String action,
    Map<String, dynamic> body, {
    Duration timeout = const Duration(seconds: 20),
  }) async {
    final response = await _client
        .post(
          _buildUri(baseUrl, action),
          headers: const {'Content-Type': 'application/json; charset=UTF-8'},
          body: jsonEncode(body),
        )
        .timeout(timeout);
    final decoded = jsonDecode(response.body);
    if (decoded is! Map<String, dynamic>) {
      throw Exception('Respon server tidak valid (HTTP ${response.statusCode}).');
    }
    if (response.statusCode >= 400 || decoded['success'] != true) {
      throw Exception(decoded['message']?.toString() ?? 'Permintaan gagal (${response.statusCode}).');
    }
    return decoded;
  }

  Future<AttendanceRecord> saveAttendance(
    String baseUrl,
    AttendanceRecord record,
  ) async {
    final res = await _postJson(
      baseUrl,
      'save_attendance',
      {'record': record.toJson()},
    );
    final rawRecord = res['record'];
    if (rawRecord is Map) {
      return AttendanceRecord.fromJson(Map<String, dynamic>.from(rawRecord));
    }
    return record;
  }

  Future<Map<String, String?>> fetchAttendancePhotos(
    String baseUrl,
    String attendanceId,
  ) async {
    final response = await _client
        .get(_buildUri(baseUrl, 'get_attendance_photos', {'id': attendanceId}))
        .timeout(const Duration(seconds: 10));
    if (response.statusCode != 200) {
      throw Exception('Gagal memuat foto (HTTP ${response.statusCode}).');
    }
    final decoded = jsonDecode(response.body);
    if (decoded is! Map<String, dynamic> || decoded['success'] != true) {
      throw Exception(
        (decoded is Map ? decoded['message'] : null)?.toString() ??
            'Foto presensi tidak ditemukan.',
      );
    }
    return {
      'checkInPhoto': decoded['checkInPhoto']?.toString(),
      'checkOutPhoto': decoded['checkOutPhoto']?.toString(),
      'overtimeCheckInPhoto': decoded['overtimeCheckInPhoto']?.toString(),
      'overtimeCheckOutPhoto': decoded['overtimeCheckOutPhoto']?.toString(),
    };
  }

  Future<void> syncAll(
    String baseUrl, {
    List<UserAccount> accounts = const [],
    List<AttendanceRecord> attendance = const [],
    List<LeaveRequest> leaves = const [],
    List<PermissionRequest> permissions = const [],
    bool isAdmin = false,
    String? activeUserId,
  }) async {
    await _postJson(baseUrl, 'sync_all', {
      'action': 'sync_all',
      'activeUserId': ?activeUserId,
      'is_admin': isAdmin,
      'accounts': accounts.map((a) => a.toJson()).toList(),
      'attendance': attendance.map((a) => a.toJson()).toList(),
      'leaves': leaves.map((l) => l.toJson()).toList(),
      'permissions': permissions.map((p) => p.toJson()).toList(),
    });
  }

  Future<void> approveLeave(
    String baseUrl, {
    required String leaveId,
    required String status,
    required String approvedBy,
    String approvalNote = '',
  }) async {
    await _postJson(baseUrl, 'approve_leave', {
      'leaveId': leaveId,
      'status': status,
      'approvedBy': approvedBy,
      'approvalNote': approvalNote,
    });
  }

  Future<void> approvePermission(
    String baseUrl, {
    required String permId,
    required String status,
    required String approvedBy,
    String approvalNote = '',
  }) async {
    await _postJson(baseUrl, 'approve_permission', {
      'permId': permId,
      'status': status,
      'approvedBy': approvedBy,
      'approvalNote': approvalNote,
    });
  }

  Future<void> updateUser(String baseUrl, Map<String, dynamic> payload) async {
    await _postJson(baseUrl, 'update_user', payload);
  }

  Future<void> updatePassword(
    String baseUrl, {
    required String userId,
    required String email,
    required String passwordSalt,
    required String passwordHash,
  }) async {
    await _postJson(baseUrl, 'update_password', {
      'user_id': userId,
      'email': email,
      'password_salt': passwordSalt,
      'password_hash': passwordHash,
    });
  }

  Future<void> deleteAttendance(String baseUrl, String id) async {
    await _postJson(baseUrl, 'delete_attendance', {'id': id});
  }

  Future<void> deleteLeave(String baseUrl, String id) async {
    await _postJson(baseUrl, 'delete_leave', {'id': id});
  }

  Future<void> deletePermission(String baseUrl, String id) async {
    await _postJson(baseUrl, 'delete_permission', {'id': id});
  }

  Future<void> deleteUser(String baseUrl, String userId) async {
    await _postJson(baseUrl, 'delete_user', {'user_id': userId});
  }

  Future<BranchPolicy> saveBranchPolicy(String baseUrl, BranchPolicy policy) async {
    final res = await _postJson(baseUrl, 'save_branch_policy', policy.toJson());
    final rawPolicy = res['policy'];
    if (rawPolicy is Map) {
      return BranchPolicy.fromJson(Map<String, dynamic>.from(rawPolicy));
    }
    return policy;
  }

  Future<void> saveAnnouncement(
    String baseUrl, {
    String? id,
    required String title,
    String letterNumber = '',
    String category = 'Pengumuman Operasional',
    String? eventDate,
    String content = '',
    String createdBy = 'Administrator Cabang',
  }) async {
    await _postJson(baseUrl, 'save_announcement', {
      if (id != null && id.isNotEmpty) 'id': id,
      'title': title,
      'letter_number': letterNumber,
      'category': category,
      if (eventDate != null && eventDate.isNotEmpty) 'event_date': eventDate,
      'content': content,
      'created_by': createdBy,
      'is_active': 1,
    });
  }

  Future<void> toggleAnnouncement(String baseUrl, String id, bool isActive) async {
    await _postJson(baseUrl, 'toggle_announcement', {
      'id': id,
      'is_active': isActive ? 1 : 0,
    });
  }

  Future<void> deleteAnnouncement(String baseUrl, String id) async {
    await _postJson(baseUrl, 'delete_announcement', {'id': id});
  }

  Future<void> sendPresence(
    String baseUrl, {
    required String userId,
    required String employeeName,
    required String event,
  }) async {
    try {
      await _postJson(
        baseUrl,
        'user_presence',
        {
          'action': 'user_presence',
          'user_id': userId,
          'employee_name': employeeName,
          'event': event,
          'device_info': kIsWeb ? 'Flutter Web' : 'Flutter App',
        },
        timeout: const Duration(seconds: 4),
      );
    } catch (_) {
      // Presence logging bersifat best-effort agar tidak mengganggu alur utama.
    }
  }
}
