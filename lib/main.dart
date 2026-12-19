import 'package:flutter/material.dart';
import 'core/constants/app_constants.dart';
import 'core/theme/app_theme.dart';
import 'data/repositories/attendance_repository.dart';
import 'data/services/api_service.dart';
import 'data/services/camera_service.dart';
import 'data/services/local_storage_service.dart';
import 'data/services/location_service.dart';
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
          if (authViewModel.isInitializing) {
            return const _SplashLoadingView();
          }

          final user = authViewModel.currentUser;
          if (user == null) {
            return LoginScreen(viewModel: authViewModel);
          }

          if (user.isAdminOrSupervisor) {
            final adminVm = AdminViewModel(
              repository: repository,
              currentUser: user,
            );
            return AdminShell(
              viewModel: adminVm,
              authViewModel: authViewModel,
            );
          }

          final empVm = EmployeeViewModel(
            repository: repository,
            locationService: LocationService(),
            cameraService: CameraService(),
            currentUser: user,
          );
          return EmployeeShell(
            viewModel: empVm,
            authViewModel: authViewModel,
          );
        },
      ),
    );
  }
}

class _SplashLoadingView extends StatelessWidget {
  const _SplashLoadingView();

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppConstants.navyPrimary,
      body: Center(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Image.asset(
              'assets/icons/app-icon-192.png',
              width: 84,
              height: 84,
              errorBuilder: (_, _, _) => const Icon(
                Icons.account_balance_rounded,
                size: 64,
                color: AppConstants.goldBright,
              ),
            ),
            const SizedBox(height: 18),
            const Text(
              'SinerGo — Bank Mandiri Taspen',
              style: TextStyle(
                color: Colors.white,
                fontWeight: FontWeight.w800,
                fontSize: 18,
              ),
            ),
            const SizedBox(height: 8),
            const Text(
              'Menghubungkan ke MySQL Laragon...',
              style: TextStyle(color: AppConstants.goldBright, fontSize: 12),
            ),
            const SizedBox(height: 18),
            const SizedBox(
              width: 140,
              child: LinearProgressIndicator(
                color: AppConstants.goldBright,
                backgroundColor: Colors.white24,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
