<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiFormatter;
use App\Models\Appointment;
use App\Models\Review;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    public function __construct(private readonly BookingService $booking) {}

    public function index(Request $request): JsonResponse
    {
        $query = Appointment::query()
            ->with(['doctor.user', 'doctor.specialization', 'clinic', 'patient', 'review'])
            ->where('patient_id', $request->user()->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json([
            'data' => $query->get()->map(fn ($a) => ApiFormatter::appointment($a))->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'doctor_id' => ['required', 'exists:doctor_profiles,id'],
            'clinic_id' => ['required', 'exists:clinics,id'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $appointment = $this->booking->book($request->user(), $validated);

        return response()->json([
            'message' => 'Appointment booked successfully.',
            'data' => ApiFormatter::appointment($appointment),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $appt = Appointment::with(['doctor.user', 'doctor.specialization', 'clinic', 'patient', 'review'])->findOrFail($id);
        $user = $request->user();

        if ($user->id !== $appt->patient_id && $user->doctorProfile?->id !== $appt->doctor_id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        return response()->json(['data' => ApiFormatter::appointment($appt)]);
    }

    public function cancel(Request $request, int $id): JsonResponse
    {
        $appt = Appointment::findOrFail($id);
        $user = $request->user();

        if ($user->id !== $appt->patient_id && $user->doctorProfile?->id !== $appt->doctor_id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (! in_array($appt->status, ['pending', 'confirmed'], true)) {
            return response()->json(['message' => 'This appointment cannot be cancelled.'], 422);
        }

        $reason = $request->input('reason', 'Cancelled by '.$user->role);
        $updated = $this->booking->transitionStatus($appt, $user, 'cancelled', $reason);

        return response()->json([
            'message' => 'Appointment cancelled successfully.',
            'data' => ApiFormatter::appointment($updated),
        ]);
    }

    public function reschedule(Request $request, int $id): JsonResponse
    {
        $appt = Appointment::findOrFail($id);
        $user = $request->user();

        if ($user->id !== $appt->patient_id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'string'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $this->booking->reschedule(
            $appt,
            $user,
            $validated['appointment_date'],
            $validated['start_time'],
            $validated['reason'] ?? null
        );

        return response()->json([
            'message' => 'Appointment rescheduled successfully.',
            'data' => ApiFormatter::appointment($updated),
        ]);
    }

    public function complete(Request $request, int $id): JsonResponse
    {
        $appt = Appointment::findOrFail($id);
        $user = $request->user();

        if ($user->doctorProfile?->id !== $appt->doctor_id && ! $user->isAdmin()) {
            return response()->json(['message' => 'Only the assigned doctor or admin can mark an appointment completed.'], 403);
        }

        $updated = $this->booking->transitionStatus($appt, $user, 'completed', 'Completed by '.$user->name);

        return response()->json([
            'message' => 'Appointment marked as completed.',
            'data' => ApiFormatter::appointment($updated),
        ]);
    }

    public function review(Request $request, int $id): JsonResponse
    {
        $appt = Appointment::findOrFail($id);
        $user = $request->user();

        if ($user->id !== $appt->patient_id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($appt->status !== 'completed') {
            return response()->json(['message' => 'Reviews can only be submitted after completed appointments.'], 422);
        }

        if ($appt->review()->exists()) {
            return response()->json(['message' => 'You have already reviewed this appointment.'], 422);
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $review = Review::create([
            'appointment_id' => $appt->id,
            'patient_id' => $user->id,
            'doctor_id' => $appt->doctor_id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        $appt->doctor->recalculateRating();

        return response()->json([
            'message' => 'Thank you for your review!',
            'data' => ApiFormatter::review($review->load('patient')),
        ], 201);
    }

    public function notifications(Request $request): JsonResponse
    {
        $items = $request->user()->notifications()->latest()->limit(50)->get()->map(fn ($n) => [
            'id' => $n->id,
            'title' => $n->data['title'] ?? 'Notification',
            'body' => $n->data['body'] ?? '',
            'type' => $n->data['type'] ?? 'info',
            'read_at' => $n->read_at?->toIso8601String(),
            'created_at' => $n->created_at?->diffForHumans(),
        ]);

        return response()->json(['data' => $items]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['message' => 'All notifications marked as read.']);
    }
}
