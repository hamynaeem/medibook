import 'package:flutter/material.dart';
import '../core/constants/api_constants.dart';
import '../core/network/api_client.dart';
import '../core/storage/preferences_service.dart';

class AppSettingsProvider extends ChangeNotifier {
  final PreferencesService _prefs;
  final ApiClient _apiClient;

  late ThemeMode _themeMode;
  late Locale _locale;
  late bool _notificationsEnabled;
  late String _apiBaseUrl;

  AppSettingsProvider(this._prefs, this._apiClient) {
    _themeMode = _parseThemeMode(_prefs.themeMode);
    _locale = Locale(_prefs.localeCode);
    _notificationsEnabled = _prefs.notificationsEnabled;
    _apiBaseUrl = _prefs.apiBaseUrlOverride ?? ApiConstants.defaultBaseUrl;
    _apiClient.updateBaseUrl(_apiBaseUrl);
  }

  ThemeMode get themeMode => _themeMode;
  Locale get locale => _locale;
  bool get notificationsEnabled => _notificationsEnabled;
  String get apiBaseUrl => _apiBaseUrl;
  bool get isDarkMode => _themeMode == ThemeMode.dark;

  ThemeMode _parseThemeMode(String mode) {
    switch (mode) {
      case 'dark':
        return ThemeMode.dark;
      case 'light':
        return ThemeMode.light;
      default:
        return ThemeMode.light;
    }
  }

  Future<void> toggleDarkMode(bool dark) async {
    _themeMode = dark ? ThemeMode.dark : ThemeMode.light;
    await _prefs.setThemeMode(dark ? 'dark' : 'light');
    notifyListeners();
  }

  Future<void> setLocale(String languageCode) async {
    _locale = Locale(languageCode);
    await _prefs.setLocaleCode(languageCode);
    notifyListeners();
  }

  Future<void> setNotificationsEnabled(bool enabled) async {
    _notificationsEnabled = enabled;
    await _prefs.setNotificationsEnabled(enabled);
    notifyListeners();
  }

  Future<void> setApiBaseUrl(String url) async {
    final normalized = url.trim().replaceAll(RegExp(r'/+$'), '');
    _apiBaseUrl = normalized.isEmpty ? ApiConstants.defaultBaseUrl : normalized;
    _apiClient.updateBaseUrl(_apiBaseUrl);
    await _prefs.setApiBaseUrlOverride(normalized.isEmpty ? null : _apiBaseUrl);
    notifyListeners();
  }
}
