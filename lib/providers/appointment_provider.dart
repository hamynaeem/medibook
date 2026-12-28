import 'package:flutter/material.dart';
import '../models/appointment_model.dart';
import '../models/doctor_model.dart';
import '../repositories/appointment_repository.dart';
import '../services/notification_service.dart';

class AppointmentProvider extends ChangeNotifier {
  final AppointmentRepository _repo;
  final LocalNotificationService _notifications;

  List<AppointmentModel> _patientAppointments = [];
  List<AppointmentModel> _doctorAppointments = [];
  List<DoctorScheduleModel> _doctorSchedules = [];
  List<Map<String, dynamic>> _doctorPatients = [];
  List<AppNotificationModel> _notificationsList = [];
  DoctorDashboardStats? _doctorStats;
  bool _loading = false;
  String? _error;

  AppointmentProvider(this._repo, this._notifications);

  AppointmentRepository get repository => _repo;
  List<AppointmentModel> get patientAppointments => _patientAppointments;
  List<AppointmentModel> get doctorAppointments => _doctorAppointments;
  List<DoctorScheduleModel> get doctorSchedules => _doctorSchedules;
  List<Map<String, dynamic>> get doctorPatients => _doctorPatients;
  List<AppNotificationModel> get notificationsList => _notificationsList;
  DoctorDashboardStats? get doctorStats => _doctorStats;
  bool get isLoading => _loading;
  String? get error => _error;

  Future<void> loadPatientAppointments() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _patientAppointments = await _repo.getPatientAppointments();
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<AppointmentModel?> book({
    required int doctorId,
    required int clinicId,
    required String appointmentDate,
    required String startTime,
    String? reason,
  }) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      final appt = await _repo.bookAppointment(
        doctorId: doctorId,
        clinicId: clinicId,
        appointmentDate: appointmentDate,
        startTime: startTime,
        reason: reason,
      );
      _patientAppointments.insert(0, appt);
      await _notifications.showBookingConfirmation(
        referenceNumber: appt.referenceNumber,
        doctorName: appt.doctorName,
        date: appt.appointmentDate,
        time: appt.startTime,
      );
      return appt;
    } catch (e) {
      _error = e.toString();
      return null;
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<bool> cancel(int id, {String? reason}) async {
    try {
      final updated = await _repo.cancelAppointment(id, reason: reason);
      _replacePatientAppointment(updated);
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<bool> reschedule(int id, {required String date, required String startTime, String? reason}) async {
    try {
      final updated = await _repo.rescheduleAppointment(
        id,
        appointmentDate: date,
        startTime: startTime,
        reason: reason,
      );
      _replacePatientAppointment(updated);
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<bool> submitReview(int appointmentId, int rating, String? comment) async {
    try {
      await _repo.submitReview(
        appointmentId: appointmentId,
        rating: rating,
        comment: comment,
      );
      await loadPatientAppointments();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<void> loadNotifications() async {
    try {
      _notificationsList = await _repo.getNotifications();
      notifyListeners();
    } catch (_) {}
  }

  Future<void> markAllRead() async {
    try {
      await _repo.markAllNotificationsRead();
      await loadNotifications();
    } catch (_) {}
  }

  // Doctor actions
  Future<void> loadDoctorDashboard() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _doctorStats = await _repo.getDoctorDashboard();
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<void> loadDoctorAppointments({String? status}) async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _doctorAppointments = await _repo.getDoctorAppointments(status: status);
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<bool> acceptAppointment(int id) async {
    try {
      final updated = await _repo.acceptAppointment(id);
      _replaceDoctorAppointment(updated);
      await loadDoctorDashboard();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<bool> rejectAppointment(int id, String reason) async {
    try {
      final updated = await _repo.rejectAppointment(id, reason: reason);
      _replaceDoctorAppointment(updated);
      await loadDoctorDashboard();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<bool> completeAppointment(int id) async {
    try {
      final updated = await _repo.completeAppointment(id);
      _replaceDoctorAppointment(updated);
      await loadDoctorDashboard();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<bool> markNoShow(int id) async {
    try {
      final updated = await _repo.markNoShow(id);
      _replaceDoctorAppointment(updated);
      await loadDoctorDashboard();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<void> loadDoctorSchedules() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _doctorSchedules = await _repo.getDoctorSchedules();
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  Future<bool> addSchedule(Map<String, dynamic> payload) async {
    try {
      await _repo.createSchedule(payload);
      await loadDoctorSchedules();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<bool> removeSchedule(int id) async {
    try {
      await _repo.deleteSchedule(id);
      _doctorSchedules.removeWhere((s) => s.id == id);
      notifyListeners();
      return true;
    } catch (e) {
      _error = e.toString();
      notifyListeners();
      return false;
    }
  }

  Future<void> loadDoctorPatients() async {
    _loading = true;
    _error = null;
    notifyListeners();
    try {
      _doctorPatients = await _repo.getDoctorPatients();
    } catch (e) {
      _error = e.toString();
    } finally {
      _loading = false;
      notifyListeners();
    }
  }

  void _replacePatientAppointment(AppointmentModel updated) {
    final idx = _patientAppointments.indexWhere((a) => a.id == updated.id);
    if (idx != -1) {
      _patientAppointments[idx] = updated;
    }
    notifyListeners();
  }

  void _replaceDoctorAppointment(AppointmentModel updated) {
    final idx = _doctorAppointments.indexWhere((a) => a.id == updated.id);
    if (idx != -1) {
      _doctorAppointments[idx] = updated;
    }
    notifyListeners();
  }
}
