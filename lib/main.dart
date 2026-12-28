import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:go_router/go_router.dart';
import 'package:provider/provider.dart';
import 'core/localization/app_localizations.dart';
import 'core/network/api_client.dart';
import 'core/storage/preferences_service.dart';
import 'core/storage/secure_storage.dart';
import 'core/theme/app_theme.dart';
import 'providers/app_settings_provider.dart';
import 'providers/appointment_provider.dart';
import 'providers/auth_provider.dart';
import 'providers/doctor_provider.dart';
import 'repositories/appointment_repository.dart';
import 'repositories/auth_repository.dart';
import 'repositories/doctor_repository.dart';
import 'routing/app_router.dart';
import 'services/notification_service.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final prefs = await PreferencesService.init();
  final secureStorage = SecureStorageService();
  final apiClient = ApiClient(
    secureStorage: secureStorage,
    baseUrl: prefs.apiBaseUrlOverride,
  );
  final notificationService = LocalNotificationService();
  await notificationService.init();

  runApp(
    MediBookApp(
      prefs: prefs,
      secureStorage: secureStorage,
      apiClient: apiClient,
      notificationService: notificationService,
    ),
  );
}

class MediBookApp extends StatefulWidget {
  final PreferencesService prefs;
  final SecureStorageService secureStorage;
  final ApiClient apiClient;
  final LocalNotificationService notificationService;

  const MediBookApp({
    super.key,
    required this.prefs,
    required this.secureStorage,
    required this.apiClient,
    required this.notificationService,
  });

  @override
  State<MediBookApp> createState() => _MediBookAppState();
}

class _MediBookAppState extends State<MediBookApp> {
  late final AppSettingsProvider _settingsProvider;
  late final AuthProvider _authProvider;
  late final DoctorProvider _doctorProvider;
  late final AppointmentProvider _appointmentProvider;
  late final GoRouter _router;

  @override
  void initState() {
    super.initState();
    _settingsProvider = AppSettingsProvider(widget.prefs, widget.apiClient);
    _authProvider = AuthProvider(
      AuthRepository(widget.apiClient, widget.secureStorage),
      widget.prefs,
    );
    _doctorProvider = DoctorProvider(DoctorRepository(widget.apiClient));
    _appointmentProvider = AppointmentProvider(
      AppointmentRepository(widget.apiClient),
      widget.notificationService,
    );
    _router = buildAppRouter(_authProvider);
    _authProvider.checkSession();
  }

  @override
  Widget build(BuildContext context) {
    return MultiProvider(
      providers: [
        ChangeNotifierProvider.value(value: _settingsProvider),
        ChangeNotifierProvider.value(value: _authProvider),
        ChangeNotifierProvider.value(value: _doctorProvider),
        ChangeNotifierProvider.value(value: _appointmentProvider),
      ],
      child: Consumer<AppSettingsProvider>(
        builder: (context, settings, _) {
          return MaterialApp.router(
            title: 'MediBook',
            debugShowCheckedModeBanner: false,
            theme: AppTheme.lightTheme,
            darkTheme: AppTheme.darkTheme,
            themeMode: settings.themeMode,
            locale: settings.locale,
            supportedLocales: AppLocalizations.supportedLocales,
            localizationsDelegates: const [
              AppLocalizations.delegate,
              GlobalMaterialLocalizations.delegate,
              GlobalWidgetsLocalizations.delegate,
              GlobalCupertinoLocalizations.delegate,
            ],
            routerConfig: _router,
          );
        },
      ),
    );
  }
}
