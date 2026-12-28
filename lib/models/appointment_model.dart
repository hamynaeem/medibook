class AvailabilitySlot {
  final String startTime;
  final String endTime;
  final bool available;
  final String? label;

  AvailabilitySlot({
    required this.startTime,
    required this.endTime,
    required this.available,
    this.label,
  });

  factory AvailabilitySlot.fromJson(Map<String, dynamic> json) {
    return AvailabilitySlot(
      startTime: json['start_time']?.toString() ?? '',
      endTime: json['end_time']?.toString() ?? '',
      available: json['available'] == true,
      label: json['label']?.toString() ?? json['start_time']?.toString(),
    );
  }
}

class AppointmentModel {
  final int id;
  final String referenceNumber;
  final int doctorId;
  final String doctorName;
  final String doctorSpecialization;
  final String? doctorAvatarUrl;
  final int patientId;
  final String patientName;
  final String? patientPhone;
  final String? patientEmail;
  final int clinicId;
  final String clinicName;
  final String? clinicAddress;
  final String appointmentDate;
  final String startTime;
  final String endTime;
  final double consultationFee;
  final String status; // pending, confirmed, rejected, cancelled, completed, no_show
  final String? reason;
  final String? statusReason;
  final bool hasReview;

  AppointmentModel({
    required this.id,
    required this.referenceNumber,
    required this.doctorId,
    required this.doctorName,
    required this.doctorSpecialization,
    this.doctorAvatarUrl,
    required this.patientId,
    required this.patientName,
    this.patientPhone,
    this.patientEmail,
    required this.clinicId,
    required this.clinicName,
    this.clinicAddress,
    required this.appointmentDate,
    required this.startTime,
    required this.endTime,
    this.consultationFee = 0,
    required this.status,
    this.reason,
    this.statusReason,
    this.hasReview = false,
  });

  bool get canCancel => status == 'pending' || status == 'confirmed';
  bool get canReschedule => status == 'pending' || status == 'confirmed';
  bool get canReview => status == 'completed' && !hasReview;

  factory AppointmentModel.fromJson(Map<String, dynamic> json) {
    return AppointmentModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      referenceNumber: json['reference_number']?.toString() ?? '',
      doctorId: (json['doctor_id'] as num?)?.toInt() ?? 0,
      doctorName: json['doctor_name']?.toString() ?? '',
      doctorSpecialization: json['doctor_specialization']?.toString() ?? '',
      doctorAvatarUrl: json['doctor_avatar_url']?.toString(),
      patientId: (json['patient_id'] as num?)?.toInt() ?? 0,
      patientName: json['patient_name']?.toString() ?? '',
      patientPhone: json['patient_phone']?.toString(),
      patientEmail: json['patient_email']?.toString(),
      clinicId: (json['clinic_id'] as num?)?.toInt() ?? 0,
      clinicName: json['clinic_name']?.toString() ?? '',
      clinicAddress: json['clinic_address']?.toString(),
      appointmentDate: json['appointment_date']?.toString() ?? '',
      startTime: json['start_time']?.toString() ?? '',
      endTime: json['end_time']?.toString() ?? '',
      consultationFee: double.tryParse(json['consultation_fee']?.toString() ?? '0') ?? 0,
      status: json['status']?.toString() ?? 'pending',
      reason: json['reason']?.toString(),
      statusReason: json['status_reason']?.toString(),
      hasReview: json['has_review'] == true,
    );
  }
}

class HealthArticleModel {
  final int id;
  final String title;
  final String category;
  final String summary;
  final String readTime;
  final String publishedDate;

  HealthArticleModel({
    required this.id,
    required this.title,
    required this.category,
    required this.summary,
    required this.readTime,
    required this.publishedDate,
  });

  factory HealthArticleModel.fromJson(Map<String, dynamic> json) {
    return HealthArticleModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: json['title']?.toString() ?? '',
      category: json['category']?.toString() ?? 'Wellness',
      summary: json['summary']?.toString() ?? '',
      readTime: json['read_time']?.toString() ?? '3 min read',
      publishedDate: json['published_date']?.toString() ?? '',
    );
  }
}

class AppNotificationModel {
  final String id;
  final String title;
  final String body;
  final String? type;
  final bool isRead;
  final String? createdAt;

  AppNotificationModel({
    required this.id,
    required this.title,
    required this.body,
    this.type,
    this.isRead = false,
    this.createdAt,
  });

  factory AppNotificationModel.fromJson(Map<String, dynamic> json) {
    return AppNotificationModel(
      id: json['id']?.toString() ?? '',
      title: json['title']?.toString() ?? '',
      body: json['body']?.toString() ?? '',
      type: json['type']?.toString(),
      isRead: json['read_at'] != null,
      createdAt: json['created_at']?.toString(),
    );
  }
}

class DoctorDashboardStats {
  final int todayCount;
  final int upcomingCount;
  final int pendingCount;
  final int completedCount;
  final int totalPatients;
  final int monthlyCount;
  final List<AppointmentModel> todayAppointments;
  final List<Map<String, dynamic>> monthlySeries;

  DoctorDashboardStats({
    required this.todayCount,
    required this.upcomingCount,
    required this.pendingCount,
    required this.completedCount,
    required this.totalPatients,
    required this.monthlyCount,
    this.todayAppointments = const [],
    this.monthlySeries = const [],
  });

  factory DoctorDashboardStats.fromJson(Map<String, dynamic> json) {
    return DoctorDashboardStats(
      todayCount: (json['today_count'] as num?)?.toInt() ?? 0,
      upcomingCount: (json['upcoming_count'] as num?)?.toInt() ?? 0,
      pendingCount: (json['pending_count'] as num?)?.toInt() ?? 0,
      completedCount: (json['completed_count'] as num?)?.toInt() ?? 0,
      totalPatients: (json['total_patients'] as num?)?.toInt() ?? 0,
      monthlyCount: (json['monthly_count'] as num?)?.toInt() ?? 0,
      todayAppointments: (json['today_appointments'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .map(AppointmentModel.fromJson)
          .toList(),
      monthlySeries: (json['monthly_series'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .toList(),
    );
  }
}
