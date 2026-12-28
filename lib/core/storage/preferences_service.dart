import 'package:shared_preferences/shared_preferences.dart';

class PreferencesService {
  static const String _themeKey = 'theme_mode';
  static const String _localeKey = 'locale_code';
  static const String _rememberedEmailKey = 'remembered_email';
  static const String _notificationsEnabledKey = 'notifications_enabled';
  static const String _apiBaseUrlKey = 'api_base_url_override';

  final SharedPreferences _prefs;

  PreferencesService(this._prefs);

  static Future<PreferencesService> init() async {
    final prefs = await SharedPreferences.getInstance();
    return PreferencesService(prefs);
  }

  String get themeMode => _prefs.getString(_themeKey) ?? 'system';
  Future<void> setThemeMode(String mode) => _prefs.setString(_themeKey, mode);

  String get localeCode => _prefs.getString(_localeKey) ?? 'en';
  Future<void> setLocaleCode(String code) => _prefs.setString(_localeKey, code);

  String? get rememberedEmail => _prefs.getString(_rememberedEmailKey);
  Future<void> setRememberedEmail(String? email) async {
    if (email == null || email.isEmpty) {
      await _prefs.remove(_rememberedEmailKey);
    } else {
      await _prefs.setString(_rememberedEmailKey, email);
    }
  }

  bool get notificationsEnabled => _prefs.getBool(_notificationsEnabledKey) ?? true;
  Future<void> setNotificationsEnabled(bool enabled) =>
      _prefs.setBool(_notificationsEnabledKey, enabled);

  String? get apiBaseUrlOverride => _prefs.getString(_apiBaseUrlKey);
  Future<void> setApiBaseUrlOverride(String? url) async {
    if (url == null || url.trim().isEmpty) {
      await _prefs.remove(_apiBaseUrlKey);
    } else {
      await _prefs.setString(_apiBaseUrlKey, url.trim());
    }
  }
}
