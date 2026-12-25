import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:sinergo_absensi/core/security/password_hasher.dart';
import 'package:sinergo_absensi/core/theme/app_theme.dart';
import 'package:sinergo_absensi/core/utils/date_time_utils.dart';
import 'package:sinergo_absensi/core/utils/uuid_helper.dart';
import 'package:sinergo_absensi/data/models/attendance_record.dart';
import 'package:sinergo_absensi/data/models/branch_policy.dart';
import 'package:sinergo_absensi/data/models/sync_bundle.dart';
import 'package:sinergo_absensi/data/models/user_account.dart';
import 'package:sinergo_absensi/data/repositories/attendance_repository.dart';
import 'package:sinergo_absensi/data/services/api_service.dart';
import 'package:sinergo_absensi/data/services/camera_service.dart';
import 'package:sinergo_absensi/data/services/local_storage_service.dart';
import 'package:sinergo_absensi/data/services/location_service.dart';
import 'package:sinergo_absensi/ui/core/widgets/animated_widgets.dart';
import 'package:sinergo_absensi/ui/core/widgets/sinergo_widgets.dart';
import 'package:sinergo_absensi/ui/features/admin/view_models/admin_view_model.dart';
import 'package:sinergo_absensi/ui/features/admin/views/admin_shell.dart';
import 'package:sinergo_absensi/ui/features/auth/view_models/auth_view_model.dart';
import 'package:sinergo_absensi/ui/features/auth/views/login_screen.dart';
import 'package:sinergo_absensi/ui/features/employee/view_models/employee_view_model.dart';
import 'package:sinergo_absensi/ui/features/employee/views/employee_shell.dart';

class _StubRepo extends AttendanceRepository {
  _StubRepo({List<AttendanceRecord> initialAttendance = const []})
      : _stubBundle = SyncBundle(
          accounts: const [],
          attendance: initialAttendance,
          leaves: const [],
          permissions: const [],
          announcements: const [],
          branchPolicy: const BranchPolicy(),
        ),
        super(
          apiService: ApiService(),
          storageService: LocalStorageService(),
        );

  SyncBundle _stubBundle;

  void setAttendance(List<AttendanceRecord> rows) {
    _stubBundle = SyncBundle(
      accounts: _stubBundle.accounts,
      attendance: rows,
      leaves: _stubBundle.leaves,
      permissions: _stubBundle.permissions,
      announcements: _stubBundle.announcements,
      branchPolicy: _stubBundle.branchPolicy,
    );
  }

  @override
  SyncBundle get bundle => _stubBundle;
}

