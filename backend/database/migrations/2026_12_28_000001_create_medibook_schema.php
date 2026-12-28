<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extend users table with role, phone, status, avatar, timezone, softDeletes
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->unique()->after('email');
            $table->enum('role', ['patient', 'doctor', 'admin'])->default('patient')->after('password');
            $table->enum('status', ['active', 'pending', 'suspended'])->default('active')->after('role');
            $table->string('avatar_path')->nullable()->after('status');
            $table->string('timezone', 64)->default('UTC')->after('avatar_path');
            $table->string('fcm_token')->nullable()->after('timezone');
            $table->softDeletes();
            $table->index(['role', 'status']);
        });

        Schema::create('specializations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->string('slug', 140)->unique();
            $table->string('icon', 80)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('clinics', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('city', 100)->index();
            $table->string('address', 255);
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_hospital')->default(false);
            $table->string('image_url')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('patient_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('address', 255)->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->string('emergency_contact', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('professional_name', 180);
            $table->string('qualifications', 255)->nullable();
            $table->unsignedInteger('experience_years')->default(0);
            $table->decimal('consultation_fee', 10, 2)->default(0);
            $table->text('bio')->nullable();
            $table->string('license_number', 100)->nullable()->unique();
            $table->string('city', 100)->nullable()->index();
            $table->enum('verification_status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->boolean('pending_credential_review')->default(false);
            $table->json('pending_changes')->nullable();
            $table->decimal('average_rating', 3, 2)->default(0)->index();
            $table->unsignedInteger('total_reviews')->default(0);
            $table->unsignedInteger('total_appointments')->default(0)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('doctor_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctor_profiles')->cascadeOnDelete();
            $table->string('document_type', 80); // license, degree, id_card
            $table->string('file_path');
            $table->string('original_name')->nullable();
            $table->enum('status', ['pending', 'verified', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('doctor_clinics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctor_profiles')->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->decimal('clinic_fee', 10, 2)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->unique(['doctor_id', 'clinic_id']);
        });

        Schema::create('doctor_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctor_profiles')->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sunday ... 6 = Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_duration_minutes')->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['doctor_id', 'clinic_id', 'day_of_week']);
        });

        Schema::create('schedule_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('doctor_schedules')->cascadeOnDelete();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('label', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('schedule_exceptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doctor_id')->constrained('doctor_profiles')->cascadeOnDelete();
            $table->foreignId('clinic_id')->nullable()->constrained()->nullOnDelete();
            $table->date('exception_date')->index();
            $table->boolean('is_unavailable')->default(true);
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 32)->unique();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctor_profiles')->cascadeOnDelete();
            $table->foreignId('clinic_id')->constrained()->cascadeOnDelete();
            $table->date('appointment_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('timezone', 64)->default('UTC');
            $table->decimal('consultation_fee', 10, 2)->default(0);
            $table->enum('status', ['pending', 'confirmed', 'rejected', 'cancelled', 'completed', 'no_show'])
                ->default('pending')
                ->index();
            $table->text('reason')->nullable();
            $table->text('status_reason')->nullable();
            // Unique nullable key populated while status is active (pending/confirmed/completed/no_show),
            // cleared to NULL when cancelled/rejected so slot can be re-booked safely without double-booking.
            $table->string('active_slot_key', 100)->nullable()->unique();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['doctor_id', 'appointment_date', 'status']);
            $table->index(['patient_id', 'status']);
        });

        Schema::create('appointment_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctor_profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->text('comment')->nullable();
            $table->timestamps();
            $table->index(['doctor_id', 'rating']);
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('doctor_id')->constrained('doctor_profiles')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'doctor_id']);
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('health_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('category', 80)->default('Wellness');
            $table->text('summary');
            $table->string('read_time', 30)->default('3 min read');
            $table->date('published_date');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_articles');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('favorites');
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('appointment_status_logs');
        Schema::dropIfExists('appointments');
        Schema::dropIfExists('schedule_exceptions');
        Schema::dropIfExists('schedule_breaks');
        Schema::dropIfExists('doctor_schedules');
        Schema::dropIfExists('doctor_clinics');
        Schema::dropIfExists('doctor_documents');
        Schema::dropIfExists('doctor_profiles');
        Schema::dropIfExists('patient_profiles');
        Schema::dropIfExists('clinics');
        Schema::dropIfExists('specializations');
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['phone', 'role', 'status', 'avatar_path', 'timezone', 'fcm_token']);
        });
    }
};
