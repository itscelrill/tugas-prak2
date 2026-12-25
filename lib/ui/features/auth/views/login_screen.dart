import 'package:flutter/material.dart';
import '../../../../core/constants/app_constants.dart';
import '../../../core/widgets/animated_widgets.dart';
import '../../../core/widgets/sinergo_widgets.dart';
import '../view_models/auth_view_model.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, required this.viewModel});

  final AuthViewModel viewModel;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _loginFormKey = GlobalKey<FormState>();
  final _regFormKey = GlobalKey<FormState>();

  final _identifierCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();

  final _regNameCtrl = TextEditingController();
  final _regNipCtrl = TextEditingController();
  final _regUsernameCtrl = TextEditingController();
  final _regEmailCtrl = TextEditingController();
  final _regPhoneCtrl = TextEditingController();
  final _regJobCtrl = TextEditingController(text: 'Pegawai Cabang');
  final _regDomicileCtrl = TextEditingController(text: 'Cibinong, Kab. Bogor');
  final _regPasswordCtrl = TextEditingController();

  bool _isRegisterMode = false;
  bool _obscurePassword = true;

  @override
  void initState() {
    super.initState();
    if (widget.viewModel.lastIdentifier != null) {
      _identifierCtrl.text = widget.viewModel.lastIdentifier!;
    }
  }

  @override
  void dispose() {
    _identifierCtrl.dispose();
    _passwordCtrl.dispose();
    _regNameCtrl.dispose();
    _regNipCtrl.dispose();
    _regUsernameCtrl.dispose();
    _regEmailCtrl.dispose();
    _regPhoneCtrl.dispose();
    _regJobCtrl.dispose();
    _regDomicileCtrl.dispose();
    _regPasswordCtrl.dispose();
    super.dispose();
  }

  Future<void> _showServerConfigDialog() async {
    final urlCtrl = TextEditingController(text: widget.viewModel.apiUrl);
    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Pengaturan Server PHP & MySQL'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Ubah alamat backend `api.php` jika mengakses dari HP di jaringan Wi-Fi yang sama (ganti localhost dengan IP PC Laragon).',
              style: TextStyle(fontSize: 12, color: AppConstants.textMuted),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: urlCtrl,
              decoration: const InputDecoration(
                labelText: 'URL API Backend',
                hintText: 'http://127.0.0.1/tugas-prak2/backend/api.php',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () {
              urlCtrl.text = '';
              Navigator.of(ctx).pop();
              widget.viewModel.updateServerUrl('');
            },
            child: const Text('Reset Default'),
          ),
          ElevatedButton(
            onPressed: () {
              final next = urlCtrl.text;
              Navigator.of(ctx).pop();
              widget.viewModel.updateServerUrl(next);
            },
            child: const Text('Simpan & Uji'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: widget.viewModel,
      builder: (context, _) {
        final vm = widget.viewModel;
        final isWide = MediaQuery.of(context).size.width >= 900;

        final brandPanel = Container(
          decoration: const BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                AppConstants.navyDeep,
                AppConstants.navyPrimary,
                AppConstants.navyBlue,
              ],
            ),
          ),
          padding: const EdgeInsets.all(32),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            mainAxisAlignment: MainAxisAlignment.spaceBetween,
            children: [
              Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Wrap(
                    spacing: 10,
                    runSpacing: 10,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      SinerGoAppEmblem(height: 62, animated: true),
                      BrandLogosRow(height: 28, darkBackground: true),
                    ],
                  ),
                  const SizedBox(height: 24),
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      AnimatedPulseDot(
                        color: vm.isDbConnected
                            ? const Color(0xFF22C55E)
                            : AppConstants.goldBright,
                      ),
                      const SizedBox(width: 8),
                      const Flexible(
                        child: Text(
                          'SinerGo Digital Presensi',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            color: AppConstants.goldBright,
                            fontSize: 13,
                            fontWeight: FontWeight.w700,
                            letterSpacing: 0.7,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  const Text(
                    'Absensi Karyawan & Kepala Cabang\nBank Mandiri Taspen KCP Cibinong',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 26,
                      fontWeight: FontWeight.w800,
                      height: 1.25,
                    ),
                  ),
                  const SizedBox(height: 14),
                  Text(
                    'Aplikasi Flutter terhubung langsung ke MySQL (${AppConstants.dbName}) & phpMyAdmin Laragon. Mendukung check-in/out GPS, lembur, cuti, izin harian, pengumuman cabang, dan laporan PDF.',
                    style: TextStyle(
                      color: Colors.white.withValues(alpha: 0.84),
                      fontSize: 14,
                      height: 1.6,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 20),
              Wrap(
                spacing: 10,
                runSpacing: 10,
                children: [
                  _HeroMetric(
                    title: '${vm.totalAccounts} Akun',
                    subtitle: 'Data dari users',
                    animateNumber: vm.totalAccounts,
                    suffix: ' Akun',
                  ),
                  _HeroMetric(
                    title: '${vm.totalAttendance} Log',
                    subtitle: 'Data dari attendance',
                    animateNumber: vm.totalAttendance,
                    suffix: ' Log',
                  ),
                  _HeroMetric(
                    title: vm.isDbConnected ? 'Online' : 'Offline',
                    subtitle: AppConstants.dbName,
                    showPulse: vm.isDbConnected,
                  ),
                ],
              ),
            ],
          ),
        );

        final formCard = Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 460),
            child: Card(
              margin: const EdgeInsets.all(20),
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    if (!isWide) ...[
                      const Center(
                        child: Wrap(
                          spacing: 8,
                          runSpacing: 8,
                          alignment: WrapAlignment.center,
                          crossAxisAlignment: WrapCrossAlignment.center,
                          children: [
                            SinerGoAppEmblem(height: 46, animated: true),
                            BrandLogosRow(height: 24),
                          ],
                        ),
                      ),
                      const SizedBox(height: 14),
                    ],
                    Wrap(
                      alignment: WrapAlignment.spaceBetween,
                      crossAxisAlignment: WrapCrossAlignment.center,
                      spacing: 8,
                      runSpacing: 8,
                      children: [
                        Text(
                          _isRegisterMode
                              ? 'Daftar Akun Pegawai Baru'
                              : 'Masuk ke SinerGo',
                          style: const TextStyle(
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                            color: AppConstants.navyPrimary,
                          ),
                        ),
                        DbStatusChip(
                          connected: vm.isDbConnected,
                          dbName: vm.dbName,
                          onTap: _showServerConfigDialog,
                        ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      _isRegisterMode
                          ? 'Akun tersimpan ke tabel users (${AppConstants.dbName})'
                          : 'Gunakan Email, NIP, atau Username terdaftar di KCP Cibinong.',
                      style: const TextStyle(fontSize: 12, color: AppConstants.textMuted),
                    ),
                    const SizedBox(height: 16),
                    if (vm.errorMessage != null) ...[
                      Container(
                        padding: const EdgeInsets.all(12),
                        decoration: BoxDecoration(
                          color: AppConstants.dangerBg,
                          borderRadius: BorderRadius.circular(10),
                          border: Border.all(
                            color: AppConstants.dangerFg.withValues(alpha: 0.35),
                          ),
                        ),
                        child: Text(
                          vm.errorMessage!,
                          style: const TextStyle(
                            color: AppConstants.dangerFg,
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                    ],
                    AnimatedSwitcher(
                      duration: const Duration(milliseconds: 280),
                      switchInCurve: Curves.easeOutCubic,
                      switchOutCurve: Curves.easeInCubic,
                      child: !_isRegisterMode
                          ? Form(
                              key: _loginFormKey,
                              child: Column(
                                key: const ValueKey('login-form'),
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  TextFormField(
                                    controller: _identifierCtrl,
                                    decoration: const InputDecoration(
                                      labelText: 'Email, NIP, atau Username',
                                      prefixIcon: Icon(Icons.person_outline_rounded),
                                    ),
                                    validator: (v) =>
                                        (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null,
                                  ),
                                  const SizedBox(height: 12),
                                  TextFormField(
                                    controller: _passwordCtrl,
                                    obscureText: _obscurePassword,
                                    decoration: InputDecoration(
                                      labelText: 'Kata Sandi',
                                      prefixIcon: const Icon(Icons.lock_outline_rounded),
                                      suffixIcon: IconButton(
                                        onPressed: () => setState(
                                          () => _obscurePassword = !_obscurePassword,
                                        ),
                                        icon: Icon(
                                          _obscurePassword
                                              ? Icons.visibility_outlined
                                              : Icons.visibility_off_outlined,
                                        ),
                                      ),
                                    ),
                                    validator: (v) =>
                                        (v == null || v.isEmpty) ? 'Kata sandi wajib diisi' : null,
                                    onFieldSubmitted: (_) => _submitLogin(vm),
                                  ),
                                  const SizedBox(height: 16),
                                  AnimatedPressButton(
                                    isLoading: vm.isBusy,
                                    onPressed: vm.isBusy ? null : () => _submitLogin(vm),
                                    backgroundColor: AppConstants.navyBlue,
                                    foregroundColor: Colors.white,
                                    disabledBackgroundColor: AppConstants.navyLight,
                                    disabledForegroundColor: Colors.white70,
                                    icon: const Icon(Icons.login_rounded),
                                    label: const Text('Masuk Sekarang'),
                                  ),
                                ],
                              ),
                            )
                          : Form(
                              key: _regFormKey,
                              child: Column(
                                key: const ValueKey('reg-form'),
                                crossAxisAlignment: CrossAxisAlignment.stretch,
                                children: [
                                  TextFormField(
                                    controller: _regNameCtrl,
                                    decoration: const InputDecoration(labelText: 'Nama Lengkap'),
                                    validator: (v) =>
                                        (v == null || v.trim().isEmpty) ? 'Wajib diisi' : null,
                                  ),
                                  const SizedBox(height: 10),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: TextFormField(
                                          controller: _regNipCtrl,
                                          decoration:
                                              const InputDecoration(labelText: 'NIP (opsional)'),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: TextFormField(
                                          controller: _regUsernameCtrl,
                                          decoration:
                                              const InputDecoration(labelText: 'Username'),
                                          validator: (v) =>
                                              (v == null || v.trim().isEmpty) ? 'Wajib' : null,
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  TextFormField(
                                    controller: _regEmailCtrl,
                                    keyboardType: TextInputType.emailAddress,
                                    decoration: const InputDecoration(labelText: 'Email Aktif'),
                                    validator: (v) =>
                                        (v == null || !v.contains('@')) ? 'Email tidak valid' : null,
                                  ),
                                  const SizedBox(height: 10),
                                  Row(
                                    children: [
                                      Expanded(
                                        child: TextFormField(
                                          controller: _regPhoneCtrl,
                                          keyboardType: TextInputType.phone,
                                          decoration:
                                              const InputDecoration(labelText: 'No. WhatsApp'),
                                        ),
                                      ),
                                      const SizedBox(width: 10),
                                      Expanded(
                                        child: TextFormField(
                                          controller: _regJobCtrl,
                                          decoration: const InputDecoration(labelText: 'Jabatan'),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 10),
                                  TextFormField(
                                    controller: _regDomicileCtrl,
                                    decoration: const InputDecoration(labelText: 'Domisili'),
                                  ),
                                  const SizedBox(height: 10),
                                  TextFormField(
                                    controller: _regPasswordCtrl,
                                    obscureText: true,
                                    decoration: const InputDecoration(
                                      labelText: 'Kata Sandi (min. 6 karakter)',
                                    ),
                                    validator: (v) => (v == null || v.length < 6)
                                        ? 'Minimal 6 karakter'
                                        : null,
                                  ),
                                  const SizedBox(height: 14),
                                  AnimatedPressButton(
                                    isLoading: vm.isBusy,
                                    onPressed: vm.isBusy ? null : () => _submitRegister(vm),
                                    backgroundColor: AppConstants.navyBlue,
                                    foregroundColor: Colors.white,
                                    disabledBackgroundColor: AppConstants.navyLight,
                                    disabledForegroundColor: Colors.white70,
                                    icon: const Icon(Icons.person_add_alt_1_rounded),
                                    label: const Text('Daftar & Masuk'),
                                  ),
                                ],
                              ),
                            ),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Expanded(
                          child: Align(
                            alignment: Alignment.centerLeft,
                            child: TextButton(
                              onPressed: vm.isBusy
                                  ? null
                                  : () => setState(() => _isRegisterMode = !_isRegisterMode),
                              child: Text(
                                _isRegisterMode
                                    ? 'Sudah punya akun? Masuk'
                                    : 'Pegawai baru? Daftar akun',
                              ),
                            ),
                          ),
                        ),
                        IconButton(
                          tooltip: 'Atur URL Server & Cek Koneksi MySQL',
                          onPressed: _showServerConfigDialog,
                          icon: const Icon(Icons.settings_ethernet_rounded),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
            ),
          ),
        );

        return Scaffold(
          body: SafeArea(
            child: isWide
                ? Row(
                    children: [
                      Expanded(
                        flex: 5,
                        child: AnimatedEntrance(child: brandPanel),
                      ),
                      Expanded(
                        flex: 6,
                        child: SingleChildScrollView(
                          child: AnimatedEntrance(
                            delay: const Duration(milliseconds: 90),
                            child: formCard,
                          ),
                        ),
                      ),
                    ],
                  )
                : SingleChildScrollView(
                    child: Column(
                      children: [
                        AnimatedEntrance(child: brandPanel),
                        AnimatedEntrance(
                          delay: const Duration(milliseconds: 90),
                          child: formCard,
                        ),
                      ],
                    ),
                  ),
          ),
        );
      },
    );
  }

  Future<void> _submitLogin(AuthViewModel vm) async {
    if (!(_loginFormKey.currentState?.validate() ?? false)) return;
    await vm.login(_identifierCtrl.text, _passwordCtrl.text);
  }

  Future<void> _submitRegister(AuthViewModel vm) async {
    if (!(_regFormKey.currentState?.validate() ?? false)) return;
    await vm.register(
      fullName: _regNameCtrl.text,
      nip: _regNipCtrl.text,
      username: _regUsernameCtrl.text,
      email: _regEmailCtrl.text,
      phone: _regPhoneCtrl.text,
      specialization: _regJobCtrl.text,
      domicile: _regDomicileCtrl.text,
      password: _regPasswordCtrl.text,
    );
  }
}

class _HeroMetric extends StatelessWidget {
  final String title;
  final String subtitle;
  final int? animateNumber;
  final String suffix;
  final bool showPulse;

  const _HeroMetric({
    required this.title,
    required this.subtitle,
    this.animateNumber,
    this.suffix = '',
    this.showPulse = false,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.12),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (showPulse) ...[
                const AnimatedPulseDot(size: 7),
                const SizedBox(width: 6),
              ],
              if (animateNumber != null)
                TweenAnimationBuilder<int>(
                  tween: IntTween(begin: 0, end: animateNumber!),
                  duration: const Duration(milliseconds: 520),
                  curve: Curves.easeOutCubic,
                  builder: (_, val, _) => Text(
                    '$val$suffix',
                    style: const TextStyle(
                      color: AppConstants.goldBright,
                      fontWeight: FontWeight.w800,
                      fontSize: 15,
                    ),
                  ),
                )
              else
                Text(
                  title,
                  style: const TextStyle(
                    color: AppConstants.goldBright,
                    fontWeight: FontWeight.w800,
                    fontSize: 15,
                  ),
                ),
            ],
          ),
          Text(
            subtitle,
            style: TextStyle(
              color: Colors.white.withValues(alpha: 0.8),
              fontSize: 11,
            ),
          ),
        ],
      ),
    );
  }
}
