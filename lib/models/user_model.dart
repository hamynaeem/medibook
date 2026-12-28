class UserModel {
  final int id;
  final String name;
  final String email;
  final String? phone;
  final String role; // patient, doctor, admin
  final String status; // active, pending, suspended
  final String? avatarUrl;
  final PatientProfileModel? patientProfile;
  final DoctorProfileSummary? doctorProfile;

  UserModel({
    required this.id,
    required this.name,
    required this.email,
    this.phone,
    required this.role,
    required this.status,
    this.avatarUrl,
    this.patientProfile,
    this.doctorProfile,
  });

  bool get isPatient => role == 'patient';
  bool get isDoctor => role == 'doctor';
  bool get isAdmin => role == 'admin';

  factory UserModel.fromJson(Map<String, dynamic> json) {
    return UserModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
      phone: json['phone']?.toString(),
      role: json['role']?.toString() ?? 'patient',
      status: json['status']?.toString() ?? 'active',
      avatarUrl: json['avatar_url']?.toString(),
      patientProfile: json['patient_profile'] is Map<String, dynamic>
          ? PatientProfileModel.fromJson(json['patient_profile'] as Map<String, dynamic>)
          : null,
      doctorProfile: json['doctor_profile'] is Map<String, dynamic>
          ? DoctorProfileSummary.fromJson(json['doctor_profile'] as Map<String, dynamic>)
          : null,
    );
  }
}

class PatientProfileModel {
  final int id;
  final String? gender;
  final String? dateOfBirth;
  final String? city;
  final String? address;
  final String? bloodGroup;

  PatientProfileModel({
    required this.id,
    this.gender,
    this.dateOfBirth,
    this.city,
    this.address,
    this.bloodGroup,
  });

  factory PatientProfileModel.fromJson(Map<String, dynamic> json) {
    return PatientProfileModel(
      id: (json['id'] as num?)?.toInt() ?? 0,
      gender: json['gender']?.toString(),
      dateOfBirth: json['date_of_birth']?.toString(),
      city: json['city']?.toString(),
      address: json['address']?.toString(),
      bloodGroup: json['blood_group']?.toString(),
    );
  }
}

class DoctorProfileSummary {
  final int id;
  final String? professionalName;
  final String? specializationName;
  final int? specializationId;
  final String? qualifications;
  final int experienceYears;
  final double consultationFee;
  final String? bio;
  final String? licenseNumber;
  final String verificationStatus;
  final double averageRating;
  final int totalReviews;

  DoctorProfileSummary({
    required this.id,
    this.professionalName,
    this.specializationName,
    this.specializationId,
    this.qualifications,
    this.experienceYears = 0,
    this.consultationFee = 0,
    this.bio,
    this.licenseNumber,
    this.verificationStatus = 'pending',
    this.averageRating = 0,
    this.totalReviews = 0,
  });

  factory DoctorProfileSummary.fromJson(Map<String, dynamic> json) {
    return DoctorProfileSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      professionalName: json['professional_name']?.toString(),
      specializationName: json['specialization_name']?.toString(),
      specializationId: (json['specialization_id'] as num?)?.toInt(),
      qualifications: json['qualifications']?.toString(),
      experienceYears: (json['experience_years'] as num?)?.toInt() ?? 0,
      consultationFee: double.tryParse(json['consultation_fee']?.toString() ?? '0') ?? 0,
      bio: json['bio']?.toString(),
      licenseNumber: json['license_number']?.toString(),
      verificationStatus: json['verification_status']?.toString() ?? 'pending',
      averageRating: double.tryParse(json['average_rating']?.toString() ?? '0') ?? 0,
      totalReviews: (json['total_reviews'] as num?)?.toInt() ?? 0,
    );
  }
}
