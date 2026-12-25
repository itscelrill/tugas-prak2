import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../../../core/constants/app_constants.dart';
import '../../../../core/utils/date_time_utils.dart';
import '../../../../data/models/branch_policy.dart';
import '../../../../data/models/user_account.dart';
import '../../../core/widgets/animated_widgets.dart';
import '../../../core/widgets/sinergo_widgets.dart';
import '../../auth/view_models/auth_view_model.dart';
import '../../employee/views/employee_shell.dart';
import '../view_models/admin_view_model.dart';

class AdminShell extends StatefulWidget {
  const AdminShell({
    super.key,
    required this.viewModel,
    required this.authViewModel,
  });

  final AdminViewModel viewModel;
  final AuthViewModel authViewModel;

  @override
  State<AdminShell> createState() => _AdminShellState();
}

class _AdminShellState extends State<AdminShell> {
  int _selectedIndex = 0;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.viewModel,
      builder: (context, _) {
        final vm = widget.viewModel;
        final isWide = MediaQuery.of(context).size.width >= 960;

        final pages = [
          _AdminDashboardTab(vm: vm),
          _AdminAttendanceTab(vm: vm),
          _AdminApprovalsTab(vm: vm),
          _AdminEmployeesTab(vm: vm),
          _AdminPolicyAndAnnouncementsTab(vm: vm, authVm: widget.authViewModel),
        ];

        final destinations = [
          const NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            label: 'Dashboard',
          ),
          const NavigationDestination(
            icon: Icon(Icons.fact_check_outlined),
            label: 'Absensi',
          ),
          NavigationDestination(
            icon: Badge(
              isLabelVisible: vm.totalPendingApprovals > 0,
              label: Text('${vm.totalPendingApprovals}'),
              child: const Icon(Icons.approval_outlined),
            ),
            label: 'Approval',
          ),
          const NavigationDestination(
            icon: Icon(Icons.groups_outlined),
            label: 'Karyawan',
          ),
          const NavigationDestination(
            icon: Icon(Icons.settings_outlined),
            label: 'Kebijakan',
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
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Text(
                        'Portal Kepala Cabang & Admin',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                      ),
                      Text(
                        '${vm.user.fullName} • ${AppConstants.branchName}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(fontSize: 11, color: AppConstants.goldBright),
                      ),
                    ],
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
              IconButton(
                tooltip: 'Keluar',
                onPressed: widget.authViewModel.logout,
                icon: const Icon(Icons.logout_rounded),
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
                              'Dashboard',
                              'Absensi',
                              'Approval',
                              'Karyawan',
                              'Kebijakan',
                            ],
                            child: pages[_selectedIndex],
                          ),
                          if (vm.isBusy)
                            Positioned.fill(
                              child: ColoredBox(
                                color: Colors.black.withValues(alpha: 0.42),
                                child: const Center(
                                  child: SpinningSinerGoLoader(
                                    title: 'Memperbarui Data...',
                                    subtitle: 'Menyinkronkan portal admin ke MySQL',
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

class _AdminDashboardTab extends StatelessWidget {
  const _AdminDashboardTab({required this.vm});
  final AdminViewModel vm;

  @override
  Widget build(BuildContext context) {
    final policy = vm.branchPolicy;
    final todayRows = vm.todayAttendance;
    var lateToday = 0;
    for (final r in todayRows) {
      final ev = DateTimeUtils.evaluateAttendance(
        checkIn: r.checkIn,
        checkOut: r.checkOut,
        policyCheckIn: policy.checkinTime,
        lateToleranceMinutes: policy.lateTolerance,
        policyCheckOut: policy.checkoutTime,
      );
      if (ev.checkInStatus == 'Terlambat') lateToday++;
    }

    final isWide = MediaQuery.of(context).size.width >= 800;

    return RefreshIndicator(
      onRefresh: vm.refreshData,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          AnimatedEntrance(
            child: GridView.count(
              crossAxisCount: isWide ? 4 : 2,
              crossAxisSpacing: 12,
              mainAxisSpacing: 12,
              childAspectRatio: 1.45,
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              children: [
                SummaryStatCard(
                  label: 'Total Pegawai',
                  value: '${vm.accounts.length}',
                  subtitle: 'Akun terdaftar di MySQL',
                  accentColor: AppConstants.navyBlue,
                  icon: Icons.groups_rounded,
                ),
                SummaryStatCard(
                  label: 'Hadir Hari Ini',
                  value: '${todayRows.length}',
                  subtitle: '$lateToday terlambat hari ini',
                  accentColor: AppConstants.successFg,
                  icon: Icons.how_to_reg_rounded,
                ),
                SummaryStatCard(
                  label: 'Total Log Absensi',
                  value: '${vm.attendance.length}',
                  subtitle: 'Dari tabel attendance',
                  accentColor: AppConstants.infoFg,
                  icon: Icons.storage_rounded,
                ),
                SummaryStatCard(
                  label: 'Menunggu Approval',
                  value: '${vm.totalPendingApprovals}',
                  subtitle: '${vm.pendingLeaveCount} cuti • ${vm.pendingPermissionCount} izin',
                  accentColor: AppConstants.warningFg,
                  icon: Icons.pending_actions_rounded,
                ),
              ],
            ),
          ),
          const SizedBox(height: 16),
          AnimatedEntrance(
            delay: const Duration(milliseconds: 90),
            child: Card(
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  SizedBox(
                    width: double.infinity,
                    child: Wrap(
                      alignment: WrapAlignment.spaceBetween,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      spacing: 8,
                      runSpacing: 6,
                      children: [
                        const Text(
                          'Log Kehadiran Terbaru (Semua Pegawai)',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w800,
                            color: AppConstants.navyPrimary,
                          ),
                        ),
                        Text(
                          'Masuk: ${policy.checkinTime} • Pulang: ${policy.checkoutTime}',
                          style: const TextStyle(fontSize: 11, color: AppConstants.textMuted),
                        ),
                      ],
                    ),
                  ),
                  const SizedBox(height: 12),
                  ...vm.attendance.take(10).map((r) {
                    final ev = DateTimeUtils.evaluateAttendance(
                      checkIn: r.checkIn,
                      checkOut: r.checkOut,
                      policyCheckIn: policy.checkinTime,
                      lateToleranceMinutes: policy.lateTolerance,
                      policyCheckOut: policy.checkoutTime,
                    );
                    return ListTile(
                      contentPadding: EdgeInsets.zero,
                      onTap: () => showAttendanceDetailModal(
                        context,
                        r,
                        policy,
                        loadPhotos: vm.loadRecordPhotos,
                      ),
                      title: Text(
                        r.name,
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
                      ),
                      subtitle: Text(
                        '${DateTimeUtils.formatDateId(r.date)} • Masuk ${r.checkIn ?? '-'} • Pulang ${r.checkOut ?? '-'}',
                        style: const TextStyle(fontSize: 12),
                      ),
                      trailing: StatusBadge.fromAttendanceStatus(ev.checkInStatus),
                    );
                  }),
                ],
              ),
            ),
          ),
        ),
      ],
    ),
  );
  }
}

