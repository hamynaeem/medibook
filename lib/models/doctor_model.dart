class SpecializationModel {
  final int id;
  final String name;
  final String slug;
  final String? icon;
  final String? description;
  final int doctorsCount;

  SpecializationModel({
    required this.id,
    required this.name,
    required this.slug,
    this.icon,
    this.description,
    this.doctorsCount = 0,
  });

  factory SpecializationModel.fromJson(Map<String, dynamic> json) {
    return SpecializationModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? '',
      slug: json['slug']?.toString() ?? '',
      icon: json['icon']?.toString(),
      description: json['description']?.toString(),
      doctorsCount: (json['doctors_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class ClinicModel {
  final int id;
  final String name;
  final String? city;
  final String? address;
  final String? phone;
  final String? email;
  final bool isHospital;
  final String? imageUrl;
  final int doctorsCount;

  ClinicModel({
    required this.id,
    required this.name,
    this.city,
    this.address,
    this.phone,
    this.email,
    this.isHospital = false,
    this.imageUrl,
    this.doctorsCount = 0,
  });

  factory ClinicModel.fromJson(Map<String, dynamic> json) {
    return ClinicModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? '',
      city: json['city']?.toString(),
      address: json['address']?.toString(),
      phone: json['phone']?.toString(),
      email: json['email']?.toString(),
      isHospital: json['is_hospital'] == true || json['is_hospital'] == 1,
      imageUrl: json['image_url']?.toString(),
      doctorsCount: (json['doctors_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class ReviewModel {
  final int id;
  final String patientName;
  final int rating;
  final String? comment;
  final String? createdAt;

  ReviewModel({
    required this.id,
    required this.patientName,
    required this.rating,
    this.comment,
    this.createdAt,
  });

  factory ReviewModel.fromJson(Map<String, dynamic> json) {
    return ReviewModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      patientName: json['patient_name']?.toString() ?? 'Anonymous',
      rating: (json['rating'] as num?)?.toInt() ?? 5,
      comment: json['comment']?.toString(),
      createdAt: json['created_at']?.toString(),
    );
  }
}

class DoctorScheduleModel {
  final int id;
  final int clinicId;
  final String clinicName;
  final int dayOfWeek; // 0=Sun..6=Sat
  final String dayName;
  final String startTime;
  final String endTime;
  final int slotDurationMinutes;
  final bool isActive;
  final List<ScheduleBreakModel> breaks;

  DoctorScheduleModel({
    required this.id,
    required this.clinicId,
    required this.clinicName,
    required this.dayOfWeek,
    required this.dayName,
    required this.startTime,
    required this.endTime,
    required this.slotDurationMinutes,
    required this.isActive,
    this.breaks = const [],
  });

  factory DoctorScheduleModel.fromJson(Map<String, dynamic> json) {
    return DoctorScheduleModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      clinicId: (json['clinic_id'] as num?)?.toInt() ?? 0,
      clinicName: json['clinic_name']?.toString() ?? '',
      dayOfWeek: (json['day_of_week'] as num?)?.toInt() ?? 0,
      dayName: json['day_name']?.toString() ?? '',
      startTime: json['start_time']?.toString() ?? '09:00',
      endTime: json['end_time']?.toString() ?? '17:00',
      slotDurationMinutes: (json['slot_duration_minutes'] as num?)?.toInt() ?? 30,
      isActive: json['is_active'] != false && json['is_active'] != 0,
      breaks: (json['breaks'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .map(ScheduleBreakModel.fromJson)
          .toList(),
    );
  }
}

class ScheduleBreakModel {
  final int id;
  final String startTime;
  final String endTime;
  final String? label;

  ScheduleBreakModel({
    required this.id,
    required this.startTime,
    required this.endTime,
    this.label,
  });

  factory ScheduleBreakModel.fromJson(Map<String, dynamic> json) {
    return ScheduleBreakModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      startTime: json['start_time']?.toString() ?? '',
      endTime: json['end_time']?.toString() ?? '',
      label: json['label']?.toString(),
    );
  }
}

class DoctorModel {
  final int id;
  final int userId;
  final String name;
  final String? avatarUrl;
  final int? specializationId;
  final String specializationName;
  final String? qualifications;
  final int experienceYears;
  final double consultationFee;
  final String? bio;
  final String? licenseNumber;
  final String verificationStatus;
  final double averageRating;
  final int totalReviews;
  final int totalAppointments;
  final String? city;
  final bool isFavorite;
  final List<ClinicModel> clinics;
  final List<DoctorScheduleModel> schedules;
  final List<ReviewModel> reviews;

  DoctorModel({
    required this.id,
    required this.userId,
    required this.name,
    this.avatarUrl,
    this.specializationId,
    required this.specializationName,
    this.qualifications,
    this.experienceYears = 0,
    this.consultationFee = 0,
    this.bio,
    this.licenseNumber,
    this.verificationStatus = 'approved',
    this.averageRating = 0,
    this.totalReviews = 0,
    this.totalAppointments = 0,
    this.city,
    this.isFavorite = false,
    this.clinics = const [],
    this.schedules = const [],
    this.reviews = const [],
  });

  bool get isVerified => verificationStatus == 'approved';

  DoctorModel copyWith({bool? isFavorite}) {
    return DoctorModel(
      id: id,
      userId: userId,
      name: name,
      avatarUrl: avatarUrl,
      specializationId: specializationId,
      specializationName: specializationName,
      qualifications: qualifications,
      experienceYears: experienceYears,
      consultationFee: consultationFee,
      bio: bio,
      licenseNumber: licenseNumber,
      verificationStatus: verificationStatus,
      averageRating: averageRating,
      totalReviews: totalReviews,
      totalAppointments: totalAppointments,
      city: city,
      isFavorite: isFavorite ?? this.isFavorite,
      clinics: clinics,
      schedules: schedules,
      reviews: reviews,
    );
  }

  factory DoctorModel.fromJson(Map<String, dynamic> json) {
    return DoctorModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      userId: (json['user_id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? json['professional_name']?.toString() ?? '',
      avatarUrl: json['avatar_url']?.toString(),
      specializationId: (json['specialization_id'] as num?)?.toInt(),
      specializationName: json['specialization_name']?.toString() ?? 'General Physician',
      qualifications: json['qualifications']?.toString(),
      experienceYears: (json['experience_years'] as num?)?.toInt() ?? 0,
      consultationFee: double.tryParse(json['consultation_fee']?.toString() ?? '0') ?? 0,
      bio: json['bio']?.toString(),
      licenseNumber: json['license_number']?.toString(),
      verificationStatus: json['verification_status']?.toString() ?? 'approved',
      averageRating: double.tryParse(json['average_rating']?.toString() ?? '0') ?? 0,
      totalReviews: (json['total_reviews'] as num?)?.toInt() ?? 0,
      totalAppointments: (json['total_appointments'] as num?)?.toInt() ?? 0,
      city: json['city']?.toString(),
      isFavorite: json['is_favorite'] == true,
      clinics: (json['clinics'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .map(ClinicModel.fromJson)
          .toList(),
      schedules: (json['schedules'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .map(DoctorScheduleModel.fromJson)
          .toList(),
      reviews: (json['reviews'] as List<dynamic>? ?? [])
          .whereType<Map<String, dynamic>>()
          .map(ReviewModel.fromJson)
          .toList(),
    );
  }
}
