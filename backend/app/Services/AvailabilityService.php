<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\ScheduleException;
use Carbon\Carbon;

class AvailabilityService
{
    /**
     * Generate time slots for a doctor, clinic, and date, excluding breaks,
     * schedule exceptions, and actively booked slots.
     */
    public function getSlots(DoctorProfile $doctor, int $clinicId, string $date): array
    {
        $carbonDate = Carbon::parse($date);
        $dayOfWeek = $carbonDate->dayOfWeek; // 0 = Sun ... 6 = Sat

        // Check full-day unavailability exception
        $exceptions = ScheduleException::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('exception_date', $date)
            ->where(fn ($q) => $q->whereNull('clinic_id')->orWhere('clinic_id', $clinicId))
            ->get();

        foreach ($exceptions as $ex) {
            if ($ex->is_unavailable && (! $ex->start_time || ! $ex->end_time)) {
                return [];
            }
        }

        $schedules = DoctorSchedule::with('breaks')
            ->where('doctor_id', $doctor->id)
            ->where('clinic_id', $clinicId)
            ->where('day_of_week', $dayOfWeek)
            ->where('is_active', true)
            ->orderBy('start_time')
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        // Fetch already-booked active slots across ANY clinic for this doctor on that date
        $bookedTimes = Appointment::query()
            ->where('doctor_id', $doctor->id)
            ->whereDate('appointment_date', $date)
            ->whereIn('status', Appointment::ACTIVE_STATUSES)
            ->pluck('start_time')
            ->map(fn ($t) => substr((string) $t, 0, 5))
            ->flip()
            ->all();

        $slots = [];
        $now = Carbon::now();
        $isToday = $carbonDate->isToday();

        foreach ($schedules as $schedule) {
            $cursor = Carbon::parse($date.' '.substr($schedule->start_time, 0, 5));
            $end = Carbon::parse($date.' '.substr($schedule->end_time, 0, 5));
            $duration = max(10, (int) $schedule->slot_duration_minutes);

            while ($cursor->copy()->addMinutes($duration)->lte($end)) {
                $slotStart = $cursor->copy();
                $slotEnd = $cursor->copy()->addMinutes($duration);
                $startKey = $slotStart->format('H:i');
                $endKey = $slotEnd->format('H:i');

                $inBreak = false;
                foreach ($schedule->breaks as $brk) {
                    $bStart = Carbon::parse($date.' '.substr($brk->start_time, 0, 5));
                    $bEnd = Carbon::parse($date.' '.substr($brk->end_time, 0, 5));
                    if ($slotStart->lt($bEnd) && $slotEnd->gt($bStart)) {
                        $inBreak = true;
                        break;
                    }
                }

                $inPartialException = false;
                foreach ($exceptions as $ex) {
                    if ($ex->is_unavailable && $ex->start_time && $ex->end_time) {
                        $eStart = Carbon::parse($date.' '.substr($ex->start_time, 0, 5));
                        $eEnd = Carbon::parse($date.' '.substr($ex->end_time, 0, 5));
                        if ($slotStart->lt($eEnd) && $slotEnd->gt($eStart)) {
                            $inPartialException = true;
                            break;
                        }
                    }
                }

                if (! $inBreak && ! $inPartialException) {
                    $isPast = $isToday && $slotStart->lte($now);
                    $isBooked = isset($bookedTimes[$startKey]);
                    $slots[] = [
                        'start_time' => $startKey,
                        'end_time' => $endKey,
                        'label' => $slotStart->format('g:i A'),
                        'available' => ! $isBooked && ! $isPast,
                    ];
                }

                $cursor->addMinutes($duration);
            }
        }

        return $slots;
    }
}
