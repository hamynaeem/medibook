import '../core/constants/api_constants.dart';
import '../core/network/api_client.dart';
import '../models/appointment_model.dart';
import '../models/doctor_model.dart';

class DoctorRepository {
  final ApiClient _api;

  DoctorRepository(this._api);

  Future<List<DoctorModel>> getDoctors({
    String? search,
    int? specializationId,
    int? clinicId,
    String? city,
    double? maxFee,
    double? minRating,
    String? sort,
    int page = 1,
    int perPage = 20,
  }) async {
    final res = await _api.get(
      ApiConstants.doctors,
      queryParameters: {
        if (search != null && search.trim().isNotEmpty) 'search': search.trim(),
        'specialization_id': ?specializationId,
        'clinic_id': ?clinicId,
        if (city != null && city.trim().isNotEmpty) 'city': city.trim(),
        'max_fee': ?maxFee,
        'min_rating': ?minRating,
        if (sort != null && sort.isNotEmpty) 'sort': sort,
        'page': page,
        'per_page': perPage,
      },
    );
    final list =
        (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(DoctorModel.fromJson)
        .toList();
  }

  Future<DoctorModel> getDoctorDetail(int id) async {
    final res = await _api.get('${ApiConstants.doctors}/$id');
    final data =
        (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return DoctorModel.fromJson(data);
  }

  Future<List<ReviewModel>> getDoctorReviews(int id) async {
    final res = await _api.get('${ApiConstants.doctors}/$id/reviews');
    final list =
        (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(ReviewModel.fromJson)
        .toList();
  }

  Future<List<SpecializationModel>> getSpecializations() async {
    final res = await _api.get(ApiConstants.specializations);
    final list =
        (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(SpecializationModel.fromJson)
        .toList();
  }

  Future<List<ClinicModel>> getClinics() async {
    final res = await _api.get(ApiConstants.clinics);
    final list =
        (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(ClinicModel.fromJson)
        .toList();
  }

  Future<List<HealthArticleModel>> getArticles() async {
    final res = await _api.get(ApiConstants.articles);
    final list =
        (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(HealthArticleModel.fromJson)
        .toList();
  }

  Future<List<AvailabilitySlot>> getAvailability({
    required int doctorId,
    required int clinicId,
    required String date,
  }) async {
    final res = await _api.get(
      '${ApiConstants.doctors}/$doctorId/availability',
      queryParameters: {'clinic_id': clinicId, 'date': date},
    );
    final list =
        (res.data as Map<String, dynamic>)['slots'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(AvailabilitySlot.fromJson)
        .toList();
  }

  Future<List<DoctorModel>> getFavorites() async {
    final res = await _api.get(ApiConstants.favorites);
    final list =
        (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(DoctorModel.fromJson)
        .toList();
  }

  Future<bool> toggleFavorite(int doctorId) async {
    final res = await _api.post('${ApiConstants.favorites}/$doctorId/toggle');
    return (res.data as Map<String, dynamic>)['is_favorite'] == true;
  }
}
