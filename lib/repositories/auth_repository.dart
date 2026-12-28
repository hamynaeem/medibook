import '../core/constants/api_constants.dart';
import '../core/network/api_client.dart';
import '../core/storage/secure_storage.dart';
import '../models/user_model.dart';

class AuthRepository {
  final ApiClient _api;
  final SecureStorageService _storage;

  AuthRepository(this._api, this._storage);

  Future<(UserModel, String)> login({
    required String login,
    required String password,
  }) async {
    final res = await _api.post(ApiConstants.login, data: {
      'login': login,
      'password': password,
    });
    final data = res.data as Map<String, dynamic>;
    final token = data['token']?.toString() ?? '';
    await _storage.saveToken(token);
    final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
    return (user, token);
  }

  Future<(UserModel, String)> register({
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
    final payload = <String, dynamic>{
      'name': name,
      'email': email,
      'phone': phone,
      'password': password,
      'password_confirmation': passwordConfirmation,
      'role': role,
      if (gender != null && gender.isNotEmpty) 'gender': gender,
      if (dateOfBirth != null && dateOfBirth.isNotEmpty) 'date_of_birth': dateOfBirth,
      if (city != null && city.isNotEmpty) 'city': city,
      if (specializationId != null) 'specialization_id': specializationId,
      if (qualifications != null && qualifications.isNotEmpty) 'qualifications': qualifications,
      if (licenseNumber != null && licenseNumber.isNotEmpty) 'license_number': licenseNumber,
      if (experienceYears != null) 'experience_years': experienceYears,
      if (consultationFee != null) 'consultation_fee': consultationFee,
    };
    final res = await _api.post(ApiConstants.register, data: payload);
    final data = res.data as Map<String, dynamic>;
    final token = data['token']?.toString() ?? '';
    await _storage.saveToken(token);
    final user = UserModel.fromJson(data['user'] as Map<String, dynamic>);
    return (user, token);
  }

  Future<UserModel> me() async {
    final res = await _api.get(ApiConstants.me);
    final data = res.data as Map<String, dynamic>;
    return UserModel.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<UserModel> updateProfile(Map<String, dynamic> payload) async {
    final res = await _api.put(ApiConstants.profile, data: payload);
    final data = res.data as Map<String, dynamic>;
    return UserModel.fromJson(data['user'] as Map<String, dynamic>);
  }

  Future<void> changePassword({
    required String currentPassword,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _api.put(ApiConstants.changePassword, data: {
      'current_password': currentPassword,
      'password': password,
      'password_confirmation': passwordConfirmation,
    });
  }

  Future<String> forgotPassword(String email) async {
    final res = await _api.post(ApiConstants.forgotPassword, data: {'email': email});
    return (res.data as Map<String, dynamic>)['message']?.toString() ??
        'If the email exists, a reset link has been sent.';
  }

  Future<void> logout() async {
    try {
      await _api.post(ApiConstants.logout);
    } catch (_) {
      // Ignore network errors when signing out locally
    } finally {
      await _storage.deleteToken();
    }
  }

  Future<bool> hasToken() async {
    final token = await _storage.getToken();
    return token != null && token.isNotEmpty;
  }
}
