import 'package:flutter/material.dart';
import '../core/storage/preferences_service.dart';
import '../models/user_model.dart';
import '../repositories/auth_repository.dart';

class AuthProvider extends ChangeNotifier {
  final AuthRepository _repo;
  final PreferencesService _prefs;

  UserModel? _user;
  bool _initialized = false;
  bool _loading = false;
  String? _error;

  AuthProvider(this._repo, this._prefs);

  UserModel? get user => _user;
  bool get isInitialized => _initialized;
  bool get isAuthenticated => _user != null;
  bool get isLoading => _loading;
  String? get error => _error;
  String? get rememberedEmail => _prefs.rememberedEmail;

  Future<void> checkSession() async {
    try {
      if (await _repo.hasToken()) {
        _user = await _repo.me();
      }
    } catch (_) {
      _user = null;
    } finally {
      _initialized = true;
      notifyListeners();
    }
  }

  Future<bool> login({
    required String login,
    required String password,
    bool rememberMe = true,
  }) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      final (user, _) = await _repo.login(login: login, password: password);
      _user = user;
      await _prefs.setRememberedEmail(rememberMe ? login : null);
      return true;
    } catch (e) {
      _error = e.toString();
      return false;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<bool> register({
    required String name,
    required String email,
    required String phone,
    required String password,
    required String passwordConfirmation,
    required String role,
    String? gender,
    String? dateOfBirth,
    String? city,
    int? specializationId,
    String? qualifications,
    String? licenseNumber,
    int? experienceYears,
    double? consultationFee,
  }) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      final (user, _) = await _repo.register(
        name: name,
        email: email,
        phone: phone,
        password: password,
        passwordConfirmation: passwordConfirmation,
        role: role,
        gender: gender,
        dateOfBirth: dateOfBirth,
        city: city,
        specializationId: specializationId,
        qualifications: qualifications,
        licenseNumber: licenseNumber,
        experienceYears: experienceYears,
        consultationFee: consultationFee,
      );
      _user = user;
      return true;
    } catch (e) {
      _error = e.toString();
      return false;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> refreshUser() async {
    try {
      _user = await _repo.me();
      notifyListeners();
    } catch (_) {}
  }

  Future<bool> updateProfile(Map<String, dynamic> payload) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _user = await _repo.updateProfile(payload);
      return true;
    } catch (e) {
      _error = e.toString();
      return false;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<String?> forgotPassword(String email) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      return await _repo.forgotPassword(email);
    } catch (e) {
      _error = e.toString();
      return null;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<bool> changePassword({
    required String currentPassword,
    required String password,
    required String passwordConfirmation,
  }) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      await _repo.changePassword(
        currentPassword: currentPassword,
        password: password,
        passwordConfirmation: passwordConfirmation,
      );
      return true;
    } catch (e) {
      _error = e.toString();
      return false;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> logout() async {
    await _repo.logout();
    _user = null;
    _error = null;
    notifyListeners();
  }

  void clearError() {
    _error = null;
    notifyListeners();
  }
}
