<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\Review;
use App\Models\Specialization;
use App\Models\User;

class ApiFormatter
{
    public static function user(User $user): array
    {
        $user->loadMissing(['patientProfile', 'doctorProfile.specialization']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'status' => $user->status,
            'avatar_url' => $user->avatar_url,
            'timezone' => $user->timezone,
            'patient_profile' => $user->patientProfile ? [
                'id' => $user->patientProfile->id,
                'gender' => $user->patientProfile->gender,
                'date_of_birth' => $user->patientProfile->date_of_birth?->toDateString(),
                'city' => $user->patientProfile->city,
                'address' => $user->patientProfile->address,
                'blood_group' => $user->patientProfile->blood_group,
            ] : null,
            'doctor_profile' => $user->doctorProfile ? [
                'id' => $user->doctorProfile->id,
                'professional_name' => $user->doctorProfile->professional_name,
                'specialization_id' => $user->doctorProfile->specialization_id,
                'specialization_name' => $user->doctorProfile->specialization?->name,
                'qualifications' => $user->doctorProfile->qualifications,
                'experience_years' => (int) $user->doctorProfile->experience_years,
                'consultation_fee' => (float) $user->doctorProfile->consultation_fee,
                'bio' => $user->doctorProfile->bio,
                'license_number' => $user->doctorProfile->license_number,
                'verification_status' => $user->doctorProfile->verification_status,
                'average_rating' => (float) $user->doctorProfile->average_rating,
                'total_reviews' => (int) $user->doctorProfile->total_reviews,
            ] : null,
        ];
    }

    public static function clinic(Clinic $clinic): array
    {
        return [
            'id' => $clinic->id,
            'name' => $clinic->name,
            'city' => $clinic->city,
            'address' => $clinic->address,
            'phone' => $clinic->phone,
            'email' => $clinic->email,
            'is_hospital' => (bool) $clinic->is_hospital,
            'image_url' => $clinic->image_url,
            'doctors_count' => isset($clinic->doctors_count) ? (int) $clinic->doctors_count : $clinic->doctors()->count(),
        ];
    }

    public static function specialization(Specialization $spec): array
    {
        return [
            'id' => $spec->id,
            'name' => $spec->name,
            'slug' => $spec->slug,
            'icon' => $spec->icon,
            'description' => $spec->description,
            'doctors_count' => isset($spec->doctors_count) ? (int) $spec->doctors_count : 0,
        ];
    }

    public static function schedule(DoctorSchedule $schedule): array
    {
        $schedule->loadMissing(['clinic', 'breaks']);

        return [
            'id' => $schedule->id,
            'clinic_id' => $schedule->clinic_id,
            'clinic_name' => $schedule->clinic?->name ?? '',
            'day_of_week' => (int) $schedule->day_of_week,
            'day_name' => $schedule->day_name,
            'start_time' => substr($schedule->start_time, 0, 5),
            'end_time' => substr($schedule->end_time, 0, 5),
            'slot_duration_minutes' => (int) $schedule->slot_duration_minutes,
            'is_active' => (bool) $schedule->is_active,
            'breaks' => $schedule->breaks->map(fn ($b) => [
                'id' => $b->id,
                'start_time' => substr($b->start_time, 0, 5),
                'end_time' => substr($b->end_time, 0, 5),
                'label' => $b->label,
            ])->values()->all(),
        ];
    }

    public static function review(Review $review): array
    {
        return [
            'id' => $review->id,
            'patient_name' => $review->patient?->name ?? 'Anonymous',
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'created_at' => $review->created_at?->toDateString(),
        ];
    }

    public static function doctor(DoctorProfile $doc, array $favoriteIds = [], bool $detailed = false): array
    {
        $doc->loadMissing(['user', 'specialization', 'clinics']);

        $payload = [
            'id' => $doc->id,
            'user_id' => $doc->user_id,
            'name' => $doc->professional_name,
            'avatar_url' => $doc->user?->avatar_url,
            'specialization_id' => $doc->specialization_id,
            'specialization_name' => $doc->specialization?->name ?? 'General Medicine',
            'qualifications' => $doc->qualifications,
            'experience_years' => (int) $doc->experience_years,
            'consultation_fee' => (float) $doc->consultation_fee,
            'bio' => $doc->bio,
            'license_number' => $doc->license_number,
            'city' => $doc->city,
            'verification_status' => $doc->verification_status,
            'average_rating' => (float) $doc->average_rating,
            'total_reviews' => (int) $doc->total_reviews,
            'total_appointments' => (int) $doc->total_appointments,
            'is_favorite' => in_array($doc->id, $favoriteIds, true),
            'clinics' => $doc->clinics->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'city' => $c->city,
                'address' => $c->address,
                'phone' => $c->phone,
                'is_hospital' => (bool) $c->is_hospital,
            ])->values()->all(),
        ];

        if ($detailed) {
            $doc->loadMissing(['schedules.clinic', 'schedules.breaks', 'reviews.patient']);
            $payload['schedules'] = $doc->schedules
                ->where('is_active', true)
                ->map(fn ($s) => self::schedule($s))
                ->values()
                ->all();
            $payload['reviews'] = $doc->reviews
                ->sortByDesc('created_at')
                ->take(20)
                ->map(fn ($r) => self::review($r))
                ->values()
                ->all();
        }

        return $payload;
    }

    public static function appointment(Appointment $appt): array
    {
        $appt->loadMissing(['doctor.user', 'doctor.specialization', 'clinic', 'patient', 'review']);

        return [
            'id' => $appt->id,
            'reference_number' => $appt->reference_number,
            'doctor_id' => $appt->doctor_id,
            'doctor_name' => $appt->doctor?->professional_name ?? '',
            'doctor_specialization' => $appt->doctor?->specialization?->name ?? '',
            'doctor_avatar_url' => $appt->doctor?->user?->avatar_url,
            'patient_id' => $appt->patient_id,
            'patient_name' => $appt->patient?->name ?? '',
            'patient_phone' => $appt->patient?->phone,
            'patient_email' => $appt->patient?->email,
            'clinic_id' => $appt->clinic_id,
            'clinic_name' => $appt->clinic?->name ?? '',
            'clinic_address' => $appt->clinic?->address,
            'appointment_date' => $appt->appointment_date?->toDateString() ?? '',
            'start_time' => substr((string) $appt->start_time, 0, 5),
            'end_time' => substr((string) $appt->end_time, 0, 5),
            'consultation_fee' => (float) $appt->consultation_fee,
            'status' => $appt->status,
            'reason' => $appt->reason,
            'status_reason' => $appt->status_reason,
            'has_review' => $appt->review !== null,
        ];
    }
}
