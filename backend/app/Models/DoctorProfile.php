<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DoctorProfile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'specialization_id',
        'professional_name',
        'qualifications',
        'experience_years',
        'consultation_fee',
        'bio',
        'license_number',
        'city',
        'verification_status',
        'rejection_reason',
        'verified_at',
        'pending_credential_review',
        'pending_changes',
        'average_rating',
        'total_reviews',
        'total_appointments',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'pending_credential_review' => 'boolean',
            'pending_changes' => 'array',
            'consultation_fee' => 'decimal:2',
            'average_rating' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function clinics(): BelongsToMany
    {
        return $this->belongsToMany(Clinic::class, 'doctor_clinics', 'doctor_id', 'clinic_id')
            ->withPivot(['clinic_fee', 'is_primary'])
            ->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(DoctorSchedule::class, 'doctor_id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(ScheduleException::class, 'doctor_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'doctor_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'doctor_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(DoctorDocument::class, 'doctor_id');
    }

    public function recalculateRating(): void
    {
        $avg = $this->reviews()->avg('rating') ?? 0;
        $count = $this->reviews()->count();
        $this->forceFill([
            'average_rating' => round((float) $avg, 2),
            'total_reviews' => $count,
        ])->save();
    }
}
