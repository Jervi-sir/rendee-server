<?php

namespace App\Http\Controllers\V1\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\Patient;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    /**
     * POST /api/v1/auth/register
     *
     * Request JSON:
     * {
     *   "phone_number": "0550000000",
     *   "password": "password123",
     *   "password_confirmation": "password123",
     *   "full_name": "Ahmed Benali",
     *   "user_role_code": "patient",
     *   "partner_type": "doctor",
     *   "email": "ahmed@example.com"
     * }
     *
     * Response JSON:
     * {
     *   "message": "Registration successful",
     *   "token_type": "Bearer",
     *   "access_token": "1|abcdef123456...",
     *   "user": {
     *     "id": 2,
     *     "user_role_code": "patient",
     *     "name": "Ahmed",
     *     "full_name": "Ahmed Benali",
     *     "phone_number": "0550000000",
     *     "profile_completed": false
     *   }
     * }
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'user_role_code' => ['required', 'string', 'in:patient,partner'],
            'partner_type' => ['nullable', 'string'],
            'profession_code' => ['nullable', 'string'],
            'name' => ['nullable', 'string', 'max:255'],
            'full_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'phone_number')],
            'phone' => ['nullable', 'string', 'max:50', Rule::unique('users', 'phone_number')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'profile_completed' => ['nullable', 'boolean'],
        ]);

        $phoneNumber = trim((string) ($validated['phone_number'] ?? $validated['phone'] ?? ''));

        if (! $phoneNumber) {
            return response()->json([
                'message' => 'The phone number field is required.',
                'errors' => ['phone_number' => ['The phone number field is required.']],
            ], 422);
        }

        $roleCode = $validated['user_role_code'];
        $partnerTypeInput = $validated['partner_type'] ?? null;

        // Ensure the role exists in the database
        UserRole::firstOrCreate(
            ['code' => $roleCode],
            [
                'en' => ucfirst($roleCode),
                'fr' => ucfirst($roleCode),
                'ar' => $roleCode,
            ]
        );

        $fullName = $validated['full_name'] ?? null;
        $name = $validated['name'] ?? null;
        $email = $validated['email'] ?? ($phoneNumber.'@rendee.local');

        $user = new User([
            'user_role_code' => $roleCode,
            'name' => $name ?: ($fullName ? Str::before($fullName, ' ') : $phoneNumber),
            'full_name' => $fullName,
            'email' => $email,
            'phone_number' => $phoneNumber,
            'password' => Hash::make($validated['password']),
            'password_plaintext' => $validated['password'],
            'profile_completed' => (bool) ($validated['profile_completed'] ?? false),
        ]);

        $user->save();

        // Create the associated role profile
        if ($roleCode === 'patient') {
            Patient::create(['user_id' => $user->id]);
        } elseif ($roleCode === 'partner') {
            $professionCode = $validated['profession_code'] ?? $partnerTypeInput ?? 'doctor';
            Partner::create([
                'user_id' => $user->id,
                'profession_code' => $professionCode,
                'name' => $user->full_name ?? $user->name,
                'is_available' => true,
                'is_active' => true,
            ]);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        // Save / update UserDevice if device details or push token are provided
        if ($request->filled('push_notification_token') || $request->filled('device_id')) {
            $deviceId = $request->input('device_id') ?? $request->input('device_name') ?? ('device-'.$user->id);
            \App\Models\UserDevice::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'device_id' => $deviceId,
                ],
                [
                    'device_name' => $request->input('device_name'),
                    'device_type' => $request->input('device_type'),
                    'device_model' => $request->input('device_model'),
                    'os_version' => $request->input('os_version'),
                    'app_version' => $request->input('app_version'),
                    'push_notification_token' => $request->input('push_notification_token'),
                    'push_notification_token_sandbox' => $request->input('push_notification_token_sandbox'),
                    'push_token_last_refreshed_at' => $request->filled('push_notification_token') ? now() : null,
                    'push_notifications_enabled' => $request->boolean('push_notifications_enabled', true),
                    'language' => $request->input('language', 'ar'),
                    'timezone' => $request->input('timezone', 'Africa/Algiers'),
                    'notification_preferences' => $request->input('notification_preferences'),
                    'last_active_at' => now(),
                    'last_logged_in_at' => now(),
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'is_active' => true,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Registration successful',
            'token_type' => 'Bearer',
            'access_token' => $token,
        ], 201);
    }
}
