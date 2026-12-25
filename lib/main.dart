import 'package:flutter/material.dart';
import 'core/constants/app_constants.dart';
import 'core/theme/app_theme.dart';
import 'data/repositories/attendance_repository.dart';
import 'data/services/api_service.dart';
import 'data/services/camera_service.dart';
import 'data/services/local_storage_service.dart';
import 'data/services/location_service.dart';
import 'ui/core/widgets/animated_widgets.dart';
import 'ui/core/widgets/sinergo_widgets.dart';
import 'ui/features/admin/view_models/admin_view_model.dart';
import 'ui/features/admin/views/admin_shell.dart';
import 'ui/features/auth/view_models/auth_view_model.dart';
import 'ui/features/auth/views/login_screen.dart';
import 'ui/features/employee/view_models/employee_view_model.dart';
import 'ui/features/employee/views/employee_shell.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();

  final repository = AttendanceRepository(
    apiService: ApiService(),
    storageService: LocalStorageService(),
  );
  final authViewModel = AuthViewModel(repository: repository)..initialize();

  runApp(
    SinerGoApp(
      repository: repository,
      authViewModel: authViewModel,
    ),
  );
}

class SinerGoApp extends StatelessWidget {
  const SinerGoApp({
    super.key,
    required this.repository,
    required this.authViewModel,
  });

  final AttendanceRepository repository;
  final AuthViewModel authViewModel;

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      debugShowCheckedModeBanner: false,
      title: AppConstants.appTitle,
      theme: AppTheme.light(),
      home: ListenableBuilder(
        listenable: authViewModel,
        builder: (context, _) {
          late final Widget child;
          if (authViewModel.isInitializing) {
            child = const _SplashLoadingView(key: ValueKey('splash'));
          } else {
            final user = authViewModel.currentUser;
            if (user == null) {
              child = LoginScreen(
                key: const ValueKey('login'),
                viewModel: authViewModel,
              );
            } else if (user.isAdminOrSupervisor) {
              final adminVm = AdminViewModel(
                repository: repository,
                currentUser: user,
              );
              child = AdminShell(
                key: ValueKey('admin-${user.id}'),
                viewModel: adminVm,
                authViewModel: authViewModel,
              );
            } else {
              final empVm = EmployeeViewModel(
                repository: repository,
                locationService: LocationService(),
                cameraService: CameraService(),
                currentUser: user,
              );
              child = EmployeeShell(
                key: ValueKey('emp-${user.id}'),
                viewModel: empVm,
                authViewModel: authViewModel,
              );
            }
          }

          return AnimatedSwitcher(
            duration: const Duration(milliseconds: 380),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
            transitionBuilder: (widget, animation) {
              return FadeTransition(
                opacity: animation,
                child: ScaleTransition(
                  scale: Tween<double>(begin: 0.97, end: 1.0).animate(animation),
                  child: widget,
                ),
              );
            },
            child: child,
          );
        },
      ),
    );
  }
}

class _SplashLoadingView extends StatelessWidget {
  const _SplashLoadingView({super.key});

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Container(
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
        child: Center(
          child: Padding(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 400),
              child: AnimatedEntrance(
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 28,
                    vertical: 30,
                  ),
                  decoration: BoxDecoration(
                    borderRadius: BorderRadius.circular(28),
                    color: Colors.white.withValues(alpha: 0.08),
                    border: Border.all(
                      color: Colors.white.withValues(alpha: 0.18),
                    ),
                    boxShadow: [
                      BoxShadow(
                        color: Colors.black.withValues(alpha: 0.36),
                        blurRadius: 34,
                        offset: const Offset(0, 14),
                      ),
                    ],
                  ),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const SinerGoAppEmblem(height: 84, animated: true),
                      const SizedBox(height: 14),
                      const BrandLogosRow(height: 22, darkBackground: true),
                      const SizedBox(height: 20),
                      const SpinningSinerGoLoader(
                        title: 'SinerGo Digital Presensi',
                        subtitle: 'Menghubungkan ke database MySQL Laragon...',
                        size: 98,
                        darkBackground: true,
                      ),
                      const SizedBox(height: 18),
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 5,
                        ),
                        decoration: BoxDecoration(
                          borderRadius: BorderRadius.circular(999),
                          color: Colors.white.withValues(alpha: 0.1),
                          border: Border.all(
                            color: AppConstants.goldBright.withValues(alpha: 0.32),
                          ),
                        ),
                        child: const Text(
                          'Bank Mandiri Taspen • KCP Cibinong',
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
              ),
            ),
          ),
        ),
      ),
    );
  }
}
