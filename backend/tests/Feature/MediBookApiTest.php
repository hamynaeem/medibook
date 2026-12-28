<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\Specialization;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MediBookApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_patient_can_register_and_login(): void
    {
        $res = $this->postJson('/api/v1/register', [
            'name' => 'Test Patient',
            'email' => 'newpatient@medibook.test',
            'phone' => '03099999991',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => 'patient',
            'gender' => 'male',
            'city' => 'Lahore',
        ]);

        $res->assertCreated()
            ->assertJsonPath('user.role', 'patient')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email']]);

        $login = $this->postJson('/api/v1/login', [
            'login' => 'newpatient@medibook.test',
            'password' => 'Secret123!',
        ]);
        $login->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_doctor_registration_requires_admin_approval(): void
    {
        $spec = Specialization::first();
        $res = $this->postJson('/api/v1/register', [
            'name' => 'Pending Doctor',
            'email' => 'pendingdoc@medibook.test',
            'phone' => '03099999992',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => 'doctor',
            'specialization_id' => $spec->id,
            'qualifications' => 'MBBS',
            'license_number' => 'PMDC-TEST-9999',
        ]);

        $res->assertCreated()
            ->assertJsonPath('user.doctor_profile.verification_status', 'pending');

        $docId = $res->json('user.doctor_profile.id');
        // Not listed in public doctors before approval
        $this->getJson("/api/v1/doctors/{$docId}")->assertNotFound();

        // Patient cannot approve doctor
        $patient = User::where('email', 'patient1@medibook.test')->first();
        $this->actingAs($patient, 'sanctum')
            ->postJson("/api/v1/admin/doctors/{$docId}/approve")
            ->assertForbidden();

        // Admin can approve doctor
        $admin = User::where('email', 'admin@medibook.test')->first();
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/admin/doctors/{$docId}/approve")
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'approved');

        $this->getJson("/api/v1/doctors/{$docId}")->assertOk();
    }

    public function test_doctor_search_and_availability(): void
    {
        $res = $this->getJson('/api/v1/doctors?search=Cardiology');
        $res->assertOk()->assertJsonStructure(['data', 'meta']);

        $doc = DoctorProfile::where('verification_status', 'approved')->first();
        $clinic = $doc->clinics()->first();
        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->toDateString();

        $avail = $this->getJson("/api/v1/doctors/{$doc->id}/availability?clinic_id={$clinic->id}&date={$nextMonday}");
        $avail->assertOk()->assertJsonStructure(['slots']);
        $this->assertNotEmpty($avail->json('slots'));
    }

    public function test_booking_and_double_booking_prevention(): void
    {
        $patient1 = User::where('email', 'patient1@medibook.test')->first();
        $patient2 = User::where('email', 'patient2@medibook.test')->first();
        $doc = DoctorProfile::where('verification_status', 'approved')->first();
        $clinic = $doc->clinics()->first();
        $date = Carbon::now()->next(Carbon::TUESDAY)->toDateString();

        // First booking succeeds
        $first = $this->actingAs($patient1, 'sanctum')->postJson('/api/v1/appointments', [
            'doctor_id' => $doc->id,
            'clinic_id' => $clinic->id,
            'appointment_date' => $date,
            'start_time' => '10:30',
            'reason' => 'Annual heart checkup',
        ]);
        $first->assertCreated()->assertJsonPath('data.status', 'pending');
        $apptId = $first->json('data.id');

        // Second booking for SAME slot must fail (422)
        $dup = $this->actingAs($patient2, 'sanctum')->postJson('/api/v1/appointments', [
            'doctor_id' => $doc->id,
            'clinic_id' => $clinic->id,
            'appointment_date' => $date,
            'start_time' => '10:30',
        ]);
        $dup->assertUnprocessable();

        // Cancel frees the slot
        $this->actingAs($patient1, 'sanctum')
            ->postJson("/api/v1/appointments/{$apptId}/cancel", ['reason' => 'Change of plans'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        // Slot can now be booked again
        $rebook = $this->actingAs($patient2, 'sanctum')->postJson('/api/v1/appointments', [
            'doctor_id' => $doc->id,
            'clinic_id' => $clinic->id,
            'appointment_date' => $date,
            'start_time' => '10:30',
        ]);
        $rebook->assertCreated();
    }

    public function test_doctor_accept_complete_and_patient_review(): void
    {
        $patient = User::where('email', 'patient3@medibook.test')->first();
        $doc = DoctorProfile::where('verification_status', 'approved')->first();
        $clinic = $doc->clinics()->first();
        $date = Carbon::now()->next(Carbon::WEDNESDAY)->toDateString();

        $book = $this->actingAs($patient, 'sanctum')->postJson('/api/v1/appointments', [
            'doctor_id' => $doc->id,
            'clinic_id' => $clinic->id,
            'appointment_date' => $date,
            'start_time' => '11:00',
        ])->assertCreated();

        $id = $book->json('data.id');

        $this->actingAs($doc->user, 'sanctum')
            ->postJson("/api/v1/doctor/appointments/{$id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->actingAs($doc->user, 'sanctum')
            ->postJson("/api/v1/appointments/{$id}/complete")
            ->assertOk()
            ->assertJsonPath('data.status', 'completed');

        $this->actingAs($patient, 'sanctum')
            ->postJson("/api/v1/appointments/{$id}/review", [
                'rating' => 5,
                'comment' => 'Excellent consultation!',
            ])
            ->assertCreated();
    }

    public function test_doctor_schedule_conflict_is_rejected(): void
    {
        $doc = DoctorProfile::where('verification_status', 'approved')->first();
        $clinic = Clinic::first();

        // Seeded doctors already have Mon 09:00-17:00
        $res = $this->actingAs($doc->user, 'sanctum')->postJson('/api/v1/doctor/schedules', [
            'clinic_id' => $clinic->id,
            'day_of_week' => 1,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'slot_duration_minutes' => 30,
        ]);

        $res->assertUnprocessable();
    }

    public function test_admin_permissions_are_enforced(): void
    {
        $patient = User::where('email', 'patient1@medibook.test')->first();
        $this->actingAs($patient, 'sanctum')->getJson('/api/v1/admin/dashboard')->assertForbidden();

        $admin = User::where('email', 'admin@medibook.test')->first();
        $this->actingAs($admin, 'sanctum')->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['data' => ['total_patients', 'total_doctors', 'total_appointments']]);
    }
}
