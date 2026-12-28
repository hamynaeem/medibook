<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiFormatter;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\DoctorProfile;
use App\Models\Specialization;
use App\Models\User;
use App\Notifications\AppointmentNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminApiController extends Controller
{
    public function dashboard(): JsonResponse
    {
        return response()->json([
            'data' => [
                'total_patients' => User::where('role', 'patient')->count(),
                'total_doctors' => DoctorProfile::count(),
                'verified_doctors' => DoctorProfile::where('verification_status', 'approved')->count(),
                'pending_doctors' => DoctorProfile::where('verification_status', 'pending')->count(),
                'total_clinics' => Clinic::count(),
                'total_appointments' => Appointment::count(),
                'today_appointments' => Appointment::whereDate('appointment_date', today())->count(),
                'cancelled_appointments' => Appointment::where('status', 'cancelled')->count(),
            ],
        ]);
    }

    public function doctors(): JsonResponse
    {
        $docs = DoctorProfile::with(['user', 'specialization', 'clinics'])->latest()->get();

        return response()->json(['data' => $docs->map(fn ($d) => ApiFormatter::doctor($d))->values()]);
    }

    public function approveDoctor(int $id): JsonResponse
    {
        $doc = DoctorProfile::with('user')->findOrFail($id);
        $doc->update(['verification_status' => 'approved', 'verified_at' => now(), 'rejection_reason' => null]);
        $doc->user?->update(['status' => 'active']);
        $doc->user?->notify(new AppointmentNotification('Account Approved', 'Your MediBook doctor profile is now verified and accepting bookings.', 'doctor_approved'));

        return response()->json(['message' => 'Doctor approved successfully.', 'data' => ApiFormatter::doctor($doc->fresh())]);
    }

    public function rejectDoctor(Request $request, int $id): JsonResponse
    {
        $doc = DoctorProfile::with('user')->findOrFail($id);
        $reason = $request->input('reason', 'Verification documents did not meet requirements.');
        $doc->update(['verification_status' => 'rejected', 'rejection_reason' => $reason]);
        $doc->user?->notify(new AppointmentNotification('Application Rejected', "Reason: {$reason}", 'doctor_rejected'));

        return response()->json(['message' => 'Doctor application rejected.']);
    }

    public function patients(): JsonResponse
    {
        $patients = User::where('role', 'patient')->with('patientProfile')->latest()->get();

        return response()->json(['data' => $patients->map(fn ($u) => ApiFormatter::user($u))->values()]);
    }

    public function appointments(Request $request): JsonResponse
    {
        $query = Appointment::with(['doctor.user', 'doctor.specialization', 'clinic', 'patient', 'review'])->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        return response()->json(['data' => $query->get()->map(fn ($a) => ApiFormatter::appointment($a))->values()]);
    }

    public function clinics(): JsonResponse
    {
        return response()->json(['data' => Clinic::latest()->get()->map(fn ($c) => ApiFormatter::clinic($c))->values()]);
    }

    public function storeClinic(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'is_hospital' => ['boolean'],
        ]);

        return response()->json(['data' => ApiFormatter::clinic(Clinic::create($data))], 201);
    }

    public function updateClinic(Request $request, int $id): JsonResponse
    {
        $clinic = Clinic::findOrFail($id);
        $clinic->update($request->only(['name', 'city', 'address', 'phone', 'email', 'is_hospital', 'is_active']));

        return response()->json(['data' => ApiFormatter::clinic($clinic->fresh())]);
    }

    public function destroyClinic(int $id): JsonResponse
    {
        Clinic::findOrFail($id)->delete();

        return response()->json(['message' => 'Clinic deleted.']);
    }

    public function specializations(): JsonResponse
    {
        return response()->json(['data' => Specialization::all()->map(fn ($s) => ApiFormatter::specialization($s))->values()]);
    }

    public function storeSpecialization(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:specializations,name'],
            'description' => ['nullable', 'string'],
        ]);
        $data['slug'] = Str::slug($data['name']);

        return response()->json(['data' => ApiFormatter::specialization(Specialization::create($data))], 201);
    }

    public function updateSpecialization(Request $request, int $id): JsonResponse
    {
        $spec = Specialization::findOrFail($id);
        $spec->update($request->only(['name', 'description', 'is_active']));

        return response()->json(['data' => ApiFormatter::specialization($spec->fresh())]);
    }

    public function destroySpecialization(int $id): JsonResponse
    {
        Specialization::findOrFail($id)->delete();

        return response()->json(['message' => 'Specialization deleted.']);
    }

    public function reports(): JsonResponse
    {
        $byStatus = Appointment::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'data' => [
                'appointments_by_status' => $byStatus,
                'total_revenue_completed' => (float) Appointment::where('status', 'completed')->sum('consultation_fee'),
            ],
        ]);
    }
}