class _AdminAttendanceTab extends StatefulWidget {
  const _AdminAttendanceTab({required this.vm});
  final AdminViewModel vm;

  @override
  State<_AdminAttendanceTab> createState() => _AdminAttendanceTabState();
}

class _AdminAttendanceTabState extends State<_AdminAttendanceTab> {
  final _searchCtrl = TextEditingController();
  String _selectedMonth = 'ALL';

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final vm = widget.vm;
    final months = <String>{
      for (final r in vm.attendance)
        if (r.date.length >= 7) r.date.substring(0, 7),
    }.toList()
      ..sort((a, b) => b.compareTo(a));

    final query = _searchCtrl.text.trim().toLowerCase();
    final filtered = vm.attendance.where((r) {
      if (_selectedMonth != 'ALL' && !r.date.startsWith(_selectedMonth)) {
        return false;
      }
      if (query.isNotEmpty &&
          !r.name.toLowerCase().contains(query) &&
          !r.date.contains(query)) {
        return false;
      }
      return true;
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: Wrap(
            spacing: 10,
            runSpacing: 10,
            crossAxisAlignment: WrapCrossAlignment.center,
            children: [
              SizedBox(
                width: 240,
                child: TextField(
                  controller: _searchCtrl,
                  onChanged: (_) => setState(() {}),
                  decoration: const InputDecoration(
                    hintText: 'Cari nama pegawai / tanggal...',
                    prefixIcon: Icon(Icons.search_rounded),
                    isDense: true,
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
              AnimatedPressButton(
                onPressed: filtered.isEmpty
                    ? null
                    : () => vm.exportPdf(
                          filtered,
                          _selectedMonth == 'ALL' ? 'Semua Periode' : 'Periode $_selectedMonth',
                        ),
                backgroundColor: AppConstants.navyBlue,
                foregroundColor: Colors.white,
                disabledBackgroundColor: const Color(0xFFE2E8F0),
                disabledForegroundColor: const Color(0xFF475569),
                icon: const Icon(Icons.picture_as_pdf_outlined, size: 17),
                label: Text('Cetak PDF (${filtered.length})'),
              ),
            ],
          ),
        ),
        Expanded(
          child: filtered.isEmpty
              ? const Center(child: Text('Tidak ada data absensi sesuai filter.'))
              : ListView.separated(
                  padding: const EdgeInsets.all(16),
                  itemCount: filtered.length,
                  separatorBuilder: (_, _) => const SizedBox(height: 10),
                  itemBuilder: (_, idx) {
                    final r = filtered[idx];
                    final ev = DateTimeUtils.evaluateAttendance(
                      checkIn: r.checkIn,
                      checkOut: r.checkOut,
                      policyCheckIn: vm.branchPolicy.checkinTime,
                      lateToleranceMinutes: vm.branchPolicy.lateTolerance,
                      policyCheckOut: vm.branchPolicy.checkoutTime,
                    );
                    return AnimatedEntrance(
                      delay: Duration(milliseconds: (idx.clamp(0, 6)) * 35),
                      child: Card(
                        child: ListTile(
                          onTap: () => showAttendanceDetailModal(
                            context,
                            r,
                            vm.branchPolicy,
                            loadPhotos: vm.loadRecordPhotos,
                          ),
                          title: Text(
                            '${r.name} • ${DateTimeUtils.formatDateId(r.date)}',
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
                                if (ev.workDurationMinutes > 0)
                                  Text(DateTimeUtils.formatDuration(ev.workDurationMinutes)),
                              ],
                            ),
                          ),
                          trailing: IconButton(
                            tooltip: 'Hapus catatan absensi',
                            icon: const Icon(Icons.delete_outline_rounded, color: AppConstants.dangerFg),
                            onPressed: () async {
                              final confirm = await showDialog<bool>(
                                context: context,
                                builder: (ctx) => AlertDialog(
                                  title: const Text('Hapus Catatan Absensi?'),
                                  content: Text('Hapus presensi ${r.name} tanggal ${r.date}?'),
                                  actions: [
                                    TextButton(
                                      onPressed: () => Navigator.of(ctx).pop(false),
                                      child: const Text('Batal'),
                                    ),
                                    ElevatedButton(
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: AppConstants.dangerFg,
                                      ),
                                      onPressed: () => Navigator.of(ctx).pop(true),
                                      child: const Text('Hapus'),
                                    ),
                                  ],
                                ),
                              );
                              if (confirm == true) {
                                await vm.deleteAttendance(r.id);
                              }
                            },
                          ),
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

class _AdminApprovalsTab extends StatelessWidget {
  const _AdminApprovalsTab({required this.vm});
  final AdminViewModel vm;

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Column(
        children: [
          TabBar(
            tabs: [
              Tab(text: 'Cuti (${vm.leaves.length})'),
              Tab(text: 'Izin Harian (${vm.permissions.length})'),
            ],
          ),
          Expanded(
            child: TabBarView(
              children: [
                vm.leaves.isEmpty
                    ? const Center(child: Text('Belum ada pengajuan cuti dari pegawai.'))
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: vm.leaves.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (ctx, i) {
                          final l = vm.leaves[i];
                          return AnimatedEntrance(
                            delay: Duration(milliseconds: (i.clamp(0, 6)) * 35),
                            child: Card(
                              child: Padding(
                                padding: const EdgeInsets.all(14),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Expanded(
                                          child: Text(
                                            '${l.employeeName} — ${l.leaveType}',
                                            style: const TextStyle(fontWeight: FontWeight.w800),
                                          ),
                                        ),
                                        StatusBadge.fromAttendanceStatus(l.status),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      '${DateTimeUtils.formatDateId(l.startDate)} s/d ${DateTimeUtils.formatDateId(l.endDate)} (${l.days.toStringAsFixed(0)} hari)',
                                      style: const TextStyle(fontSize: 12),
                                    ),
                                    Text(l.reason, style: const TextStyle(fontSize: 13)),
                                    const SizedBox(height: 10),
                                    Wrap(
                                      spacing: 8,
                                      runSpacing: 8,
                                      children: [
                                        AnimatedPressButton(
                                          onPressed: vm.isBusy
                                              ? null
                                              : () => vm.decideLeave(
                                                    leaveId: l.id,
                                                    status: 'Disetujui Resmi',
                                                  ),
                                          backgroundColor: AppConstants.successFg,
                                          foregroundColor: Colors.white,
                                          disabledBackgroundColor: const Color(0xFFE2E8F0),
                                          disabledForegroundColor: const Color(0xFF475569),
                                          icon: const Icon(Icons.check_rounded, size: 16),
                                          label: const Text('Setujui'),
                                        ),
                                        AnimatedPressButton(
                                          onPressed: vm.isBusy
                                              ? null
                                              : () => vm.decideLeave(
                                                    leaveId: l.id,
                                                    status: 'Ditahan',
                                                  ),
                                          backgroundColor: Colors.white,
                                          foregroundColor: AppConstants.navyBlue,
                                          borderColor: AppConstants.borderSlate,
                                          icon: const Icon(Icons.pause_rounded, size: 16),
                                          label: const Text('Tahan'),
                                        ),
                                        AnimatedPressButton(
                                          onPressed: vm.isBusy
                                              ? null
                                              : () => vm.decideLeave(
                                                    leaveId: l.id,
                                                    status: 'Ditolak',
                                                  ),
                                          backgroundColor: Colors.white,
                                          foregroundColor: AppConstants.dangerFg,
                                          borderColor: AppConstants.dangerFg.withValues(alpha: 0.35),
                                          icon: const Icon(Icons.close_rounded, size: 16),
                                          label: const Text('Tolak'),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          );
                        },
                      ),
                vm.permissions.isEmpty
                    ? const Center(child: Text('Belum ada pengajuan izin harian.'))
                    : ListView.separated(
                        padding: const EdgeInsets.all(16),
                        itemCount: vm.permissions.length,
                        separatorBuilder: (_, _) => const SizedBox(height: 10),
                        itemBuilder: (ctx, i) {
                          final p = vm.permissions[i];
                          return AnimatedEntrance(
                            delay: Duration(milliseconds: (i.clamp(0, 6)) * 35),
                            child: Card(
                              child: Padding(
                                padding: const EdgeInsets.all(14),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                      children: [
                                        Expanded(
                                          child: Text(
                                            '${p.employeeName} — ${p.permissionType}',
                                            style: const TextStyle(fontWeight: FontWeight.w800),
                                          ),
                                        ),
                                        StatusBadge.fromAttendanceStatus(p.status),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Text(
                                      '${DateTimeUtils.formatDateId(p.date)} • ${p.timeRange.isEmpty ? p.duration : p.timeRange}',
                                      style: const TextStyle(fontSize: 12),
                                    ),
                                    Text(p.reason, style: const TextStyle(fontSize: 13)),
                                    const SizedBox(height: 10),
                                    Wrap(
                                      spacing: 8,
                                      runSpacing: 8,
                                      children: [
                                        AnimatedPressButton(
                                          onPressed: vm.isBusy
                                              ? null
                                              : () => vm.decidePermission(
                                                    permId: p.id,
                                                    status: 'Disetujui Resmi',
                                                  ),
                                          backgroundColor: AppConstants.successFg,
                                          foregroundColor: Colors.white,
                                          disabledBackgroundColor: const Color(0xFFE2E8F0),
                                          disabledForegroundColor: const Color(0xFF475569),
                                          icon: const Icon(Icons.check_rounded, size: 16),
                                          label: const Text('Setujui'),
                                        ),
                                        AnimatedPressButton(
                                          onPressed: vm.isBusy
                                              ? null
                                              : () => vm.decidePermission(
                                                    permId: p.id,
                                                    status: 'Ditahan',
                                                  ),
                                          backgroundColor: Colors.white,
                                          foregroundColor: AppConstants.navyBlue,
                                          borderColor: AppConstants.borderSlate,
                                          icon: const Icon(Icons.pause_rounded, size: 16),
                                          label: const Text('Tahan'),
                                        ),
                                        AnimatedPressButton(
                                          onPressed: vm.isBusy
                                              ? null
                                              : () => vm.decidePermission(
                                                    permId: p.id,
                                                    status: 'Ditolak',
                                                  ),
                                          backgroundColor: Colors.white,
                                          foregroundColor: AppConstants.dangerFg,
                                          borderColor: AppConstants.dangerFg.withValues(alpha: 0.35),
                                          icon: const Icon(Icons.close_rounded, size: 16),
                                          label: const Text('Tolak'),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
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
}

class _AdminEmployeesTab extends StatefulWidget {
  const _AdminEmployeesTab({required this.vm});
  final AdminViewModel vm;

  @override
  State<_AdminEmployeesTab> createState() => _AdminEmployeesTabState();
}

class _AdminEmployeesTabState extends State<_AdminEmployeesTab> {
  final _searchCtrl = TextEditingController();

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final q = _searchCtrl.text.trim().toLowerCase();
    final users = widget.vm.accounts.where((u) {
      if (q.isEmpty) return true;
      return u.fullName.toLowerCase().contains(q) ||
          (u.nip ?? '').toLowerCase().contains(q) ||
          (u.specialization ?? '').toLowerCase().contains(q);
    }).toList();

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
          child: Row(
            children: [
              Expanded(
                child: TextField(
                  controller: _searchCtrl,
                  onChanged: (_) => setState(() {}),
                  decoration: const InputDecoration(
                    hintText: 'Cari nama, NIP, atau jabatan pegawai...',
                    prefixIcon: Icon(Icons.search_rounded),
                    isDense: true,
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Text(
                '${users.length} Pegawai',
                style: const TextStyle(fontWeight: FontWeight.w700),
              ),
            ],
          ),
        ),
        Expanded(
          child: ListView.separated(
            padding: const EdgeInsets.all(16),
            itemCount: users.length,
            separatorBuilder: (_, _) => const SizedBox(height: 10),
            itemBuilder: (_, idx) {
              final u = users[idx];
              return AnimatedEntrance(
                delay: Duration(milliseconds: (idx.clamp(0, 6)) * 35),
                child: Card(
                  child: ListTile(
                    leading: CircleAvatar(
                      backgroundColor: u.isAdminOrSupervisor
                          ? AppConstants.goldPrimary
                          : AppConstants.navyBlue,
                      child: Text(
                        u.initials,
                        style: TextStyle(
                          color: u.isAdminOrSupervisor ? AppConstants.navyDeep : Colors.white,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                    title: Text(
                      u.fullName,
                      style: const TextStyle(fontWeight: FontWeight.w700),
                    ),
                    subtitle: Text(
                      'NIP: ${u.nip ?? '-'} • ${u.specialization ?? '-'}\n${u.email} • ${u.phone}',
                      style: const TextStyle(fontSize: 12),
                    ),
                    trailing: Wrap(
                      spacing: 4,
                      children: [
                        IconButton(
                          tooltip: 'Edit Pegawai',
                          icon: const Icon(Icons.edit_outlined),
                          onPressed: () => _openEditUserDialog(context, u),
                        ),
                        if (u.id != widget.vm.user.id)
                          IconButton(
                            tooltip: 'Hapus Pegawai',
                            icon: const Icon(Icons.delete_outline, color: AppConstants.dangerFg),
                            onPressed: () async {
                              final ok = await showDialog<bool>(
                                context: context,
                                builder: (ctx) => AlertDialog(
                                  title: const Text('Hapus Akun Pegawai?'),
                                  content: Text('Hapus permanen ${u.fullName} beserta data absensinya?'),
                                  actions: [
                                    TextButton(
                                      onPressed: () => Navigator.of(ctx).pop(false),
                                      child: const Text('Batal'),
                                    ),
                                    ElevatedButton(
                                      style: ElevatedButton.styleFrom(
                                        backgroundColor: AppConstants.dangerFg,
                                      ),
                                      onPressed: () => Navigator.of(ctx).pop(true),
                                      child: const Text('Hapus'),
                                    ),
                                  ],
                                ),
                              );
                              if (ok == true) await widget.vm.deleteUser(u.id);
                            },
                          ),
                      ],
                    ),
                  ),
                ),
              );
            },
          ),
        ),
      ],
    );
  }

  Future<void> _openEditUserDialog(BuildContext context, UserAccount u) async {
    final nameCtrl = TextEditingController(text: u.fullName);
    final nipCtrl = TextEditingController(text: u.nip ?? '');
    final phoneCtrl = TextEditingController(text: u.phone);
    final specCtrl = TextEditingController(text: u.specialization ?? '');
    var role = u.role == 'kepala_cabang' ? 'kepala_cabang' : 'karyawan';

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setLocal) => AlertDialog(
          title: Text('Edit Pegawai — ${u.username}'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: nameCtrl,
                  decoration: const InputDecoration(labelText: 'Nama Lengkap'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: nipCtrl,
                  decoration: const InputDecoration(labelText: 'NIP'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: phoneCtrl,
                  decoration: const InputDecoration(labelText: 'No. WhatsApp'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: specCtrl,
                  decoration: const InputDecoration(labelText: 'Jabatan / Spesialisasi'),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: role,
                  items: const [
                    DropdownMenuItem(value: 'karyawan', child: Text('Karyawan')),
                    DropdownMenuItem(value: 'kepala_cabang', child: Text('Kepala Cabang / Admin')),
                  ],
                  onChanged: (v) => setLocal(() => role = v ?? role),
                  decoration: const InputDecoration(labelText: 'Role Akses'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () async {
                Navigator.of(ctx).pop();
                await widget.vm.updateUser(
                  userId: u.id,
                  fullName: nameCtrl.text,
                  nip: nipCtrl.text,
                  phone: phoneCtrl.text,
                  specialization: specCtrl.text,
                  role: role,
                );
              },
              child: const Text('Simpan'),
            ),
          ],
        ),
      ),
    );
  }
}

class _AdminPolicyAndAnnouncementsTab extends StatefulWidget {
  const _AdminPolicyAndAnnouncementsTab({required this.vm, required this.authVm});
  final AdminViewModel vm;
  final AuthViewModel authVm;

  @override
  State<_AdminPolicyAndAnnouncementsTab> createState() =>
      _AdminPolicyAndAnnouncementsTabState();
}

class _AdminPolicyAndAnnouncementsTabState extends State<_AdminPolicyAndAnnouncementsTab> {
  late TextEditingController _ciCtrl;
  late TextEditingController _tolCtrl;
  late TextEditingController _coCtrl;
  late TextEditingController _radCtrl;
  late TextEditingController _otStartCtrl;
  late TextEditingController _otEndCtrl;
  late TextEditingController _otMaxCtrl;

  @override
  void initState() {
    super.initState();
    _syncControllers(widget.vm.branchPolicy);
  }

  void _syncControllers(BranchPolicy p) {
    _ciCtrl = TextEditingController(text: p.checkinTime);
    _tolCtrl = TextEditingController(text: '${p.lateTolerance}');
    _coCtrl = TextEditingController(text: p.checkoutTime);
    _radCtrl = TextEditingController(text: '${p.geofenceRadius}');
    _otStartCtrl = TextEditingController(text: p.overtimeStartTime);
    _otEndCtrl = TextEditingController(text: p.overtimeEndTime);
    _otMaxCtrl = TextEditingController(text: '${p.overtimeMaxMinutes}');
  }

  @override
  void dispose() {
    _ciCtrl.dispose();
    _tolCtrl.dispose();
    _coCtrl.dispose();
    _radCtrl.dispose();
    _otStartCtrl.dispose();
    _otEndCtrl.dispose();
    _otMaxCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final vm = widget.vm;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Text(
                  'Kebijakan Operasional & Lembur Cabang (KCP Cibinong)',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _ciCtrl,
                        decoration: const InputDecoration(labelText: 'Jam Masuk (HH:MM)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _tolCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Toleransi (mnt)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _coCtrl,
                        decoration: const InputDecoration(labelText: 'Jam Pulang (HH:MM)'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _radCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Radius GPS (meter)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _otStartCtrl,
                        decoration: const InputDecoration(labelText: 'Mulai Lembur'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _otEndCtrl,
                        decoration: const InputDecoration(labelText: 'Akhir Lembur'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _otMaxCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Maks Lembur (mnt)'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                AnimatedPressButton(
                  isLoading: vm.isBusy,
                  onPressed: vm.isBusy
                      ? null
                      : () async {
                          await vm.saveBranchPolicy(
                            BranchPolicy(
                              checkinTime: _ciCtrl.text.trim(),
                              lateTolerance: int.tryParse(_tolCtrl.text.trim()) ?? 15,
                              checkoutTime: _coCtrl.text.trim(),
                              geofenceRadius: int.tryParse(_radCtrl.text.trim()) ?? 1000,
                              overtimeStartTime: _otStartCtrl.text.trim(),
                              overtimeEndTime: _otEndCtrl.text.trim(),
                              overtimeMaxMinutes: int.tryParse(_otMaxCtrl.text.trim()) ?? 180,
                            ),
                          );
                        },
                  backgroundColor: AppConstants.navyBlue,
                  foregroundColor: Colors.white,
                  disabledBackgroundColor: AppConstants.navyLight,
                  disabledForegroundColor: Colors.white70,
                  icon: const Icon(Icons.save_rounded),
                  label: const Text('Simpan Kebijakan Cabang ke MySQL'),
                ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        Card(
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Wrap(
                  alignment: WrapAlignment.spaceBetween,
                  crossAxisAlignment: WrapCrossAlignment.center,
                  spacing: 10,
                  runSpacing: 10,
                  children: [
                    const Text(
                      'Pengumuman Cabang',
                      style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                    ),
                    AnimatedPressButton(
                      onPressed: () => _openAddAnnouncementDialog(context),
                      backgroundColor: AppConstants.navyBlue,
                      foregroundColor: Colors.white,
                      icon: const Icon(Icons.add_rounded, size: 17),
                      label: const Text('Buat Pengumuman'),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                if (vm.announcements.isEmpty)
                  const Text('Belum ada pengumuman di database.')
                else
                  ...vm.announcements.map(
                    (a) => ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: Text(a.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text(
                        '${a.category} • ${a.isActive ? 'Aktif' : 'Nonaktif'}\n${a.content}',
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Switch(
                            value: a.isActive,
                            onChanged: (v) => vm.toggleAnnouncement(a.id, v),
                          ),
                          IconButton(
                            icon: const Icon(Icons.delete_outline, color: AppConstants.dangerFg),
                            onPressed: () => vm.deleteAnnouncement(a.id),
                          ),
                        ],
                      ),
                    ),
                  ),
              ],
            ),
          ),
        ),
        const SizedBox(height: 16),
        Card(
          child: ListTile(
            leading: const Icon(Icons.storage_rounded, color: AppConstants.navyBlue),
            title: const Text('Buka phpMyAdmin (db_absensi_tugas2)'),
            subtitle: Text('Endpoint API: ${vm.apiUrl}'),
            trailing: OutlinedButton(
              onPressed: () async {
                final uri = Uri.parse(
                  'http://localhost/phpmyadmin/index.php?route=/database/structure&db=${AppConstants.dbName}',
                );
                await launchUrl(uri, mode: LaunchMode.externalApplication);
              },
              child: const Text('Buka PMA'),
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _openAddAnnouncementDialog(BuildContext context) async {
    final titleCtrl = TextEditingController();
    final letterCtrl = TextEditingController();
    final contentCtrl = TextEditingController();
    var category = 'Pengumuman Operasional';

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setLocal) => AlertDialog(
          title: const Text('Buat Pengumuman Cabang'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              children: [
                TextField(
                  controller: titleCtrl,
                  decoration: const InputDecoration(labelText: 'Judul Pengumuman'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: letterCtrl,
                  decoration: const InputDecoration(labelText: 'Nomor Surat (opsional)'),
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: category,
                  items: const [
                    DropdownMenuItem(
                      value: 'Pengumuman Operasional',
                      child: Text('Pengumuman Operasional'),
                    ),
                    DropdownMenuItem(value: 'Surat Edaran', child: Text('Surat Edaran')),
                    DropdownMenuItem(value: 'Acara Cabang', child: Text('Acara Cabang')),
                  ],
                  onChanged: (v) => setLocal(() => category = v ?? category),
                  decoration: const InputDecoration(labelText: 'Kategori'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: contentCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Isi Pengumuman'),
                ),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Batal')),
            ElevatedButton(
              onPressed: () async {
                if (titleCtrl.text.trim().isEmpty) return;
                Navigator.of(ctx).pop();
                await widget.vm.saveAnnouncement(
                  title: titleCtrl.text.trim(),
                  letterNumber: letterCtrl.text.trim(),
                  category: category,
                  content: contentCtrl.text.trim(),
                );
              },
              child: const Text('Publikasikan'),
            ),
          ],
        ),
      ),
    );
  }
}
