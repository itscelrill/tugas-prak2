import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';
import 'package:flutter/material.dart';
import '../../../../core/constants/app_constants.dart';
import '../../../../core/utils/date_time_utils.dart';
import '../../../../data/models/attendance_record.dart';
import '../../../core/widgets/animated_widgets.dart';
import '../../../core/widgets/sinergo_widgets.dart';
import '../../auth/view_models/auth_view_model.dart';
import '../view_models/employee_view_model.dart';
import 'camera_capture_dialog.dart';

class EmployeeShell extends StatefulWidget {
  const EmployeeShell({
    super.key,
    required this.viewModel,
    required this.authViewModel,
  });

  final EmployeeViewModel viewModel;
  final AuthViewModel authViewModel;

  @override
  State<EmployeeShell> createState() => _EmployeeShellState();
}

class _EmployeeShellState extends State<EmployeeShell> {
  int _selectedIndex = 0;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.viewModel,
      builder: (context, _) {
        final vm = widget.viewModel;
        final isWide = MediaQuery.of(context).size.width >= 900;

        final pages = [
          _EmployeeHomeTab(vm: vm),
          _EmployeeHistoryTab(vm: vm),
          _EmployeeRequestsTab(vm: vm),
          _EmployeeAnnouncementsTab(vm: vm),
          _EmployeeProfileTab(vm: vm, authVm: widget.authViewModel),
        ];

        const destinations = [
          NavigationDestination(
            icon: Icon(Icons.fingerprint_rounded),
            label: 'Presensi',
          ),
          NavigationDestination(
            icon: Icon(Icons.history_rounded),
            label: 'Riwayat',
          ),
          NavigationDestination(
            icon: Icon(Icons.event_note_rounded),
            label: 'Cuti & Izin',
          ),
          NavigationDestination(
            icon: Icon(Icons.campaign_outlined),
            label: 'Pengumuman',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline_rounded),
            label: 'Profil',
          ),
        ];

