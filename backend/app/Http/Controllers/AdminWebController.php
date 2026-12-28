<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\DoctorProfile;
use App\Models\Specialization;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\AppointmentNotification;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminWebController extends Controller
{
    public function showLogin(): View
    {
        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $creds = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($creds, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid admin credentials.'])->onlyInput('email');
        }

        if (! Auth::user()->isAdmin()) {
            Auth::logout();

            return back()->withErrors(['email' => 'Admin access only.']);
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function dashboard(): View
    {
        $stats = [
            'patients' => User::where('role', 'patient')->count(),
            'doctors' => DoctorProfile::count(),
            'verified_doctors' => DoctorProfile::where('verification_status', 'approved')->count(),
            'pending_doctors' => DoctorProfile::where('verification_status', 'pending')->count(),
            'clinics' => Clinic::count(),
            'appointments' => Appointment::count(),
            'today_appointments' => Appointment::whereDate('appointment_date', today())->count(),
            'cancelled_appointments' => Appointment::where('status', 'cancelled')->count(),
        ];

        $statusBreakdown = Appointment::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $recentAppointments = Appointment::with(['patient', 'doctor', 'clinic'])
            ->latest()
            ->limit(8)
            ->get();

        $pendingDoctors = DoctorProfile::with(['user', 'specialization'])
            ->where('verification_status', 'pending')
            ->get();

        return view('admin.dashboard', compact('stats', 'statusBreakdown', 'recentAppointments', 'pendingDoctors'));
    }

    public function doctors(): View
    {
        $doctors = DoctorProfile::with(['user', 'specialization', 'clinics'])->latest()->paginate(20);

        return view('admin.doctors', compact('doctors'));
    }

    public function approveDoctor(int $id): RedirectResponse
    {
        $doc = DoctorProfile::with('user')->findOrFail($id);
        $doc->update(['verification_status' => 'approved', 'verified_at' => now(), 'rejection_reason' => null]);
        $doc->user?->update(['status' => 'active']);
        $doc->user?->notify(new AppointmentNotification('Account Approved', 'Your doctor profile is now verified on MediBook.', 'doctor_approved'));

        return back()->with('success', "{$doc->professional_name} approved.");
    }

    public function rejectDoctor(Request $request, int $id): RedirectResponse
    {
        $doc = DoctorProfile::with('user')->findOrFail($id);
        $doc->update(['verification_status' => 'rejected', 'rejection_reason' => $request->input('reason', 'Rejected by admin')]);

        return back()->with('success', "{$doc->professional_name} rejected.");
    }

    public function suspendDoctor(int $id): RedirectResponse
    {
        $doc = DoctorProfile::with('user')->findOrFail($id);
        $doc->update(['verification_status' => 'suspended']);
        $doc->user?->update(['status' => 'suspended']);

        return back()->with('success', "{$doc->professional_name} suspended.");
    }

    public function patients(Request $request): View
    {
        $query = User::where('role', 'patient')->with(['patientProfile'])->withCount('patientAppointments');
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }
        $patients = $query->latest()->paginate(20);

        return view('admin.patients', compact('patients'));
    }

    public function togglePatientStatus(int $id): RedirectResponse
    {
        $patient = User::where('role', 'patient')->findOrFail($id);
        $patient->update(['status' => $patient->status === 'active' ? 'suspended' : 'active']);

        return back()->with('success', 'Patient account status updated.');
    }

    public function clinics(): View
    {
        $clinics = Clinic::withCount('doctors')->latest()->get();

        return view('admin.clinics', compact('clinics'));
    }

    public function storeClinic(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_hospital' => ['nullable'],
        ]);
        $data['is_hospital'] = $request->boolean('is_hospital');
        Clinic::create($data);

        return back()->with('success', 'Clinic created.');
    }

    public function deleteClinic(int $id): RedirectResponse
    {
        Clinic::findOrFail($id)->delete();

        return back()->with('success', 'Clinic deleted.');
    }

    public function specializations(): View
    {
        $specializations = Specialization::withCount('doctors')->latest()->get();

        return view('admin.specializations', compact('specializations'));
    }

    public function storeSpecialization(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:specializations,name'],
            'description' => ['nullable', 'string'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        Specialization::create($data);

        return back()->with('success', 'Specialization added.');
    }

    public function appointments(Request $request): View
    {
        $query = Appointment::with(['patient', 'doctor', 'clinic'])->orderByDesc('appointment_date');
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($date = $request->query('date')) {
            $query->whereDate('appointment_date', $date);
        }
        $appointments = $query->paginate(25);

        return view('admin.appointments', compact('appointments'));
    }

    public function cancelAppointment(int $id, BookingService $booking): RedirectResponse
    {
        $appt = Appointment::findOrFail($id);
        $booking->transitionStatus($appt, Auth::user(), 'cancelled', 'Cancelled by administrator');

        return back()->with('success', "Appointment {$appt->reference_number} cancelled.");
    }

    public function settings(): View
    {
        $settings = [
            'app_name' => SystemSetting::getValue('app_name', 'MediBook'),
            'contact_email' => SystemSetting::getValue('contact_email', 'support@medibook.test'),
            'contact_phone' => SystemSetting::getValue('contact_phone', ''),
            'cancellation_policy' => SystemSetting::getValue('cancellation_policy', ''),
            'default_slot_duration' => SystemSetting::getValue('default_slot_duration', '30'),
        ];

        return view('admin.settings', compact('settings'));
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        foreach (['app_name', 'contact_email', 'contact_phone', 'cancellation_policy', 'default_slot_duration'] as $key) {
            if ($request->has($key)) {
                SystemSetting::setValue($key, (string) $request->input($key));
            }
        }

        return back()->with('success', 'System settings saved.');
    }
}
