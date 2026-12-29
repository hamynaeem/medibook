class ApiConstants {
  ApiConstants._();

  /// Override at build/run time with:
  /// flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1        (Emulator)
  /// flutter run --dart-define=API_BASE_URL=http://192.168.18.55:8000/api/v1   (Physical Phone)
  /// flutter build apk --release --dart-define=API_BASE_URL=https://api.medibook.app/api/v1
  static const String defaultBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://192.168.18.55:8000/api/v1',
  );

  static const Duration connectTimeout = Duration(seconds: 15);
  static const Duration receiveTimeout = Duration(seconds: 20);

  // Auth
  static const String register = '/register';
  static const String login = '/login';
  static const String logout = '/logout';
  static const String forgotPassword = '/forgot-password';
  static const String resetPassword = '/reset-password';
  static const String me = '/me';
  static const String profile = '/profile';
  static const String changePassword = '/change-password';

  // Public Discovery
  static const String doctors = '/doctors';
  static const String specializations = '/specializations';
  static const String clinics = '/clinics';
  static const String articles = '/articles';

  // Patient Appointments & Favorites
  static const String appointments = '/appointments';
  static const String favorites = '/favorites';
  static const String notifications = '/notifications';

  // Doctor
  static const String doctorDashboard = '/doctor/dashboard';
  static const String doctorAppointments = '/doctor/appointments';
  static const String doctorSchedules = '/doctor/schedules';
  static const String doctorProfile = '/doctor/profile';
  static const String doctorPatients = '/doctor/patients';
  static const String doctorExceptions = '/doctor/exceptions';
}
