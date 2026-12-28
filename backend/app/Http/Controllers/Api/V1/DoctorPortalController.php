<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiFormatter;
use App\Models\Appointment;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\ScheduleBreak;
use App\Models\ScheduleException;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorPortalController extends Controller
{
    public function __construct(private readonly BookingService $booking) {}

    private function doctorOrFail(Request $request): DoctorProfile
    {
        return $request->user()->doctorProfile()->firstOrFail();
    }

    public function dashboard(Request $request): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $today = Carbon::today()->toDateString();

        $todayAppts = $doctor->appointments()
            ->with(['patient', 'clinic', 'doctor.specialization'])
            ->whereDate('appointment_date', $today)
            ->orderBy('start_time')
            ->get();

        $monthlyCount = $doctor->appointments()
            ->whereYear('appointment_date', now()->year)
            ->whereMonth('appointment_date', now()->month)
            ->count();

        $monthlySeries = collect(range(5, 0))->map(function ($monthsAgo) use ($doctor) {
            $m = now()->subMonths($monthsAgo);

            return [
                'month' => $m->format('M'),
                'count' => $doctor->appointments()
                    ->whereYear('appointment_date', $m->year)
                    ->whereMonth('appointment_date', $m->month)
                    ->count(),
            ];
        })->values();

        return response()->json([
            'data' => [
                'today_count' => $todayAppts->count(),
                'upcoming_count' => $doctor->appointments()
                    ->whereDate('appointment_date', '>=', $today)
                    ->whereIn('status', ['pending', 'confirmed'])
                    ->count(),
                'pending_count' => $doctor->appointments()->where('status', 'pending')->count(),
                'completed_count' => $doctor->appointments()->where('status', 'completed')->count(),
                'total_patients' => $doctor->appointments()->distinct('patient_id')->count('patient_id'),
                'monthly_count' => $monthlyCount,
                'today_appointments' => $todayAppts->map(fn ($a) => ApiFormatter::appointment($a))->values(),
                'monthly_series' => $monthlySeries,
            ],
        ]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $query = $doctor->appointments()
            ->with(['patient', 'clinic', 'doctor.specialization', 'review'])
            ->orderByDesc('appointment_date')
            ->orderBy('start_time');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json([
            'data' => $query->get()->map(fn ($a) => ApiFormatter::appointment($a))->values(),
        ]);
    }

    public function accept(Request $request, int $id): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $appt = Appointment::where('doctor_id', $doctor->id)->findOrFail($id);

        if ($appt->status !== 'pending') {
            return response()->json(['message' => 'Only pending appointments can be accepted.'], 422);
        }

        $updated = $this->booking->transitionStatus($appt, $request->user(), 'confirmed', 'Accepted by doctor');

        return response()->json([
            'message' => 'Appointment confirmed.',
            'data' => ApiFormatter::appointment($updated),
        ]);
    }

    public function reject(Request $request, int $id): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $appt = Appointment::where('doctor_id', $doctor->id)->findOrFail($id);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        $updated = $this->booking->transitionStatus($appt, $request->user(), 'rejected', $validated['reason']);

        return response()->json([
            'message' => 'Appointment rejected.',
            'data' => ApiFormatter::appointment($updated),
        ]);
    }

    public function noShow(Request $request, int $id): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $appt = Appointment::where('doctor_id', $doctor->id)->findOrFail($id);
        $updated = $this->booking->transitionStatus($appt, $request->user(), 'no_show', 'Marked as no-show by doctor');

        return response()->json([
            'message' => 'Appointment marked as no-show.',
            'data' => ApiFormatter::appointment($updated),
        ]);
    }

    public function schedules(Request $request): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $schedules = $doctor->schedules()->with(['clinic', 'breaks'])->orderBy('day_of_week')->orderBy('start_time')->get();

        return response()->json([
            'data' => $schedules->map(fn ($s) => ApiFormatter::schedule($s))->values(),
        ]);
    }

    public function storeSchedule(Request $request): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $validated = $request->validate([
            'clinic_id' => ['required', 'exists:clinics,id'],
            'day_of_week' => ['required', 'integer', 'min:0', 'max:6'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'slot_duration_minutes' => ['required', 'integer', 'min:10', 'max:120'],
            'break_start' => ['nullable', 'date_format:H:i'],
            'break_end' => ['nullable', 'date_format:H:i', 'after:break_start'],
        ]);

        // Prevent conflicting schedules for the same doctor & day
        $conflict = DoctorSchedule::query()
            ->where('doctor_id', $doctor->id)
            ->where('day_of_week', $validated['day_of_week'])
            ->where('is_active', true)
            ->where(function ($q) use ($validated) {
                $q->where('start_time', '<', $validated['end_time'].':00')
                    ->where('end_time', '>', $validated['start_time'].':00');
            })
            ->exists();

        if ($conflict) {
            return response()->json(['message' => 'This schedule overlaps with an existing working block on that day.'], 422);
        }

        // Ensure doctor is linked to clinic
        $doctor->clinics()->syncWithoutDetaching([$validated['clinic_id']]);

        $schedule = DoctorSchedule::create([
            'doctor_id' => $doctor->id,
            'clinic_id' => $validated['clinic_id'],
            'day_of_week' => $validated['day_of_week'],
            'start_time' => $validated['start_time'].':00',
            'end_time' => $validated['end_time'].':00',
            'slot_duration_minutes' => $validated['slot_duration_minutes'],
            'is_active' => true,
        ]);

        if (! empty($validated['break_start']) && ! empty($validated['break_end'])) {
            ScheduleBreak::create([
                'schedule_id' => $schedule->id,
                'start_time' => $validated['break_start'].':00',
                'end_time' => $validated['break_end'].':00',
                'label' => 'Break',
            ]);
        }

        return response()->json([
            'message' => 'Schedule created successfully.',
            'data' => ApiFormatter::schedule($schedule->load(['clinic', 'breaks'])),
        ], 201);
    }

    public function updateSchedule(Request $request, int $id): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $schedule = DoctorSchedule::where('doctor_id', $doctor->id)->findOrFail($id);

        $validated = $request->validate([
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'slot_duration_minutes' => ['sometimes', 'integer', 'min:10', 'max:120'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (isset($validated['start_time'])) {
            $validated['start_time'] .= ':00';
        }
        if (isset($validated['end_time'])) {
            $validated['end_time'] .= ':00';
        }

        $schedule->update($validated);

        return response()->json([
            'message' => 'Schedule updated.',
            'data' => ApiFormatter::schedule($schedule->fresh(['clinic', 'breaks'])),
        ]);
    }

    public function destroySchedule(Request $request, int $id): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $schedule = DoctorSchedule::where('doctor_id', $doctor->id)->findOrFail($id);
        $schedule->delete();

        return response()->json(['message' => 'Schedule removed.']);
    }

    public function storeException(Request $request): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $validated = $request->validate([
            'exception_date' => ['required', 'date_format:Y-m-d'],
            'clinic_id' => ['nullable', 'exists:clinics,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $ex = ScheduleException::create([
            'doctor_id' => $doctor->id,
            'clinic_id' => $validated['clinic_id'] ?? null,
            'exception_date' => $validated['exception_date'],
            'is_unavailable' => true,
            'reason' => $validated['reason'] ?? 'Unavailable / Holiday',
        ]);

        return response()->json(['message' => 'Unavailability exception saved.', 'data' => $ex], 201);
    }

    public function patients(Request $request): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $appointments = $doctor->appointments()->with('patient')->get()->groupBy('patient_id');

        $patients = $appointments->map(function ($group) {
            $patient = $group->first()->patient;

            return [
                'id' => $patient->id,
                'name' => $patient->name,
                'email' => $patient->email,
                'phone' => $patient->phone,
                'visits_count' => $group->count(),
                'last_visit' => $group->max(fn ($a) => $a->appointment_date?->toDateString()),
            ];
        })->values();

        return response()->json(['data' => $patients]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $doctor = $this->doctorOrFail($request);
        $validated = $request->validate([
            'bio' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'consultation_fee' => ['sometimes', 'numeric', 'min:0', 'max:10000'],
            'experience_years' => ['sometimes', 'integer', 'min:0', 'max:70'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'qualifications' => ['sometimes', 'string', 'max:255'],
            'license_number' => ['sometimes', 'string', 'max:100'],
        ]);

        // Edits affecting verified credentials require admin review
        $credentialFields = collect($validated)->only(['qualifications', 'license_number'])->filter()->all();
        if (! empty($credentialFields) && $doctor->verification_status === 'approved') {
            $doctor->pending_credential_review = true;
            $doctor->pending_changes = $credentialFields;
        }

        $doctor->fill(collect($validated)->only(['bio', 'consultation_fee', 'experience_years', 'city'])->all())->save();

        return response()->json([
            'message' => ! empty($credentialFields)
                ? 'Profile updated. Credential changes are queued for admin approval.'
                : 'Doctor profile updated successfully.',
            'data' => ApiFormatter::doctor($doctor->fresh(['user', 'specialization', 'clinics'])),
        ]);
    }
}
