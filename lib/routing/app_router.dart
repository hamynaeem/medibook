import 'package:go_router/go_router.dart';
import '../features/appointments/book_appointment_screen.dart';
import '../features/auth/forgot_password_screen.dart';
import '../features/auth/login_screen.dart';
import '../features/auth/register_screen.dart';
import '../features/doctor_dashboard/doctor_shell.dart';
import '../features/doctors/doctor_detail_screen.dart';
import '../features/home/patient_shell.dart';
import '../models/doctor_model.dart';
import '../providers/auth_provider.dart';

GoRouter buildAppRouter(AuthProvider authProvider) {
  return GoRouter(
    initialLocation: '/login',
    refreshListenable: authProvider,
    redirect: (context, state) {
      if (!authProvider.isInitialized) return null;

      final loggedIn = authProvider.isAuthenticated;
      final loc = state.matchedLocation;
      final isAuthRoute = loc == '/login' || loc == '/register' || loc == '/forgot-password';

      if (!loggedIn && !isAuthRoute) return '/login';
      if (loggedIn && isAuthRoute) {
        return authProvider.user!.isDoctor ? '/doctor' : '/home';
      }
      return null;
    },
    routes: [
      GoRoute(path: '/login', builder: (_, __) => const LoginScreen()),
      GoRoute(path: '/register', builder: (_, __) => const RegisterScreen()),
      GoRoute(path: '/forgot-password', builder: (_, __) => const ForgotPasswordScreen()),
      GoRoute(path: '/home', builder: (_, __) => const PatientShell()),
      GoRoute(path: '/doctor', builder: (_, __) => const DoctorShell()),
      GoRoute(
        path: '/doctor-detail/:id',
        builder: (_, state) => DoctorDetailScreen(
          doctorId: int.tryParse(state.pathParameters['id'] ?? '0') ?? 0,
        ),
      ),
      GoRoute(
        path: '/book/:id',
        builder: (_, state) => BookAppointmentScreen(
          doctorId: int.tryParse(state.pathParameters['id'] ?? '0') ?? 0,
          initialDoctor: state.extra is DoctorModel ? state.extra as DoctorModel : null,
        ),
      ),
    ],
  );
}
