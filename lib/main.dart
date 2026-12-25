import 'package:flutter/material.dart';
import 'core/constants/app_constants.dart';
import 'core/theme/app_theme.dart';
import 'data/repositories/attendance_repository.dart';
import 'data/services/api_service.dart';
import 'data/services/camera_service.dart';
import 'data/services/local_storage_service.dart';
import 'data/services/location_service.dart';
import 'ui/core/widgets/animated_widgets.dart';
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
            duration: const Duration(milliseconds: 350),
            switchInCurve: Curves.easeOutCubic,
            switchOutCurve: Curves.easeInCubic,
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
        child: const Center(
          child: Padding(
            padding: EdgeInsets.all(24),
            child: SpinningSinerGoLoader(
              title: 'SinerGo — Bank Mandiri Taspen',
              subtitle: 'Menghubungkan ke database MySQL Laragon...',
              size: 118,
              darkBackground: true,
            ),
          ),
        ),
      ),
    );
  }
}
