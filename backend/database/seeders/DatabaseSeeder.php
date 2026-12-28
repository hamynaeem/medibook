<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentStatusLog;
use App\Models\Clinic;
use App\Models\DoctorProfile;
use App\Models\DoctorSchedule;
use App\Models\HealthArticle;
use App\Models\PatientProfile;
use App\Models\Review;
use App\Models\ScheduleBreak;
use App\Models\Specialization;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // System settings
        $settings = [
            'app_name' => 'MediBook',
            'contact_email' => 'support@medibook.test',
            'contact_phone' => '+92-42-000-0000',
            'cancellation_policy' => 'Patients may cancel or reschedule up to 4 hours before the appointment time.',
            'default_slot_duration' => '30',
            'notifications_enabled' => '1',
        ];
        foreach ($settings as $key => $value) {
            SystemSetting::setValue($key, $value);
        }

        // Demo Admin (Development Only - never use default creds in production)
        $admin = User::updateOrCreate(
            ['email' => 'admin@medibook.test'],
            [
                'name' => 'MediBook Demo Admin',
                'phone' => '03000000001',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'status' => 'active',
                'timezone' => 'Asia/Karachi',
                'email_verified_at' => now(),
            ]
        );

        // 8 Specializations
        $specData = [
            ['Cardiology', 'cardiology', 'Heart, blood vessel, and cardiovascular care.'],
            ['Dermatology', 'dermatology', 'Skin, hair, and nail diagnostics and treatment.'],
            ['Pediatrics', 'pediatrics', 'Comprehensive care for infants, children, and teens.'],
            ['Neurology', 'neurology', 'Brain, spine, and nervous system specialists.'],
            ['Orthopedics', 'orthopedics', 'Bones, joints, ligaments, and sports medicine.'],
            ['Dentistry', 'dentistry', 'Oral health, preventive, and cosmetic dentistry.'],
            ['Ophthalmology', 'ophthalmology', 'Eye health, vision correction, and surgery.'],
            ['General Medicine', 'general-medicine', 'Primary care and internal medicine consultations.'],
        ];
        $specializations = collect($specData)->map(fn ($s) => Specialization::updateOrCreate(
            ['slug' => $s[1]],
            ['name' => $s[0], 'icon' => $s[1], 'description' => $s[2], 'is_active' => true]
        ));

        // 5 Fictional Clinics / Hospitals
        $clinicData = [
            ['Crescent Heart & Medical Center', 'Lahore', '14-B Gulberg III, Main Boulevard', '+92-42-111-222-001', true],
            ['Horizon Family Clinic', 'Lahore', '88-C DHA Phase 5, Commercial Area', '+92-42-111-222-002', false],
            ['Apex City Hospital', 'Karachi', 'Plot 22, Clifton Block 4', '+92-21-111-222-003', true],
            ['Margalla Wellness Clinic', 'Islamabad', 'Street 12, F-7/2 Markaz', '+92-51-111-222-004', false],
            ['Indus Care International Hospital', 'Islamabad', 'Sector G-8/4, Healthcare Avenue', '+92-51-111-222-005', true],
        ];
        $clinics = collect($clinicData)->map(fn ($c) => Clinic::updateOrCreate(
            ['name' => $c[0]],
            [
                'city' => $c[1],
                'address' => $c[2],
                'phone' => $c[3],
                'email' => Str::slug($c[0]).'@medibook.test',
                'is_hospital' => $c[4],
                'is_active' => true,
            ]
        ));

        // 15 Fictional Doctors
        $doctorNames = [
            ['Dr. Amina Farooq', 'MBBS, FCPS (Cardiology)', 14, 65, 'Senior interventional cardiologist focused on preventive heart care.'],
            ['Dr. Bilal Mahmood', 'MBBS, MD (Dermatology)', 10, 45, 'Specialist in clinical dermatology, eczema, and laser therapy.'],
            ['Dr. Sana Tariq', 'MBBS, DCH, FCPS (Pediatrics)', 11, 40, 'Dedicated pediatrician caring for newborns and adolescents.'],
            ['Dr. Kamran Siddiqui', 'MBBS, MRCP (Neurology)', 16, 70, 'Neurologist experienced in migraine, stroke, and epilepsy care.'],
            ['Dr. Hina Qureshi', 'MBBS, MS (Orthopedics)', 9, 55, 'Orthopedic surgeon specializing in knee and sports injuries.'],
            ['Dr. Omar Rashid', 'BDS, FCPS (Orthodontics)', 8, 35, 'Cosmetic dentist and orthodontist focused on gentle patient care.'],
            ['Dr. Nadia Hussain', 'MBBS, FRCS (Ophthalmology)', 13, 50, 'Eye surgeon specializing in cataract and retinal diagnostics.'],
            ['Dr. Faisal Iqbal', 'MBBS, MRCGP', 12, 30, 'Experienced family physician offering holistic primary care.'],
            ['Dr. Zara Sheikh', 'MBBS, FCPS (Cardiology)', 7, 55, 'Cardiologist focused on women’s heart health and echocardiography.'],
            ['Dr. Usman Malik', 'MBBS, FCPS (Dermatology)', 6, 40, 'Board-certified dermatologist treating acne and allergic conditions.'],
            ['Dr. Maryam Raza', 'MBBS, FCPS (Pediatrics)', 15, 48, 'Consultant pediatrician known for thorough family consultations.'],
            ['Dr. Salman Ahmed', 'MBBS, FCPS (Neurology)', 10, 62, 'Neurologist with a focus on sleep disorders and neuropathy.'],
            ['Dr. Ayesha Nawaz', 'MBBS, FCPS (Orthopedics)', 11, 58, 'Joint replacement and rehabilitation specialist.'],
            ['Dr. Danish Javed', 'BDS, MDS', 5, 32, 'Restorative dentistry specialist (pending demo verification).'],
            ['Dr. Farah Latif', 'MBBS, FCPS (Medicine)', 8, 38, 'Internal medicine specialist (pending demo verification).'],
        ];

        $doctors = collect();
        foreach ($doctorNames as $idx => $d) {
            $num = $idx + 1;
            $isApproved = $num <= 13;
            $spec = $specializations[$idx % $specializations->count()];
            $primaryClinic = $clinics[$idx % $clinics->count()];
            $secondaryClinic = $clinics[($idx + 1) % $clinics->count()];

            $user = User::updateOrCreate(
                ['email' => "doctor{$num}@medibook.test"],
                [
                    'name' => $d[0],
                    'phone' => sprintf('0301000%04d', $num),
                    'password' => Hash::make('password'),
                    'role' => 'doctor',
                    'status' => $isApproved ? 'active' : 'pending',
                    'timezone' => 'Asia/Karachi',
                    'email_verified_at' => now(),
                ]
            );

            $profile = DoctorProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'specialization_id' => $spec->id,
                    'professional_name' => $d[0],
                    'qualifications' => $d[1],
                    'experience_years' => $d[2],
                    'consultation_fee' => $d[3],
                    'bio' => '[DEMO FICTIONAL] '.$d[4],
                    'license_number' => sprintf('PMDC-DEMO-%04d', $num),
                    'city' => $primaryClinic->city,
                    'verification_status' => $isApproved ? 'approved' : 'pending',
                    'verified_at' => $isApproved ? now()->subDays(30 - $idx) : null,
                ]
            );

            $profile->clinics()->sync([
                $primaryClinic->id => ['clinic_fee' => $d[3], 'is_primary' => true],
                $secondaryClinic->id => ['clinic_fee' => $d[3] + 5, 'is_primary' => false],
            ]);

            // Create schedules Mon-Sat across primary & secondary clinics
            foreach ([1, 2, 3, 4, 5] as $day) {
                $sched = DoctorSchedule::updateOrCreate(
                    ['doctor_id' => $profile->id, 'clinic_id' => $primaryClinic->id, 'day_of_week' => $day],
                    ['start_time' => '09:00:00', 'end_time' => '17:00:00', 'slot_duration_minutes' => 30, 'is_active' => true]
                );
                ScheduleBreak::firstOrCreate(
                    ['schedule_id' => $sched->id, 'start_time' => '13:00:00'],
                    ['end_time' => '14:00:00', 'label' => 'Lunch Break']
                );
            }
            DoctorSchedule::updateOrCreate(
                ['doctor_id' => $profile->id, 'clinic_id' => $secondaryClinic->id, 'day_of_week' => 6],
                ['start_time' => '10:00:00', 'end_time' => '15:00:00', 'slot_duration_minutes' => 30, 'is_active' => true]
            );

            $doctors->push($profile);
        }

        // 20 Fictional Demo Patients
        $patientNames = [
            'Ali Hassan', 'Fatima Zahra', 'Ahmed Raza', 'Zainab Noor', 'Hamza Tariq',
            'Sadia Malik', 'Imran Khan', 'Areeba Shah', 'Saad Qureshi', 'Mahnoor Siddiqui',
            'Talha Naveed', 'Kiran Fatima', 'Waqas Ali', 'Hira Mahmood', 'Junaid Iqbal',
            'Nimra Aslam', 'Rizwan Ahmed', 'Sana Javed', 'Fahad Sheikh', 'Aqsa Yousaf',
        ];
        $cities = ['Lahore', 'Karachi', 'Islamabad'];
        $patients = collect();
        foreach ($patientNames as $idx => $name) {
            $num = $idx + 1;
            $user = User::updateOrCreate(
                ['email' => "patient{$num}@medibook.test"],
                [
                    'name' => $name,
                    'phone' => sprintf('0302000%04d', $num),
                    'password' => Hash::make('password'),
                    'role' => 'patient',
                    'status' => 'active',
                    'timezone' => 'Asia/Karachi',
                    'email_verified_at' => now(),
                ]
            );
            PatientProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'gender' => $idx % 2 === 0 ? 'male' : 'female',
                    'date_of_birth' => Carbon::create(1985 + ($idx % 18), ($idx % 12) + 1, ($idx % 25) + 1)->toDateString(),
                    'city' => $cities[$idx % count($cities)],
                    'address' => "House {$num}, Demo Street, ".$cities[$idx % count($cities)],
                    'blood_group' => ['A+', 'B+', 'O+', 'AB+'][$idx % 4],
                ]
            );
            $patients->push($user);
        }

        // Sample Appointments & Reviews (only seed if empty so re-seeding is idempotent)
        if (Appointment::count() === 0) {
            $approvedDoctors = $doctors->where('verification_status', 'approved')->values();
            $sampleComments = [
                'Very attentive doctor, explained everything clearly.',
                'Short waiting time and thorough diagnosis.',
                'Warm and professional consultation. Highly recommended!',
                'Helpful follow-up plan and clear medication instructions.',
                'Great clinic environment and caring staff.',
            ];

            for ($i = 0; $i < 24; $i++) {
                $doc = $approvedDoctors[$i % $approvedDoctors->count()];
                $patient = $patients[$i % $patients->count()];
                $clinic = $doc->clinics()->first();
                $status = match ($i % 4) {
                    0 => 'completed',
                    1 => 'confirmed',
                    2 => 'pending',
                    default => 'cancelled',
                };
                $date = $status === 'completed'
                    ? Carbon::today()->subDays(($i % 10) + 1)
                    : Carbon::today()->addDays(($i % 7) + 1);
                // Ensure weekday
                if ($date->isWeekend()) {
                    $date->addDays(2);
                }
                $hour = 9 + ($i % 3);
                $startTime = sprintf('%02d:00:00', $hour);
                $endTime = sprintf('%02d:30:00', $hour);
                $dateStr = $date->toDateString();
                $slotKey = in_array($status, Appointment::ACTIVE_STATUSES, true)
                    ? Appointment::buildSlotKey($doc->id, $dateStr, $startTime)
                    : null;

                $appt = Appointment::create([
                    'reference_number' => 'MB-'.strtoupper(Str::random(8)),
                    'patient_id' => $patient->id,
                    'doctor_id' => $doc->id,
                    'clinic_id' => $clinic->id,
                    'appointment_date' => $dateStr,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'timezone' => 'Asia/Karachi',
                    'consultation_fee' => $doc->consultation_fee,
                    'status' => $status,
                    'reason' => 'Routine consultation and check-up',
                    'status_reason' => $status === 'cancelled' ? 'Schedule conflict' : null,
                    'active_slot_key' => $slotKey,
                    'cancelled_at' => $status === 'cancelled' ? now() : null,
                    'completed_at' => $status === 'completed' ? now()->subDays(1) : null,
                ]);

                AppointmentStatusLog::create([
                    'appointment_id' => $appt->id,
                    'changed_by' => $patient->id,
                    'from_status' => null,
                    'to_status' => $status,
                    'note' => 'Seeded demo appointment',
                ]);

                if ($status === 'completed') {
                    Review::create([
                        'appointment_id' => $appt->id,
                        'patient_id' => $patient->id,
                        'doctor_id' => $doc->id,
                        'rating' => $i % 3 === 0 ? 5 : 4,
                        'comment' => $sampleComments[$i % count($sampleComments)],
                    ]);
                }
            }

            foreach ($approvedDoctors as $doc) {
                $doc->recalculateRating();
                $doc->forceFill(['total_appointments' => $doc->appointments()->count()])->save();
            }
        }

        // Health Articles
        $articles = [
            ['5 Daily Habits for a Stronger Heart', 'Cardiology', 'Simple walking, hydration, and sleep routines backed by cardiologists.', '4 min read'],
            ['When to See a Dermatologist Early', 'Dermatology', 'Warning signs for persistent rashes, moles, and seasonal skin allergies.', '3 min read'],
            ['Child Immunization Checklist', 'Pediatrics', 'A clear guide for parents tracking routine vaccinations from birth to age 12.', '5 min read'],
            ['Managing Digital Eye Strain', 'Ophthalmology', 'Practical 20-20-20 rules and ergonomic tips for screen-heavy workdays.', '3 min read'],
        ];
        foreach ($articles as $a) {
            HealthArticle::updateOrCreate(
                ['title' => $a[0]],
                [
                    'category' => $a[1],
                    'summary' => $a[2],
                    'read_time' => $a[3],
                    'published_date' => now()->toDateString(),
                    'is_published' => true,
                ]
            );
        }

        unset($admin);
    }
}
