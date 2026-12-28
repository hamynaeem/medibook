<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ApiFormatter;
use App\Models\DoctorProfile;
use App\Models\PatientProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['required', 'string', 'min:7', 'max:30', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['patient', 'doctor'])],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date'],
            'city' => ['nullable', 'string', 'max:100'],
            'specialization_id' => ['nullable', 'exists:specializations,id'],
            'qualifications' => ['nullable', 'string', 'max:255'],
            'license_number' => ['nullable', 'string', 'max:100', 'unique:doctor_profiles,license_number'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:70'],
            'consultation_fee' => ['nullable', 'numeric', 'min:0', 'max:10000'],
        ]);

        $user = DB::transaction(function () use ($validated) {
            $role = $validated['role'];
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => Hash::make($validated['password']),
                'role' => $role,
                'status' => $role === 'doctor' ? 'pending' : 'active',
                'timezone' => 'Asia/Karachi',
            ]);

            if ($role === 'patient') {
                PatientProfile::create([
                    'user_id' => $user->id,
                    'gender' => $validated['gender'] ?? null,
                    'date_of_birth' => $validated['date_of_birth'] ?? null,
                    'city' => $validated['city'] ?? null,
                ]);
            } else {
                DoctorProfile::create([
                    'user_id' => $user->id,
                    'specialization_id' => $validated['specialization_id'] ?? null,
                    'professional_name' => str_starts_with($validated['name'], 'Dr.') ? $validated['name'] : 'Dr. '.$validated['name'],
                    'qualifications' => $validated['qualifications'] ?? null,
                    'license_number' => $validated['license_number'] ?? null,
                    'experience_years' => $validated['experience_years'] ?? 0,
                    'consultation_fee' => $validated['consultation_fee'] ?? 0,
                    'city' => $validated['city'] ?? null,
                    'verification_status' => 'pending',
                ]);
            }

            return $user;
        });

        $token = $user->createToken('medibook-mobile')->plainTextToken;

        return response()->json([
            'message' => $user->isDoctor()
                ? 'Doctor registration submitted. Admin approval is required before receiving bookings.'
                : 'Account created successfully.',
            'token' => $token,
            'user' => ApiFormatter::user($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $identifier = trim($validated['login']);
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials. Please check your email/phone and password.'], 401);
        }

        if ($user->status === 'suspended') {
            return response()->json(['message' => 'Your account has been suspended. Please contact support.'], 403);
        }

        $token = $user->createToken('medibook-mobile')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'token' => $token,
            'user' => ApiFormatter::user($user),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => ApiFormatter::user($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:150'],
            'phone' => ['sometimes', 'string', 'max:30', Rule::unique('users', 'phone')->ignore($user->id)],
            'city' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'fcm_token' => ['nullable', 'string', 'max:255'],
        ]);

        $user->fill(collect($validated)->only(['name', 'phone', 'fcm_token'])->all())->save();

        if ($user->isPatient()) {
            $user->patientProfile()->updateOrCreate(
                ['user_id' => $user->id],
                collect($validated)->only(['city', 'gender', 'date_of_birth', 'address', 'blood_group'])->all()
            );
        }

        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => ApiFormatter::user($user->fresh()),
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            return response()->json(['message' => 'Current password is incorrect.'], 422);
        }

        $user->update(['password' => Hash::make($validated['password'])]);

        return response()->json(['message' => 'Password changed successfully.']);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        // Always return generic message to avoid user enumeration
        $exists = User::where('email', $request->email)->exists();
        if ($exists) {
            Password::sendResetLink($request->only('email'));
        }

        return response()->json([
            'message' => 'If an account matches that email, password reset instructions have been sent.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json(['message' => 'Password has been reset successfully.'])
            : response()->json(['message' => __($status)], 422);
    }
}