        return Scaffold(
          appBar: AppBar(
            title: Row(
              children: [
                const SinerGoAppEmblem(height: 30, squareSymbolOnly: true),
                const SizedBox(width: 10),
                if (isWide) ...[
                  const BrandLogosRow(height: 22, darkBackground: true),
                  const SizedBox(width: 10),
                ],
                Expanded(
                  child: Text(
                    'Halo, ${vm.user.fullName}',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                  ),
                ),
              ],
            ),
            actions: [
              if (isWide)
                Padding(
                  padding: const EdgeInsets.only(right: 6),
                  child: DbStatusChip(
                    connected: vm.isDbConnected,
                    dbName: vm.dbName,
                    onTap: vm.refreshData,
                  ),
                ),
              IconButton(
                tooltip: 'Segarkan data dari MySQL',
                onPressed: vm.isBusy ? null : vm.refreshData,
                icon: const Icon(Icons.refresh_rounded),
              ),
            ],
          ),
          body: Row(
            children: [
              if (isWide)
                NavigationRail(
                  selectedIndex: _selectedIndex,
                  onDestinationSelected: (idx) => setState(() => _selectedIndex = idx),
                  labelType: NavigationRailLabelType.all,
                  destinations: destinations
                      .map(
                        (d) => NavigationRailDestination(
                          icon: d.icon,
                          label: Text(d.label),
                        ),
                      )
                      .toList(),
                ),
              Expanded(
                child: Column(
                  children: [
                    if (vm.statusMessage != null)
                      Container(
                        width: double.infinity,
                        color: vm.statusIsError ? AppConstants.dangerBg : AppConstants.successBg,
                        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                        child: Text(
                          vm.statusMessage!,
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: vm.statusIsError
                                ? AppConstants.dangerFg
                                : AppConstants.successFg,
                          ),
                        ),
                      ),
                    Expanded(
                      child: Stack(
                        children: [
                          PageSwitchLoadingHost(
                            currentIndex: _selectedIndex,
                            pageTitles: const [
                              'Presensi',
                              'Riwayat',
                              'Cuti & Izin',
                              'Pengumuman',
                              'Profil',
                            ],
                            child: pages[_selectedIndex],
                          ),
                          if (vm.isBusy)
                            Positioned.fill(
                              child: ColoredBox(
                                color: Colors.black.withValues(alpha: 0.42),
                                child: const Center(
                                  child: SpinningSinerGoLoader(
                                    title: 'Memproses Presensi...',
                                    subtitle: 'Menyinkronkan data ke MySQL Laragon',
                                    size: 98,
                                    darkBackground: true,
                                  ),
                                ),
                              ),
                            ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
          bottomNavigationBar: isWide
              ? null
              : NavigationBar(
                  selectedIndex: _selectedIndex,
                  onDestinationSelected: (idx) => setState(() => _selectedIndex = idx),
                  destinations: destinations,
                ),
        );
      },
    );
  }
}

class _EmployeeHomeTab extends StatefulWidget {
  const _EmployeeHomeTab({required this.vm});
  final EmployeeViewModel vm;

  @override
  State<_EmployeeHomeTab> createState() => _EmployeeHomeTabState();
}

class _EmployeeHomeTabState extends State<_EmployeeHomeTab> {
  final _noteCtrl = TextEditingController();
  late Timer _clockTimer;
  DateTime _nowWib = DateTimeUtils.nowWib();

  @override
  void initState() {
    super.initState();
    _clockTimer = Timer.periodic(const Duration(seconds: 1), (_) {
      if (mounted) {
        setState(() => _nowWib = DateTimeUtils.nowWib());
      }
    });
  }

  @override
  void dispose() {
    _clockTimer.cancel();
    _noteCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final vm = widget.vm;
    final policy = vm.branchPolicy;
    final today = vm.todayRecord;
    final todayEval = DateTimeUtils.evaluateAttendance(
      checkIn: today?.checkIn,
      checkOut: today?.checkOut,
      policyCheckIn: policy.checkinTime,
      lateToleranceMinutes: policy.lateTolerance,
      policyCheckOut: policy.checkoutTime,
    );

    final thisMonthPrefix = DateTimeUtils.toIsoDate(_nowWib).substring(0, 7);
    final monthRows = vm.myAttendance.where((r) => r.date.startsWith(thisMonthPrefix)).toList();
    var countOnTime = 0;
    var countLate = 0;
    var countOvertime = 0;
    for (final r in monthRows) {
      final ev = DateTimeUtils.evaluateAttendance(
        checkIn: r.checkIn,
        checkOut: r.checkOut,
        policyCheckIn: policy.checkinTime,
        lateToleranceMinutes: policy.lateTolerance,
        policyCheckOut: policy.checkoutTime,
      );
      if (ev.checkInStatus == 'Tepat Waktu') countOnTime++;
      if (ev.checkInStatus == 'Terlambat') countLate++;
      if ((r.overtimeCheckIn ?? '').isNotEmpty) countOvertime++;
    }

    return RefreshIndicator(
      onRefresh: vm.refreshData,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          // Hero Card Presensi WIB
          AnimatedEntrance(
            child: Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(22),
                gradient: const LinearGradient(
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                  colors: [
                    AppConstants.navyDeep,
                    AppConstants.navyPrimary,
                    AppConstants.navyBlue,
                  ],
                ),
                boxShadow: [
                  BoxShadow(
                    color: AppConstants.navyPrimary.withValues(alpha: 0.25),
                    blurRadius: 18,
                    offset: const Offset(0, 8),
                  ),
                ],
              ),
              padding: const EdgeInsets.all(20),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                SizedBox(
                  width: double.infinity,
                  child: Wrap(
                    alignment: WrapAlignment.spaceBetween,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(999),
                        ),
                        child: const Row(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            AnimatedPulseDot(
                              color: AppConstants.goldBright,
                              size: 7,
                            ),
                            SizedBox(width: 7),
                            Flexible(
                              child: Text(
                                'KCP Cibinong • Waktu Indonesia Barat',
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                                style: TextStyle(
                                  color: AppConstants.goldBright,
                                  fontSize: 11,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                      Text(
                        vm.user.specialization ?? 'Karyawan',
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.85),
                          fontSize: 12,
                          fontWeight: FontWeight.w600,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                Text(
                  DateTimeUtils.formatClockSeconds(_nowWib),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 32,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.5,
                  ),
                ),
                Text(
                  DateTimeUtils.formatDateId(
                    DateTimeUtils.toIsoDate(_nowWib),
                    withDay: true,
                    fullMonth: true,
                  ),
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.85),
                    fontSize: 13,
                  ),
                ),
                const SizedBox(height: 14),
                Container(
                  padding: const EdgeInsets.all(12),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(14),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
                  ),
                  child: SizedBox(
                    width: double.infinity,
                    child: Wrap(
                      alignment: WrapAlignment.spaceBetween,
                      spacing: 16,
                      runSpacing: 8,
                      children: [
                        _PolicyItem(label: 'Jam Masuk', value: '${policy.checkinTime} WIB'),
                        _PolicyItem(label: 'Toleransi', value: '${policy.lateTolerance} mnt'),
                        _PolicyItem(label: 'Jam Pulang', value: '${policy.checkoutTime} WIB'),
                        _PolicyItem(label: 'Radius GPS', value: '${policy.geofenceRadius} m'),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                TextField(
                  controller: _noteCtrl,
                  decoration: InputDecoration(
                    hintText: 'Catatan kegiatan / aktivitas hari ini (opsional)...',
                    filled: true,
                    fillColor: Colors.white,
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                      borderSide: BorderSide.none,
                    ),
                  ),
                ),
                const SizedBox(height: 10),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.2)),
                  ),
                  child: Row(
                    children: [
                      const Icon(
                        Icons.location_on_outlined,
                        color: AppConstants.goldBright,
                        size: 16,
                      ),
                      const SizedBox(width: 8),
                      Expanded(
                        child: Text(
                          vm.gpsNote,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(
                            fontSize: 11.5,
                            color: Colors.white,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 14),
                AnimatedSize(
                  duration: const Duration(milliseconds: 240),
                  curve: Curves.easeOutCubic,
                  alignment: Alignment.topLeft,
                  child: Wrap(
                    spacing: 10,
                    runSpacing: 10,
                    children: [
                      AnimatedPressButton(
                        onPressed: (vm.isBusy || !vm.canCheckIn)
                            ? null
                            : () => _submitAction('check-in'),
                        backgroundColor: AppConstants.goldBright,
                        foregroundColor: AppConstants.navyDeep,
                        disabledBackgroundColor: const Color(0xFFECFDF5),
                        disabledForegroundColor: const Color(0xFF047857),
                        disabledBorderColor: const Color(0xFF6EE7B7),
                        icon: Icon(
                          vm.hasCheckedIn
                              ? Icons.check_circle_rounded
                              : Icons.login_rounded,
                        ),
                        label: Text(
                          vm.hasCheckedIn
                              ? 'Sudah Masuk (${today!.checkIn})'
                              : 'Absen Masuk',
                        ),
                      ),
                      if (vm.hasCheckedIn) ...[
                        AnimatedPressButton(
                          onPressed: (vm.isBusy || !vm.canStartOvertime)
                              ? null
                              : () => _submitAction('overtime-in'),
                          backgroundColor: Colors.white.withValues(alpha: 0.16),
                          foregroundColor: AppConstants.goldBright,
                          borderColor: AppConstants.goldBright,
                          disabledBackgroundColor: vm.hasStartedOvertime
                              ? const Color(0xFFFFFBEB)
                              : Colors.white.withValues(alpha: 0.22),
                          disabledForegroundColor: vm.hasStartedOvertime
                              ? const Color(0xFFB45309)
                              : Colors.white,
                          disabledBorderColor: vm.hasStartedOvertime
                              ? const Color(0xFFFCD34D)
                              : Colors.white54,
                          icon: const Icon(Icons.more_time_rounded),
                          label: Text(
                            vm.hasStartedOvertime
                                ? 'Lembur Masuk (${today!.overtimeCheckIn})'
                                : (vm.hasCheckedOut
                                    ? 'Lembur Terkunci (Sudah Pulang)'
                                    : 'Mulai Lembur'),
                          ),
                        ),
                        if (vm.hasStartedOvertime)
                          AnimatedPressButton(
                            onPressed: (vm.isBusy || !vm.canFinishOvertime)
                                ? null
                                : () => _submitAction('overtime-out'),
                            backgroundColor: const Color(0xFFE0F2FE),
                            foregroundColor: const Color(0xFF0369A1),
                            borderColor: const Color(0xFF7DD3FC),
                            disabledBackgroundColor: const Color(0xFFECFDF5),
                            disabledForegroundColor: const Color(0xFF047857),
                            disabledBorderColor: const Color(0xFF6EE7B7),
                            icon: const Icon(Icons.check_circle_outline_rounded),
                            label: Text(
                              vm.hasFinishedOvertime
                                  ? 'Selesai Lembur (${today!.overtimeCheckOut})'
                                  : 'Selesai Lembur',
                            ),
                          ),
                        AnimatedPressButton(
                          onPressed: (vm.isBusy || !vm.canCheckOut)
                              ? null
                              : () => _submitAction('check-out'),
                          backgroundColor: Colors.white,
                          foregroundColor: AppConstants.navyPrimary,
                          disabledBackgroundColor: vm.isOvertimeActive
                              ? const Color(0xFFFFF8E1)
                              : const Color(0xFFF1F5F9),
                          disabledForegroundColor: vm.isOvertimeActive
                              ? const Color(0xFFB45309)
                              : AppConstants.navyBlue,
                          disabledBorderColor: vm.isOvertimeActive
                              ? const Color(0xFFFBBF24)
                              : Colors.white,
                          icon: Icon(
                            vm.hasCheckedOut
                                ? Icons.check_circle_rounded
                                : Icons.logout_rounded,
                          ),
                          label: Text(
                            vm.hasCheckedOut
                                ? 'Sudah Pulang (${today!.checkOut})'
                                : (vm.isOvertimeActive
                                    ? 'Absen Pulang (Selesaikan Lembur Dulu)'
                                    : 'Absen Pulang'),
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
                if (vm.hasCheckedIn) ...[
                  const SizedBox(height: 10),
                  Text(
                    _workflowHint(vm, today),
                    style: TextStyle(
                      fontSize: 11,
                      color: Colors.white.withValues(alpha: 0.85),
                    ),
                  ),
                ],
              ],
            ),
          ),
          ),
          const SizedBox(height: 16),

          // Status Hari Ini
          AnimatedEntrance(
            delay: const Duration(milliseconds: 80),
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Status Presensi Hari Ini',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppConstants.navyPrimary,
                      ),
                    ),
                    const SizedBox(height: 10),
                    Wrap(
                      spacing: 12,
                      runSpacing: 8,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      children: [
                        Text('Masuk: ${today?.checkIn ?? '-'}'),
                        StatusBadge.fromAttendanceStatus(todayEval.checkInStatus),
                        Text('Pulang: ${today?.checkOut ?? '-'}'),
                        StatusBadge.fromAttendanceStatus(todayEval.checkOutStatus),
                        if (todayEval.workDurationMinutes > 0)
                          Text(
                            'Durasi: ${DateTimeUtils.formatDuration(todayEval.workDurationMinutes)}',
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(height: 16),

          // Ringkasan Bulan Ini
          AnimatedEntrance(
            delay: const Duration(milliseconds: 150),
            child: GridView.count(
              crossAxisCount: MediaQuery.of(context).size.width >= 700 ? 4 : 2,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
              childAspectRatio: 1.45,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              children: [
                SummaryStatCard(
                  label: 'Hadir Bulan Ini',
                  value: '${monthRows.length}',
                  subtitle: 'Total hari tercatat',
                  accentColor: AppConstants.navyBlue,
                  icon: Icons.calendar_today_rounded,
                ),
                SummaryStatCard(
                  label: 'Tepat Waktu',
                  value: '$countOnTime',
                  subtitle: 'Masuk <= ${policy.checkinTime}',
                  accentColor: AppConstants.successFg,
                  icon: Icons.check_circle_outline_rounded,
                ),
                SummaryStatCard(
                  label: 'Terlambat',
                  value: '$countLate',
                  subtitle: 'Lewat toleransi ${policy.lateTolerance}m',
                  accentColor: AppConstants.warningFg,
                  icon: Icons.schedule_rounded,
                ),
                SummaryStatCard(
                  label: 'Hari Lembur',
                  value: '$countOvertime',
                  subtitle: 'Tercatat lembur',
                  accentColor: AppConstants.infoFg,
                  icon: Icons.nights_stay_outlined,
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  String _workflowHint(EmployeeViewModel vm, AttendanceRecord? today) {
    if (vm.isOvertimeActive) {
      return 'Sesi lembur aktif sejak ${today?.overtimeCheckIn ?? '-'} WIB. Tekan Selesai Lembur terlebih dahulu agar tombol Absen Pulang terbuka.';
    }
    if (vm.hasFinishedOvertime && !vm.hasCheckedOut) {
      return 'Lembur selesai pukul ${today?.overtimeCheckOut ?? '-'} WIB. Silakan tekan Absen Pulang untuk menyelesaikan absensi hari ini.';
    }
    if (vm.hasCheckedOut && !vm.hasStartedOvertime) {
      return 'Anda sudah langsung Absen Pulang pukul ${today?.checkOut ?? '-'} WIB. Tombol lembur tidak dapat ditekan lagi.';
    }
    if (vm.hasCheckedOut && vm.hasFinishedOvertime) {
      return 'Absensi hari ini dan lembur telah selesai lengkap.';
    }
    return 'Jika lembur: tekan Mulai Lembur lalu Selesai Lembur sebelum Absen Pulang. Jika tidak lembur: langsung tekan Absen Pulang.';
  }

  String _actionLabel(String action) {
    return switch (action) {
      'check-in' => 'Absen Masuk',
      'check-out' => 'Absen Pulang',
      'overtime-in' => 'Mulai Lembur',
      'overtime-out' => 'Selesai Lembur',
      _ => 'Presensi',
    };
  }

  Future<void> _submitAction(String action) async {
    final label = _actionLabel(action);
    widget.vm.prefetchLocation();
    final captured = await CameraCaptureDialog.show(
      context,
      cameraService: widget.vm.cameraService,
      actionLabel: label,
      autoSubmitOnConfirm: true,
    );
    if (!mounted) return;
    if (captured == null || captured.trim().isEmpty) {
      widget.vm.reportCameraCancelled(label);
      return;
    }
    widget.vm.setCapturedPhoto(captured);

    await widget.vm.recordAttendance(actionType: action, note: _noteCtrl.text);
    if (!widget.vm.statusIsError) {
      _noteCtrl.clear();
    }
  }
}

class _PolicyItem extends StatelessWidget {
  final String label;
  final String value;
  const _PolicyItem({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: TextStyle(color: Colors.white.withValues(alpha: 0.72), fontSize: 10),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: const TextStyle(
            color: Colors.white,
            fontSize: 12,
            fontWeight: FontWeight.w700,
          ),
        ),
      ],
    );
  }
}

class _EmployeeHistoryTab extends StatefulWidget {
  const _EmployeeHistoryTab({required this.vm});
  final EmployeeViewModel vm;

  @override
  State<_EmployeeHistoryTab> createState() => _EmployeeHistoryTabState();
}

class _EmployeeHistoryTabState extends State<_EmployeeHistoryTab> {
  String _selectedMonth = 'ALL';

  @override
  Widget build(BuildContext context) {
    final rows = widget.vm.myAttendance;
    final months = <String>{
      for (final r in rows)
        if (r.date.length >= 7) r.date.substring(0, 7),
    }.toList()
      ..sort((a, b) => b.compareTo(a));

    final filtered = _selectedMonth == 'ALL'
        ? rows
        : rows.where((r) => r.date.startsWith(_selectedMonth)).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: Text(
                  'Riwayat Kehadiran (${filtered.length} catatan)',
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: AppConstants.navyPrimary,
                  ),
                ),
              ),
              StyledDropdownPill<String>(
                value: months.contains(_selectedMonth) ? _selectedMonth : 'ALL',
                items: [
                  const DropdownMenuItem(value: 'ALL', child: Text('Semua Bulan')),
                  ...months.map((m) => DropdownMenuItem(value: m, child: Text(m))),
                ],
                onChanged: (v) => setState(() => _selectedMonth = v ?? 'ALL'),
              ),
            ],
          ),
        ),
        Expanded(
          child: filtered.isEmpty
              ? const Center(child: Text('Belum ada riwayat absensi.'))
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: filtered.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (context, index) {
                    final r = filtered[index];
                    final ev = DateTimeUtils.evaluateAttendance(
                      checkIn: r.checkIn,
                      checkOut: r.checkOut,
                      policyCheckIn: widget.vm.branchPolicy.checkinTime,
                      lateToleranceMinutes: widget.vm.branchPolicy.lateTolerance,
                      policyCheckOut: widget.vm.branchPolicy.checkoutTime,
                    );
                    return AnimatedEntrance(
                      delay: Duration(milliseconds: (index.clamp(0, 6)) * 35),
                      child: Card(
                        child: ListTile(
                          onTap: () => showAttendanceDetailModal(
                            context,
                            r,
                            widget.vm.branchPolicy,
                            loadPhotos: widget.vm.loadRecordPhotos,
                          ),
                          title: Text(
                            DateTimeUtils.formatDateId(r.date, withDay: true),
                            style: const TextStyle(fontWeight: FontWeight.w700),
                          ),
                          subtitle: Padding(
                            padding: const EdgeInsets.only(top: 6),
                            child: Wrap(
                              spacing: 8,
                              runSpacing: 6,
                              children: [
                                Text('Masuk: ${r.checkIn ?? '-'}'),
                                StatusBadge.fromAttendanceStatus(ev.checkInStatus),
                                Text('Pulang: ${r.checkOut ?? '-'}'),
                                StatusBadge.fromAttendanceStatus(ev.checkOutStatus),
                                if ((r.overtimeCheckIn ?? '').isNotEmpty)
                                  StatusBadge.fromAttendanceStatus(
                                    'Lembur ${r.overtimeCheckIn}-${r.overtimeCheckOut ?? '...'}',
                                  ),
                              ],
                            ),
                          ),
                          trailing: const Icon(Icons.chevron_right_rounded),
                        ),
                      ),
                    );
                  },
                ),
        ),
      ],
    );
  }
}

void showAttendanceDetailModal(
  BuildContext context,
  AttendanceRecord r,
  dynamic policy, {
  Future<AttendanceRecord> Function(AttendanceRecord)? loadPhotos,
}) {
  Uint8List? decodeDataUrl(String? url) {
    if (url == null || !url.contains(',')) return null;
    try {
      return base64Decode(url.split(',').last);
    } catch (_) {
      return null;
    }
  }

  final hasLocalPhoto = (r.checkInPhoto ?? '').isNotEmpty ||
      (r.checkOutPhoto ?? '').isNotEmpty ||
      (r.overtimeCheckInPhoto ?? '').isNotEmpty ||
      (r.overtimeCheckOutPhoto ?? '').isNotEmpty;
  final photoFuture = (!hasLocalPhoto && loadPhotos != null)
      ? loadPhotos(r)
      : Future<AttendanceRecord>.value(r);

  Widget buildPhotoBlock(String label, String? url) {
    final bytes = decodeDataUrl(url);
    if (bytes == null) return const SizedBox.shrink();
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const SizedBox(height: 10),
        Text(label, style: const TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 4),
        ClipRRect(
          borderRadius: BorderRadius.circular(10),
          child: Image.memory(bytes, height: 150, fit: BoxFit.cover),
        ),
      ],
    );
  }

  showGeneralDialog<void>(
    context: context,
    barrierDismissible: true,
    barrierLabel: 'Detail Absensi',
    barrierColor: Colors.black.withValues(alpha: 0.48),
    transitionDuration: const Duration(milliseconds: 220),
    pageBuilder: (ctx, _, _) => AlertDialog(
      title: Text('${r.name} • ${DateTimeUtils.formatDateId(r.date)}'),
      content: SingleChildScrollView(
        child: FutureBuilder<AttendanceRecord>(
          future: photoFuture,
          initialData: r,
          builder: (context, snapshot) {
            final rec = snapshot.data ?? r;
            final isLoadingPhoto =
                snapshot.connectionState == ConnectionState.waiting && !hasLocalPhoto;
            return Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Jam Masuk: ${rec.checkIn ?? '-'}'),
                Text('Jam Pulang: ${rec.checkOut ?? '-'}'),
                if ((rec.overtimeCheckIn ?? '').isNotEmpty)
                  Text('Lembur: ${rec.overtimeCheckIn} s/d ${rec.overtimeCheckOut ?? '-'}'),
                if (rec.note.isNotEmpty) ...[
                  const SizedBox(height: 6),
                  Text('Catatan: ${rec.note}'),
                ],
                if (rec.checkInLocation != null) ...[
                  const SizedBox(height: 8),
                  Text(
                    'Lokasi Masuk: ${rec.checkInLocation!.locationName ?? '-'} '
                    '(${rec.checkInLocation!.distance ?? 0} m)\n${rec.checkInLocation!.address ?? ''}',
                    style: const TextStyle(fontSize: 12, color: AppConstants.textMuted),
                  ),
                ],
                if (isLoadingPhoto)
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 12),
                    child: Row(
                      children: [
                        SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        ),
                        SizedBox(width: 8),
                        Text(
                          'Memuat foto presensi...',
                          style: TextStyle(fontSize: 12, color: AppConstants.textMuted),
                        ),
                      ],
                    ),
                  ),
                buildPhotoBlock('Swafoto Masuk:', rec.checkInPhoto),
                buildPhotoBlock('Swafoto Pulang:', rec.checkOutPhoto),
                buildPhotoBlock('Swafoto Mulai Lembur:', rec.overtimeCheckInPhoto),
                buildPhotoBlock('Swafoto Selesai Lembur:', rec.overtimeCheckOutPhoto),
              ],
            );
          },
        ),
      ),
      actions: [
        TextButton(
          onPressed: () => Navigator.of(context).pop(),
          child: const Text('Tutup'),
        ),
      ],
    ),
    transitionBuilder: (_, animation, _, child) {
      final curved = CurvedAnimation(parent: animation, curve: Curves.easeOutBack);
      return FadeTransition(
        opacity: animation,
        child: ScaleTransition(
          scale: Tween<double>(begin: 0.92, end: 1.0).animate(curved),
          child: child,
        ),
      );
    },
  );
}

class _EmployeeRequestsTab extends StatefulWidget {
  const _EmployeeRequestsTab({required this.vm});
  final EmployeeViewModel vm;

  @override
  State<_EmployeeRequestsTab> createState() => _EmployeeRequestsTabState();
}

class _EmployeeRequestsTabState extends State<_EmployeeRequestsTab> {
  @override
  Widget build(BuildContext context) {
    final vm = widget.vm;
    return DefaultTabController(
      length: 2,
      child: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            child: SizedBox(
              width: double.infinity,
              child: Wrap(
                alignment: WrapAlignment.spaceBetween,
                crossAxisAlignment: WrapCrossAlignment.center,
                spacing: 10,
                runSpacing: 10,
                children: [
                  const Text(
                    'Cuti & Izin Harian',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: AppConstants.navyPrimary,
                    ),
                  ),
                  Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: [
                      AnimatedPressButton(
                        onPressed: () => _openLeaveDialog(context),
                        backgroundColor: AppConstants.navyBlue,
                        foregroundColor: Colors.white,
                        icon: const Icon(Icons.beach_access_outlined, size: 16),
                        label: const Text('Ajukan Cuti'),
                      ),
                      AnimatedPressButton(
                        onPressed: () => _openPermissionDialog(context),
                        backgroundColor: Colors.white,
                        foregroundColor: AppConstants.navyBlue,
                        borderColor: AppConstants.borderSlate,
                        icon: const Icon(Icons.assignment_outlined, size: 16),
                        label: const Text('Ajukan Izin'),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          const TabBar(
            tabs: [
              Tab(text: 'Pengajuan Cuti'),
              Tab(text: 'Izin & Dispensasi'),
            ],
          ),
          Expanded(
            child: TabBarView(
              children: [
                vm.myLeaves.isEmpty
                    ? const Center(child: Text('Belum ada pengajuan cuti.'))
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: vm.myLeaves.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (_, i) {
                          final l = vm.myLeaves[i];
                          return AnimatedEntrance(
                            delay: Duration(milliseconds: (i.clamp(0, 6)) * 35),
                            child: Card(
                              child: ListTile(
                                title: Text(
                                  '${l.leaveType} (${l.days.toStringAsFixed(0)} hari)',
                                  style: const TextStyle(fontWeight: FontWeight.w700),
                                ),
                                subtitle: Text(
                                  '${DateTimeUtils.formatDateId(l.startDate)} s/d ${DateTimeUtils.formatDateId(l.endDate)}\n${l.reason}',
                                ),
                                trailing: StatusBadge.fromAttendanceStatus(l.status),
                              ),
                            ),
                          );
                        },
                      ),
                vm.myPermissions.isEmpty
                    ? const Center(child: Text('Belum ada pengajuan izin harian.'))
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: vm.myPermissions.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (_, i) {
                          final p = vm.myPermissions[i];
                          return AnimatedEntrance(
                            delay: Duration(milliseconds: (i.clamp(0, 6)) * 35),
                            child: Card(
                              child: ListTile(
                                title: Text(
                                  p.permissionType,
                                  style: const TextStyle(fontWeight: FontWeight.w700),
                                ),
                                subtitle: Text(
                                  '${DateTimeUtils.formatDateId(p.date)} • ${p.timeRange.isEmpty ? p.duration : p.timeRange}\n${p.reason}',
                                ),
                                trailing: StatusBadge.fromAttendanceStatus(p.status),
                              ),
                            ),
                          );
                        },
                      ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Future<void> _openLeaveDialog(BuildContext context) async {
    var leaveType = 'Cuti Tahunan';
    var start = DateTimeUtils.nowWib();
    var end = DateTimeUtils.nowWib();
    final reasonCtrl = TextEditingController();
    final emergencyCtrl = TextEditingController();

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setLocal) => AlertDialog(
          title: const Text('Ajukan Permohonan Cuti'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: leaveType,
                  items: const [
                    DropdownMenuItem(value: 'Cuti Tahunan', child: Text('Cuti Tahunan')),
                    DropdownMenuItem(value: 'Cuti Sakit', child: Text('Cuti Sakit')),
                    DropdownMenuItem(value: 'Cuti Alasan Penting', child: Text('Cuti Alasan Penting')),
                  ],
                  onChanged: (v) => setLocal(() => leaveType = v ?? leaveType),
                  decoration: const InputDecoration(labelText: 'Jenis Cuti'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () async {
                          final picked = await showDatePicker(
                            context: ctx,
                            initialDate: start,
                            firstDate: DateTime(2025),
                            lastDate: DateTime(2030),
                          );
                          if (picked != null) setLocal(() => start = picked);
                        },
                        child: Text('Mulai: ${DateTimeUtils.toIsoDate(start)}'),
                      ),
                    ),
                    const SizedBox(width: 8),
                    Expanded(
                      child: OutlinedButton(
                        onPressed: () async {
                          final picked = await showDatePicker(
                            context: ctx,
                            initialDate: end.isBefore(start) ? start : end,
                            firstDate: start,
                            lastDate: DateTime(2030),
                          );
                          if (picked != null) setLocal(() => end = picked);
                        },
                        child: Text('Selesai: ${DateTimeUtils.toIsoDate(end)}'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: emergencyCtrl,
                  decoration: const InputDecoration(labelText: 'Kontak Darurat'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: reasonCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Alasan Cuti'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () async {
                if (reasonCtrl.text.trim().isEmpty) return;
                Navigator.of(ctx).pop();
                await widget.vm.submitLeave(
                  leaveType: leaveType,
                  startDate: start,
                  endDate: end,
                  reason: reasonCtrl.text,
                  emergencyContact: emergencyCtrl.text,
                );
              },
              child: const Text('Kirim Cuti'),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openPermissionDialog(BuildContext context) async {
    var permType = 'Izin Terlambat';
    var date = DateTimeUtils.nowWib();
    final durationCtrl = TextEditingController(text: '2 Jam');
    final timeRangeCtrl = TextEditingController(text: '07:30 - 09:30');
    final reasonCtrl = TextEditingController();

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setLocal) => AlertDialog(
          title: const Text('Ajukan Izin Harian / Dispensasi'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                DropdownButtonFormField<String>(
                  initialValue: permType,
                  items: const [
                    DropdownMenuItem(value: 'Izin Terlambat', child: Text('Izin Terlambat')),
                    DropdownMenuItem(value: 'Izin Pulang Cepat', child: Text('Izin Pulang Cepat')),
                    DropdownMenuItem(value: 'Izin Sakit', child: Text('Izin Sakit')),
                    DropdownMenuItem(value: 'Dinas Luar Kantor', child: Text('Dinas Luar Kantor')),
                  ],
                  onChanged: (v) => setLocal(() => permType = v ?? permType),
                  decoration: const InputDecoration(labelText: 'Jenis Izin'),
                ),
                const SizedBox(height: 10),
                OutlinedButton(
                  onPressed: () async {
                    final picked = await showDatePicker(
                      context: ctx,
                      initialDate: date,
                      firstDate: DateTime(2025),
                      lastDate: DateTime(2030),
                    );
                    if (picked != null) setLocal(() => date = picked);
                  },
                  child: Text('Tanggal: ${DateTimeUtils.toIsoDate(date)}'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: durationCtrl,
                  decoration: const InputDecoration(labelText: 'Durasi (contoh: 2 Jam / 1 Hari)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: timeRangeCtrl,
                  decoration: const InputDecoration(labelText: 'Rentang Jam'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: reasonCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Alasan Izin'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () async {
                if (reasonCtrl.text.trim().isEmpty) return;
                Navigator.of(ctx).pop();
                await widget.vm.submitPermission(
                  permissionType: permType,
                  date: date,
                  duration: durationCtrl.text,
                  timeRange: timeRangeCtrl.text,
                  reason: reasonCtrl.text,
                );
              },
              child: const Text('Kirim Izin'),
            ),
          ],
        ),
      ),
    );
  }
}

class _EmployeeAnnouncementsTab extends StatelessWidget {
  const _EmployeeAnnouncementsTab({required this.vm});
  final EmployeeViewModel vm;

  @override
  Widget build(BuildContext context) {
    final list = vm.activeAnnouncements;
    if (list.isEmpty) {
      return const Center(
        child: Text('Belum ada pengumuman operasional aktif dari cabang.'),
      );
    }
    return ListView.separated(
      padding: const EdgeInsets.all(16),
      itemCount: list.length,
      separatorBuilder: (_, _) => const SizedBox(height: 12),
      itemBuilder: (_, i) {
        final a = list[i];
        return AnimatedEntrance(
          delay: Duration(milliseconds: (i.clamp(0, 6)) * 40),
          child: Card(
            child: Container(
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(18),
                border: const Border(
                  left: BorderSide(color: AppConstants.goldPrimary, width: 4),
                ),
              ),
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      StatusBadge.fromAttendanceStatus(a.category),
                      const SizedBox(width: 8),
                      if (a.letterNumber.isNotEmpty)
                        Text(
                          a.letterNumber,
                          style: const TextStyle(fontSize: 12, color: AppConstants.textMuted),
                        ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Text(
                    a.title,
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: AppConstants.navyPrimary,
                    ),
                  ),
                  if (a.content.isNotEmpty) ...[
                    const SizedBox(height: 6),
                    Text(a.content, style: const TextStyle(fontSize: 13)),
                  ],
                  const SizedBox(height: 8),
                  Text(
                    'Oleh ${a.createdBy} • ${DateTimeUtils.formatDateId(a.eventDate ?? a.createdAt)}',
                    style: const TextStyle(fontSize: 11, color: AppConstants.textMuted),
                  ),
                ],
              ),
            ),
          ),
        );
      },
    );
  }
}

class _EmployeeProfileTab extends StatefulWidget {
  const _EmployeeProfileTab({required this.vm, required this.authVm});
  final EmployeeViewModel vm;
  final AuthViewModel authVm;

  @override
  State<_EmployeeProfileTab> createState() => _EmployeeProfileTabState();
}

class _EmployeeProfileTabState extends State<_EmployeeProfileTab> {
  late TextEditingController _nameCtrl;
  late TextEditingController _nipCtrl;
  late TextEditingController _phoneCtrl;
  late TextEditingController _domicileCtrl;
  late TextEditingController _jobCtrl;
  final _newPasswordCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    final u = widget.vm.user;
    _nameCtrl = TextEditingController(text: u.fullName);
    _nipCtrl = TextEditingController(text: u.nip ?? '');
    _phoneCtrl = TextEditingController(text: u.phone);
    _domicileCtrl = TextEditingController(text: u.domicile ?? '');
    _jobCtrl = TextEditingController(text: u.specialization ?? '');
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _nipCtrl.dispose();
    _phoneCtrl.dispose();
    _domicileCtrl.dispose();
    _jobCtrl.dispose();
    _newPasswordCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final u = widget.vm.user;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        AnimatedEntrance(
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(3),
                    decoration: const BoxDecoration(
                      shape: BoxShape.circle,
                      gradient: LinearGradient(
                        colors: [AppConstants.goldBright, AppConstants.navyBlue],
                      ),
                    ),
                    child: CircleAvatar(
                      radius: 28,
                      backgroundColor: AppConstants.goldPrimary,
                      child: Text(
                        u.initials,
                        style: const TextStyle(
                          fontWeight: FontWeight.w800,
                          color: AppConstants.navyDeep,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          u.fullName,
                          style: const TextStyle(
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                            color: AppConstants.navyPrimary,
                          ),
                        ),
                        Text(
                          '${u.email} • NIP: ${u.nip ?? '-'}',
                          style: const TextStyle(fontSize: 12, color: AppConstants.textMuted),
                        ),
                        Text(
                          'Database: ${widget.vm.dbName.isEmpty ? AppConstants.dbName : widget.vm.dbName}',
                          style: const TextStyle(fontSize: 11, color: AppConstants.infoFg),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(height: 14),
        AnimatedEntrance(
          delay: const Duration(milliseconds: 70),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'Perbarui Data Profil (Sinkron ke MySQL)',
                    style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                  ),
                  const SizedBox(height: 12),
                  TextField(
                    controller: _nameCtrl,
                    decoration: const InputDecoration(labelText: 'Nama Lengkap'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _nipCtrl,
                    decoration: const InputDecoration(labelText: 'NIP'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _phoneCtrl,
                    decoration: const InputDecoration(labelText: 'No. WhatsApp / HP'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _jobCtrl,
                    decoration: const InputDecoration(labelText: 'Jabatan / Posisi'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _domicileCtrl,
                    decoration: const InputDecoration(labelText: 'Domisili'),
                  ),
                  const SizedBox(height: 14),
                  AnimatedPressButton(
                    isLoading: widget.vm.isBusy,
                    onPressed: widget.vm.isBusy
                        ? null
                        : () async {
                            final ok = await widget.vm.updateProfile(
                              fullName: _nameCtrl.text,
                              nip: _nipCtrl.text,
                              phone: _phoneCtrl.text,
                              domicile: _domicileCtrl.text,
                              specialization: _jobCtrl.text,
                            );
                            if (ok) widget.authVm.syncCurrentUser(widget.vm.user);
                          },
                    backgroundColor: AppConstants.navyBlue,
                    foregroundColor: Colors.white,
                    disabledBackgroundColor: AppConstants.navyLight,
                    disabledForegroundColor: Colors.white70,
                    icon: const Icon(Icons.save_rounded),
                    label: const Text('Simpan Perubahan Profil'),
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(height: 14),
        AnimatedEntrance(
          delay: const Duration(milliseconds: 130),
          child: Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  const Text(
                    'Ubah Kata Sandi',
                    style: TextStyle(fontWeight: FontWeight.w800, fontSize: 15),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _newPasswordCtrl,
                    obscureText: true,
                    decoration: const InputDecoration(
                      labelText: 'Kata Sandi Baru (min. 6 karakter)',
                    ),
                  ),
                  const SizedBox(height: 12),
                  AnimatedPressButton(
                    isLoading: widget.vm.isBusy,
                    onPressed: widget.vm.isBusy
                        ? null
                        : () async {
                            if (_newPasswordCtrl.text.length < 6) return;
                            final ok = await widget.vm.changePassword(_newPasswordCtrl.text);
                            if (ok) {
                              _newPasswordCtrl.clear();
                              widget.authVm.syncCurrentUser(widget.vm.user);
                            }
                          },
                    backgroundColor: Colors.white,
                    foregroundColor: AppConstants.navyBlue,
                    borderColor: AppConstants.borderSlate,
                    disabledBackgroundColor: const Color(0xFFF1F5F9),
                    disabledForegroundColor: AppConstants.textMuted,
                    icon: const Icon(Icons.lock_reset_rounded),
                    label: const Text('Perbarui Kata Sandi'),
                  ),
                ],
              ),
            ),
          ),
        ),
        const SizedBox(height: 16),
        AnimatedEntrance(
          delay: const Duration(milliseconds: 180),
          child: AnimatedPressButton(
            onPressed: widget.authVm.logout,
            backgroundColor: AppConstants.dangerFg,
            foregroundColor: Colors.white,
            icon: const Icon(Icons.logout_rounded),
            label: const Text('Keluar dari Akun'),
          ),
        ),
      ],
    );
  }
}