void main() {
  const empUser = UserAccount(
    id: '59c118f7-8319-438f-8938-00beeee87313',
    username: 'calvin_emerson2005',
    fullName: 'Calvin Emerson Leonardi',
    nip: '198503152010121002',
    email: 'calvin.emerson2005@gmail.com',
    phone: '081113802896',
    role: 'karyawan',
    specialization: 'Magang',
  );

  test('PasswordHasher matches WebCrypto/Node PBKDF2-SHA256 210k iterations vector', () async {
    const saltB64 = 'MDEyMzQ1Njc4OWFiY2RlZg==';
    const hashB64 = 'XmQzWQqO6j3HHdDYc7PEe5VamxTZF3BMa77NtEbMRYY=';

    final valid = await PasswordHasher.verifyPassword(
      password: 'mantap123',
      saltBase64: saltB64,
      expectedHashBase64: hashB64,
    );
    expect(valid, isTrue);

    final invalid = await PasswordHasher.verifyPassword(
      password: 'salah',
      saltBase64: saltB64,
      expectedHashBase64: hashB64,
    );
    expect(invalid, isFalse);

    final pair = await PasswordHasher.hashNewPassword('rahasia123');
    final verifiedNew = await PasswordHasher.verifyPassword(
      password: 'rahasia123',
      saltBase64: pair.saltBase64,
      expectedHashBase64: pair.hashBase64,
    );
    expect(verifiedNew, isTrue);
  });

  test('DateTimeUtils evaluates check-in/out rules accurately for dot & colon formats', () {
    final onTime = DateTimeUtils.evaluateAttendance(
      checkIn: '07.45',
      checkOut: '17.05',
      policyCheckIn: '07:30',
      lateToleranceMinutes: 15,
      policyCheckOut: '17:00',
    );
    expect(onTime.checkInStatus, 'Tepat Waktu');
    expect(onTime.lateMinutes, 0);
    expect(onTime.checkOutStatus, 'Normal');
    expect(onTime.workDurationMinutes, 560);

    final lateAndEarly = DateTimeUtils.evaluateAttendance(
      checkIn: '07.55',
      checkOut: '16.30',
      policyCheckIn: '07:30',
      lateToleranceMinutes: 15,
      policyCheckOut: '17:00',
    );
    expect(lateAndEarly.checkInStatus, 'Terlambat');
    expect(lateAndEarly.lateMinutes, 25);
    expect(lateAndEarly.checkOutStatus, 'Pulang Cepat');
    expect(lateAndEarly.earlyLeaveMinutes, 30);
    expect(lateAndEarly.workDurationMinutes, 515);
  });

  test('SyncBundle parses SinerGo api.php fetch_all JSON shape', () {
    final bundle = SyncBundle.fromJson({
      'success': true,
      'accounts': [
        {
          'id': '842b1e4f-a798-4c3f-b728-b85cbb844025',
          'username': 'mahmudi',
          'full_name': 'Mahmudi',
          'nip': '198005122005011003',
          'email': 'juaranyacibinong@gmail.com',
          'phone': '082195842323',
          'role': 'kepala_cabang',
          'specialization': 'Kantor Cabang Pembantu',
          'password_salt': 'abc',
          'password_hash': 'def',
        },
      ],
      'attendance': [
        {
          'id': 'att-1',
          'userId': '842b1e4f-a798-4c3f-b728-b85cbb844025',
          'name': 'Mahmudi',
          'date': '2026-12-18',
          'checkIn': '07.15',
          'checkOut': '17.02',
          'note': '',
        },
      ],
      'leaves': [],
      'permissions': [],
      'announcements': [],
      'branchPolicy': {
        'checkinTime': '07:30',
        'lateTolerance': 15,
        'checkoutTime': '17:00',
        'geofenceRadius': 1000,
      },
    });

    expect(bundle.accounts.length, 1);
    expect(bundle.accounts.first.isAdminOrSupervisor, isTrue);
    expect(bundle.attendance.first.checkIn, '07.15');
    expect(bundle.branchPolicy.geofenceRadius, 1000);
    expect(UuidHelper.v4().length, 36);
  });

  test('Overtime & check-out state machine enforces user workflow rules', () async {
    final today = DateTimeUtils.toIsoDate(DateTimeUtils.nowWib());
    final repo = _StubRepo();
    final vm = EmployeeViewModel(
      repository: repo,
      locationService: LocationService(),
      cameraService: CameraService(),
      currentUser: empUser,
    );

    // 1. Belum Absen Masuk
    expect(vm.canCheckIn, isTrue);
    expect(vm.canStartOvertime, isFalse);
    expect(vm.canFinishOvertime, isFalse);
    expect(vm.canCheckOut, isFalse);

    // 2. Sudah Absen Masuk -> boleh Mulai Lembur ATAU langsung Absen Pulang (tanpa pulang dulu)
    repo.setAttendance([
      AttendanceRecord(
        id: 'att-today',
        userId: empUser.id,
        name: empUser.fullName,
        date: today,
        checkIn: '07.30',
      ),
    ]);
    expect(vm.canCheckIn, isFalse);
    expect(vm.canStartOvertime, isTrue);
    expect(vm.canFinishOvertime, isFalse);
    expect(vm.canCheckOut, isTrue);

    // 3. Sudah Mulai Lembur -> tidak bisa Absen Pulang sebelum Selesai Lembur
    repo.setAttendance([
      AttendanceRecord(
        id: 'att-today',
        userId: empUser.id,
        name: empUser.fullName,
        date: today,
        checkIn: '07.30',
        overtimeCheckIn: '17.05',
      ),
    ]);
    expect(vm.isOvertimeActive, isTrue);
    expect(vm.canStartOvertime, isFalse);
    expect(vm.canFinishOvertime, isTrue);
    expect(vm.canCheckOut, isFalse);

    vm.setCapturedPhoto('data:image/jpeg;base64,dGVzdA==');
    await vm.recordAttendance(actionType: 'check-out', note: '');
    expect(vm.statusIsError, isTrue);
    expect(vm.statusMessage, contains('Selesai Lembur terlebih dahulu'));

    // 4. Sudah Selesai Lembur -> sekarang baru bisa Absen Pulang
    repo.setAttendance([
      AttendanceRecord(
        id: 'att-today',
        userId: empUser.id,
        name: empUser.fullName,
        date: today,
        checkIn: '07.30',
        overtimeCheckIn: '17.05',
        overtimeCheckOut: '19.00',
      ),
    ]);
    expect(vm.isOvertimeActive, isFalse);
    expect(vm.canFinishOvertime, isFalse);
    expect(vm.canCheckOut, isTrue);

    // 5. Tidak lembur & langsung Absen Pulang -> tidak bisa menekan lembur lagi
    repo.setAttendance([
      AttendanceRecord(
        id: 'att-today',
        userId: empUser.id,
        name: empUser.fullName,
        date: today,
        checkIn: '07.30',
        checkOut: '17.02',
      ),
    ]);
    expect(vm.canStartOvertime, isFalse);
    expect(vm.canFinishOvertime, isFalse);
    expect(vm.canCheckOut, isFalse);

    vm.setCapturedPhoto('data:image/jpeg;base64,dGVzdA==');
    await vm.recordAttendance(actionType: 'overtime-in', note: '');
    expect(vm.statusIsError, isTrue);
    expect(vm.statusMessage, contains('sudah melakukan Absen Pulang'));
  });

  testWidgets('SpinningSinerGoLoader spins cleanly across animation frames', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: const Scaffold(
          backgroundColor: Color(0xFF092F59),
          body: Center(
            child: SpinningSinerGoLoader(
              title: 'Memuat...',
              subtitle: 'Sinkronisasi',
            ),
          ),
        ),
      ),
    );
    expect(find.text('Memuat...'), findsOneWidget);
    await tester.pump(const Duration(milliseconds: 400));
    await tester.pump(const Duration(milliseconds: 400));
    expect(find.byType(Transform), findsWidgets);
  });

  testWidgets('LoginScreen renders SinerGo branding and toggles registration mode without overflow', (tester) async {
    final repo = AttendanceRepository(
      apiService: ApiService(),
      storageService: LocalStorageService(),
    );
    final authVm = AuthViewModel(repository: repo);

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: LoginScreen(viewModel: authVm),
      ),
    );

    expect(find.text('Masuk ke SinerGo'), findsOneWidget);
    expect(find.text('Masuk Sekarang'), findsOneWidget);
    expect(find.byType(SinerGoAppEmblem), findsWidgets);

    final registerBtn = find.text('Pegawai baru? Daftar akun');
    await tester.ensureVisible(registerBtn);
    await tester.pump();
    await tester.tap(registerBtn);
    await tester.pump();

    expect(find.text('Daftar Akun Pegawai Baru'), findsOneWidget);
    expect(find.text('Daftar & Masuk'), findsOneWidget);
  });

  testWidgets('EmployeeShell and AdminShell render cleanly on mobile width', (tester) async {
    tester.view.physicalSize = const Size(420, 840);
    tester.view.devicePixelRatio = 1.0;
    addTearDown(tester.view.reset);

    final repo = AttendanceRepository(
      apiService: ApiService(),
      storageService: LocalStorageService(),
    );
    final authVm = AuthViewModel(repository: repo);
    final empVm = EmployeeViewModel(
      repository: repo,
      locationService: LocationService(),
      cameraService: CameraService(),
      currentUser: empUser,
    );

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: EmployeeShell(viewModel: empVm, authViewModel: authVm),
      ),
    );
    await tester.pump(const Duration(milliseconds: 400));
    expect(find.text('Halo, Calvin Emerson Leonardi'), findsOneWidget);
    expect(find.byType(SinerGoAppEmblem), findsOneWidget);
    // Kamera tidak muncul terus-menerus di halaman utama, hanya muncul saat menekan tombol absen
    expect(find.text('Mode Kamera Live Wajib (Tanpa Album)'), findsNothing);
    expect(find.text('Kamera Live'), findsNothing);
    expect(find.text('Absen Masuk'), findsOneWidget);
    // Sebelum Absen Masuk, tombol Absen Pulang & Lembur belum muncul
    expect(find.text('Absen Pulang'), findsNothing);
    expect(find.text('Mulai Lembur'), findsNothing);
    expect(find.text('Selesai Lembur'), findsNothing);

    // Wajib mode kamera live: recordAttendance menolak jika foto kamera belum diambil atau bukan dari kamera live
    empVm.setCapturedPhoto('data:image/jpeg;base64,fake', fromLiveCamera: false);
    expect(empVm.lastCapturedPhoto, isNull);

    await empVm.recordAttendance(actionType: 'check-in', note: 'test');
    expect(empVm.statusIsError, isTrue);
    expect(empVm.statusMessage, contains('Mode Kamera Live Wajib'));

    await empVm.recordAttendance(actionType: 'check-out', note: 'test');
    expect(empVm.statusIsError, isTrue);
    expect(empVm.statusMessage, contains('Mode Kamera Live Wajib'));

    // Rebuild tree agar banner error ter-render sebelum scroll, lalu scroll dan tekan Absen Masuk
    await tester.pump();
    final checkInBtn = find.text('Absen Masuk');
    await tester.drag(find.byType(ListView).first, const Offset(0, -180));
    await tester.pump();
    await tester.ensureVisible(checkInBtn);
    await tester.pump();
    await tester.tap(checkInBtn);
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));
    expect(find.text('Mode Kamera Live Absensi'), findsOneWidget);
    expect(find.text('Wajib foto live untuk Absen Masuk (tanpa galeri)'), findsOneWidget);
    expect(find.text('Ambil via Kamera Perangkat'), findsNothing);

    await tester.tap(find.text('Batal'));
    await tester.pump();
    await tester.pump(const Duration(milliseconds: 350));
    expect(empVm.statusIsError, isTrue);
    expect(empVm.statusMessage, contains('tanpa album/galeri'));

    // Setelah Absen Masuk, barulah tombol Mulai Lembur dan Absen Pulang muncul
    final today = DateTimeUtils.toIsoDate(DateTimeUtils.nowWib());
    final checkedInRepo = _StubRepo(
      initialAttendance: [
        AttendanceRecord(
          id: 'att-checked-in',
          userId: empUser.id,
          name: empUser.fullName,
          date: today,
          checkIn: '07.30',
        ),
      ],
    );
    final checkedInVm = EmployeeViewModel(
      repository: checkedInRepo,
      locationService: LocationService(),
      cameraService: CameraService(),
      currentUser: empUser,
    );
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: EmployeeShell(viewModel: checkedInVm, authViewModel: authVm),
      ),
    );
    await tester.pump(const Duration(milliseconds: 400));
    expect(find.text('Sudah Masuk (07.30)'), findsOneWidget);
    expect(find.text('Mulai Lembur'), findsOneWidget);
    expect(find.text('Absen Pulang'), findsOneWidget);

    // Uji kontras tombol saat Sudah Masuk & Sudah Pulang (tidak gelap)
    final doneRepo = _StubRepo(
      initialAttendance: [
        AttendanceRecord(
          id: 'att-done',
          userId: empUser.id,
          name: empUser.fullName,
          date: today,
          checkIn: '22.04',
          checkOut: '22.34',
        ),
      ],
    );
    final doneVm = EmployeeViewModel(
      repository: doneRepo,
      locationService: LocationService(),
      cameraService: CameraService(),
      currentUser: empUser,
    );
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: EmployeeShell(viewModel: doneVm, authViewModel: authVm),
      ),
    );
    await tester.pump(const Duration(milliseconds: 400));
    expect(find.text('Sudah Masuk (22.04)'), findsOneWidget);
    expect(find.text('Lembur Terkunci (Sudah Pulang)'), findsOneWidget);
    expect(find.text('Sudah Pulang (22.34)'), findsOneWidget);

    // Uji loading page berputar muncul setiap berpindah halaman/tab
    await tester.tap(find.text('Riwayat'));
    await tester.pump(const Duration(milliseconds: 50));
    expect(find.text('Membuka Riwayat...'), findsOneWidget);
    await tester.pump(const Duration(milliseconds: 260));
    expect(find.text('Riwayat Kehadiran (1 catatan)'), findsOneWidget);

    const adminUser = UserAccount(
      id: '842b1e4f-a798-4c3f-b728-b85cbb844025',
      username: 'mahmudi',
      fullName: 'Mahmudi',
      nip: '198005122005011003',
      email: 'juaranyacibinong@gmail.com',
      phone: '082195842323',
      role: 'kepala_cabang',
      specialization: 'Kantor Cabang Pembantu',
    );
    final adminVm = AdminViewModel(repository: repo, currentUser: adminUser);

    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: AdminShell(viewModel: adminVm, authViewModel: authVm),
      ),
    );
    expect(find.text('Portal Kepala Cabang & Admin'), findsOneWidget);
    expect(find.text('Total Pegawai'), findsOneWidget);
  });

  test('Fast clock-in/out (saveAttendance) and instant logout avoid slow blocking calls', () async {
    SharedPreferences.setMockInitialValues({'sinergo_active_user_id_v1': empUser.id});
    final calledActions = <String>[];
    final today = DateTimeUtils.toIsoDate(DateTimeUtils.nowWib());

    final mockClient = MockClient((request) async {
      final action = request.url.queryParameters['action'] ?? '';
      calledActions.add(action);

      if (action == 'fetch_all') {
        expect(request.url.queryParameters['lite'], '1');
        expect(request.url.queryParameters['photos'], '0');
        return http.Response(
          jsonEncode({
            'success': true,
            'database': 'db_absensi_tugas2',
            'accounts': [empUser.toJson()],
            'attendance': [],
            'leaves': [],
            'permissions': [],
            'announcements': [],
            'branchPolicy': {'checkinTime': '07:30', 'checkoutTime': '17:00'},
          }),
          200,
        );
      }

      if (action == 'save_attendance') {
        final body = jsonDecode(request.body) as Map<String, dynamic>;
        return http.Response(
          jsonEncode({
            'success': true,
            'message': 'OK',
            'record': body['record'],
          }),
          200,
        );
      }

      if (action == 'user_presence') {
        await Future<void>.delayed(const Duration(seconds: 2));
        return http.Response(jsonEncode({'success': true}), 200);
      }

      return http.Response(jsonEncode({'success': true}), 200);
    });

    final repo = AttendanceRepository(
      apiService: ApiService(client: mockClient),
      storageService: LocalStorageService(),
    );

    await repo.init();
    expect(calledActions, ['fetch_all']);

    calledActions.clear();
    final record = AttendanceRecord(
      id: 'att-fast-1',
      userId: empUser.id,
      name: empUser.fullName,
      date: today,
      checkIn: '07.30',
      checkInPhoto: 'data:image/jpeg;base64,fastphoto',
    );
    await repo.saveAttendance(record);

    // UI bundle ter-update seketika setelah save_attendance tanpa menunggu status / fetch_all penuh
    expect(repo.bundle.attendance.length, 1);
    expect(repo.bundle.attendance.first.checkIn, '07.30');
    expect(repo.bundle.attendance.first.checkInPhoto, 'data:image/jpeg;base64,fastphoto');
    expect(calledActions.first, 'save_attendance');

    // Uji AuthViewModel.logout() langsung keluar seketika walau user_presence lambat (2 detik)
    final authVm = AuthViewModel(repository: repo);
    await authVm.initialize();
    expect(authVm.currentUser?.id, empUser.id);

    final sw = Stopwatch()..start();
    await authVm.logout();
    sw.stop();
    expect(authVm.currentUser, isNull);
    expect(sw.elapsedMilliseconds < 500, isTrue);
  });
}
