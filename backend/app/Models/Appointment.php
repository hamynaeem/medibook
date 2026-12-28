<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Appointment extends Model
{
    use SoftDeletes;

    public const ACTIVE_STATUSES = ['pending', 'confirmed', 'completed', 'no_show'];

    protected $fillable = [
        'reference_number',
        'patient_id',
        'doctor_id',
        'clinic_id',
        'appointment_date',
        'start_time',
        'end_time',
        'timezone',
        'consultation_fee',
        'status',
        'reason',
        'status_reason',
        'active_slot_key',
        'cancelled_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'consultation_fee' => 'decimal:2',
            'cancelled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public static function buildSlotKey(int $doctorId, string $date, string $startTime): string
    {
        return $doctorId.'_'.$date.'_'.substr($startTime, 0, 5);
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'patient_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(DoctorProfile::class, 'doctor_id');
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(AppointmentStatusLog::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
