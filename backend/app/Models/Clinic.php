<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Clinic extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'city',
        'address',
        'phone',
        'email',
        'latitude',
        'longitude',
        'is_hospital',
        'image_url',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_hospital' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function doctors(): BelongsToMany
    {
        return $this->belongsToMany(DoctorProfile::class, 'doctor_clinics', 'clinic_id', 'doctor_id')
            ->withPivot(['clinic_fee', 'is_primary'])
            ->withTimestamps();
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }
}
