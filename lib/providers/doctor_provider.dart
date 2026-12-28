import 'package:flutter/material.dart';
import '../models/appointment_model.dart';
import '../models/doctor_model.dart';
import '../repositories/doctor_repository.dart';

class DoctorProvider extends ChangeNotifier {
  final DoctorRepository _repo;

  List<DoctorModel> _doctors = [];
  List<DoctorModel> _favorites = [];
  List<SpecializationModel> _specializations = [];
  List<ClinicModel> _clinics = [];
  List<HealthArticleModel> _articles = [];
  bool _loading = false;
  String? _error;

  DoctorProvider(this._repo);

  List<DoctorModel> get doctors => _doctors;
  List<DoctorModel> get favorites => _favorites;
  List<SpecializationModel> get specializations => _specializations;
  List<ClinicModel> get clinics => _clinics;
  List<HealthArticleModel> get articles => _articles;
  bool get isLoading => _loading;
  String? get error => _error;

  DoctorRepository get repository => _repo;

  Future<void> loadHomeData() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      final results = await Future.wait([
        _repo.getSpecializations(),
        _repo.getDoctors(sort: 'rating', perPage: 15),
        _repo.getClinics(),
        _repo.getArticles(),
      ]);
      _specializations = results[0] as List<SpecializationModel>;
      _doctors = results[1] as List<DoctorModel>;
      _clinics = results[2] as List<ClinicModel>;
      _articles = results[3] as List<HealthArticleModel>;
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> searchDoctors({
    String? search,
    int? specializationId,
    int? clinicId,
    String? city,
    double? maxFee,
    double? minRating,
    String? sort,
  }) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _doctors = await _repo.getDoctors(
        search: search,
        specializationId: specializationId,
        clinicId: clinicId,
        city: city,
        maxFee: maxFee,
        minRating: minRating,
        sort: sort,
      );
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> loadFavorites() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _favorites = await _repo.getFavorites();
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> toggleFavorite(int doctorId) async {
    try {
      final isFav = await _repo.toggleFavorite(doctorId);
      _doctors = _doctors
          .map((d) => d.id == doctorId ? d.copyWith(isFavorite: isFav) : d)
          .toList();
      if (!isFav) {
        _favorites.removeWhere((d) => d.id == doctorId);
      } else {
        final match = _doctors.where((d) => d.id == doctorId);
        if (match.isNotEmpty && !_favorites.any((d) => d.id == doctorId)) {
          _favorites.add(match.first);
        }
      }
      notifyListeners();
    } catch (_) {}
  }
}
