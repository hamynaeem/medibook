import '../core/constants/api_constants.dart';
import '../core/network/api_client.dart';
import '../models/appointment_model.dart';
import '../models/doctor_model.dart';

class AppointmentRepository {
  final ApiClient _api;

  AppointmentRepository(this._api);

  // Patient endpoints
  Future<List<AppointmentModel>> getPatientAppointments({String? status}) async {
    final res = await _api.get(ApiConstants.appointments, queryParameters: {
      if (status != null && status.isNotEmpty) 'status': status,
    });
    final list = (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(AppointmentModel.fromJson)
        .toList();
  }

  Future<AppointmentModel> bookAppointment({
    required int doctorId,
    required int clinicId,
    required String appointmentDate,
    required String startTime,
    String? reason,
  }) async {
    final res = await _api.post(ApiConstants.appointments, data: {
      'doctor_id': doctorId,
      'clinic_id': clinicId,
      'appointment_date': appointmentDate,
      'start_time': startTime,
      if (reason != null && reason.trim().isNotEmpty) 'reason': reason.trim(),
    });
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return AppointmentModel.fromJson(data);
  }

  Future<AppointmentModel> cancelAppointment(int id, {String? reason}) async {
    final res = await _api.post('${ApiConstants.appointments}/$id/cancel', data: {
      if (reason != null && reason.trim().isNotEmpty) 'reason': reason.trim(),
    });
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return AppointmentModel.fromJson(data);
  }

  Future<AppointmentModel> rescheduleAppointment(
    int id, {
    required String appointmentDate,
    required String startTime,
    String? reason,
  }) async {
    final res = await _api.post('${ApiConstants.appointments}/$id/reschedule', data: {
      'appointment_date': appointmentDate,
      'start_time': startTime,
      if (reason != null && reason.trim().isNotEmpty) 'reason': reason.trim(),
    });
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return AppointmentModel.fromJson(data);
  }

  Future<void> submitReview({
    required int appointmentId,
    required int rating,
    String? comment,
  }) async {
    await _api.post('${ApiConstants.appointments}/$appointmentId/review', data: {
      'rating': rating,
      if (comment != null && comment.trim().isNotEmpty) 'comment': comment.trim(),
    });
  }

  Future<List<AppNotificationModel>> getNotifications() async {
    final res = await _api.get(ApiConstants.notifications);
    final list = (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(AppNotificationModel.fromJson)
        .toList();
  }

  Future<void> markAllNotificationsRead() async {
    await _api.post('${ApiConstants.notifications}/read-all');
  }

  // Doctor endpoints
  Future<DoctorDashboardStats> getDoctorDashboard() async {
    final res = await _api.get(ApiConstants.doctorDashboard);
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return DoctorDashboardStats.fromJson(data);
  }

  Future<List<AppointmentModel>> getDoctorAppointments({String? status}) async {
    final res = await _api.get(ApiConstants.doctorAppointments, queryParameters: {
      if (status != null && status.isNotEmpty) 'status': status,
    });
    final list = (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(AppointmentModel.fromJson)
        .toList();
  }

  Future<AppointmentModel> acceptAppointment(int id) async {
    final res = await _api.post('${ApiConstants.doctorAppointments}/$id/accept');
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return AppointmentModel.fromJson(data);
  }

  Future<AppointmentModel> rejectAppointment(int id, {required String reason}) async {
    final res = await _api.post('${ApiConstants.doctorAppointments}/$id/reject', data: {
      'reason': reason,
    });
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return AppointmentModel.fromJson(data);
  }

  Future<AppointmentModel> completeAppointment(int id) async {
    final res = await _api.post('${ApiConstants.appointments}/$id/complete');
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return AppointmentModel.fromJson(data);
  }

  Future<AppointmentModel> markNoShow(int id) async {
    final res = await _api.post('${ApiConstants.doctorAppointments}/$id/no-show');
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return AppointmentModel.fromJson(data);
  }

  Future<List<DoctorScheduleModel>> getDoctorSchedules() async {
    final res = await _api.get(ApiConstants.doctorSchedules);
    final list = (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list
        .whereType<Map<String, dynamic>>()
        .map(DoctorScheduleModel.fromJson)
        .toList();
  }

  Future<DoctorScheduleModel> createSchedule(Map<String, dynamic> payload) async {
    final res = await _api.post(ApiConstants.doctorSchedules, data: payload);
    final data = (res.data as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    return DoctorScheduleModel.fromJson(data);
  }

  Future<void> deleteSchedule(int id) async {
    await _api.delete('${ApiConstants.doctorSchedules}/$id');
  }

  Future<List<Map<String, dynamic>>> getDoctorPatients() async {
    final res = await _api.get(ApiConstants.doctorPatients);
    final list = (res.data as Map<String, dynamic>)['data'] as List<dynamic>? ?? [];
    return list.whereType<Map<String, dynamic>>().toList();
  }

  Future<void> updateDoctorProfile(Map<String, dynamic> payload) async {
    await _api.put(ApiConstants.doctorProfile, data: payload);
  }
}
