<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentStatusLog;
use App\Models\DoctorProfile;
use App\Models\User;
use App\Notifications\AppointmentNotification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function book(User $patient, array $data): Appointment
    {
        $doctor = DoctorProfile::with('clinics', 'user')
            ->where('id', $data['doctor_id'])
            ->where('verification_status', 'approved')
            ->first();

        if (! $doctor) {
            throw ValidationException::withMessages([
                'doctor_id' => ['Selected doctor is not available for bookings.'],
            ]);
        }

        $clinic = $doctor->clinics->firstWhere('id', (int) $data['clinic_id']);
        if (! $clinic) {
            throw ValidationException::withMessages([
                'clinic_id' => ['Doctor is not assigned to the selected clinic.'],
            ]);
        }

        $date = $data['appointment_date'];
        $requestedStart = substr($data['start_time'], 0, 5);

        $slots = $this->availability->getSlots($doctor, $clinic->id, $date);
        $matchingSlot = collect($slots)->firstWhere('start_time', $requestedStart);

        if (! $matchingSlot || ! $matchingSlot['available']) {
            throw ValidationException::withMessages([
                'start_time' => ['This time slot is no longer available. Please choose another slot.'],
            ]);
        }

        $fee = $clinic->pivot->clinic_fee ?? $doctor->consultation_fee;
        $slotKey = Appointment::buildSlotKey($doctor->id, $date, $requestedStart);

        try {
            $appointment = DB::transaction(function () use ($patient, $doctor, $clinic, $date, $requestedStart, $matchingSlot, $fee, $slotKey, $data) {
                // Lock doctor row to serialize concurrent bookings for the same doctor
                DoctorProfile::query()->where('id', $doctor->id)->lockForUpdate()->first();

                $exists = Appointment::query()
                    ->where('active_slot_key', $slotKey)
                    ->lockForUpdate()
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages([
                        'start_time' => ['This time slot has already been booked.'],
                    ]);
                }

                $appt = Appointment::create([
                    'reference_number' => 'MB-'.strtoupper(Str::random(8)),
                    'patient_id' => $patient->id,
                    'doctor_id' => $doctor->id,
                    'clinic_id' => $clinic->id,
                    'appointment_date' => $date,
                    'start_time' => $requestedStart.':00',
                    'end_time' => $matchingSlot['end_time'].':00',
                    'timezone' => $patient->timezone ?? 'UTC',
                    'consultation_fee' => $fee,
                    'status' => 'pending',
                    'reason' => $data['reason'] ?? null,
                    'active_slot_key' => $slotKey,
                ]);

                AppointmentStatusLog::create([
                    'appointment_id' => $appt->id,
                    'changed_by' => $patient->id,
                    'from_status' => null,
                    'to_status' => 'pending',
                    'note' => 'Appointment booked by patient',
                ]);

                $doctor->increment('total_appointments');

                return $appt;
            });
        } catch (QueryException $e) {
            // Unique constraint fallback on active_slot_key
            if (str_contains(strtolower($e->getMessage()), 'active_slot_key') || in_array($e->getCode(), ['23000', '23505'], true)) {
                throw ValidationException::withMessages([
                    'start_time' => ['This time slot was just booked by another patient. Please pick another slot.'],
                ]);
            }
            throw $e;
        }

        // Send database notifications gracefully
        $patient->notify(new AppointmentNotification(
            'Appointment Booked',
            "Your appointment {$appointment->reference_number} with {$doctor->professional_name} is pending confirmation for {$date} at {$requestedStart}.",
            'booking_confirmed',
            $appointment->id
        ));

        $doctor->user?->notify(new AppointmentNotification(
            'New Appointment Request',
            "{$patient->name} requested an appointment ({$appointment->reference_number}) on {$date} at {$requestedStart}.",
            'new_request',
            $appointment->id
        ));

        return $appointment->load(['doctor.user', 'doctor.specialization', 'clinic', 'patient', 'review']);
    }

    public function transitionStatus(Appointment $appointment, User $actor, string $toStatus, ?string $reason = null): Appointment
    {
        $fromStatus = $appointment->status;

        $appointment = DB::transaction(function () use ($appointment, $actor, $fromStatus, $toStatus, $reason) {
            $locked = Appointment::query()->where('id', $appointment->id)->lockForUpdate()->firstOrFail();

            $updates = [
                'status' => $toStatus,
                'status_reason' => $reason ?? $locked->status_reason,
            ];

            if (in_array($toStatus, ['cancelled', 'rejected'], true)) {
                $updates['active_slot_key'] = null; // Free slot safely
                if ($toStatus === 'cancelled') {
                    $updates['cancelled_at'] = now();
                }
            }
            if ($toStatus === 'completed') {
                $updates['completed_at'] = now();
            }

            $locked->update($updates);

            AppointmentStatusLog::create([
                'appointment_id' => $locked->id,
                'changed_by' => $actor->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'note' => $reason,
            ]);

            return $locked;
        });

        $appointment->load(['doctor.user', 'doctor.specialization', 'clinic', 'patient', 'review']);

        $title = 'Appointment '.ucfirst(str_replace('_', ' ', $toStatus));
        $msg = "Appointment {$appointment->reference_number} status updated to {$toStatus}."
            .($reason ? " Reason: {$reason}" : '');

        if ($actor->id !== $appointment->patient_id) {
            $appointment->patient?->notify(new AppointmentNotification($title, $msg, 'status_change', $appointment->id));
        }
        if ($appointment->doctor?->user && $actor->id !== $appointment->doctor->user_id) {
            $appointment->doctor->user->notify(new AppointmentNotification($title, $msg, 'status_change', $appointment->id));
        }

        return $appointment;
    }

    public function reschedule(Appointment $appointment, User $actor, string $newDate, string $newStartTime, ?string $reason = null): Appointment
    {
        $doctor = $appointment->doctor()->firstOrFail();
        $startKey = substr($newStartTime, 0, 5);
        $slots = $this->availability->getSlots($doctor, $appointment->clinic_id, $newDate);
        $match = collect($slots)->firstWhere('start_time', $startKey);

        if (! $match || ! $match['available']) {
            throw ValidationException::withMessages([
                'start_time' => ['The requested new slot is not available.'],
            ]);
        }

        $newSlotKey = Appointment::buildSlotKey($doctor->id, $newDate, $startKey);

        $updated = DB::transaction(function () use ($appointment, $actor, $newDate, $startKey, $match, $newSlotKey, $reason) {
            $locked = Appointment::query()->where('id', $appointment->id)->lockForUpdate()->firstOrFail();
            $oldStatus = $locked->status;

            $locked->update([
                'appointment_date' => $newDate,
                'start_time' => $startKey.':00',
                'end_time' => $match['end_time'].':00',
                'status' => 'pending',
                'status_reason' => $reason ?? 'Rescheduled by patient',
                'active_slot_key' => $newSlotKey,
            ]);

            AppointmentStatusLog::create([
                'appointment_id' => $locked->id,
                'changed_by' => $actor->id,
                'from_status' => $oldStatus,
                'to_status' => 'pending',
                'note' => "Rescheduled to {$newDate} {$startKey}".($reason ? " ({$reason})" : ''),
            ]);

            return $locked;
        });

        $updated->load(['doctor.user', 'doctor.specialization', 'clinic', 'patient', 'review']);
        $updated->doctor?->user?->notify(new AppointmentNotification(
            'Appointment Rescheduled',
            "{$updated->reference_number} was rescheduled to {$newDate} at {$startKey}.",
            'rescheduled',
            $updated->id
        ));

        return $updated;
    }
}
