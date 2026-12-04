<?php

namespace App\Http\Controllers\V2\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    /**
     * POST /api/v2/auth/login
     */
    public function store(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'phone_number' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $phoneNumber = trim($credentials['phone_number']);

        $user = User::withTrashed()->where('phone_number', $phoneNumber)->first();

        if (! $user) {
            $digitsOnly = preg_replace('/[^\d]/', '', $phoneNumber);
            if (strlen($digitsOnly) >= 9) {
                $last9Digits = substr($digitsOnly, -9);
                $user = User::withTrashed()->where('phone_number', 'like', "%{$last9Digits}")->first();
            }
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'phone_number' => ['The provided credentials are incorrect.'],
            ]);
        }

        if ($user->trashed()) {
            $deletedAt = $user->deleted_at ?? now();
            $permanentDeletionAt = $deletedAt->copy()->addDays(AccountController::RECOVERY_WINDOW_DAYS);
            $daysRemaining = (int) ceil(max(0, now()->floatDiffInDays($permanentDeletionAt, false)));

            return response()->json([
                'success' => false,
                'code' => 'ACCOUNT_DELETED',
                'message' => 'This account has been deleted.',
                'deleted_at' => $deletedAt->toIso8601String(),
                'permanent_deletion_at' => $permanentDeletionAt->toIso8601String(),
                'days_remaining' => $daysRemaining,
                'recovery_window_days' => AccountController::RECOVERY_WINDOW_DAYS,
                'can_recover' => $daysRemaining > 0,
                'phone_number' => $user->phone_number,
            ], 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Logged in successfully.',
            'target' => $user->user_role_code,
            'token_type' => 'Bearer',
            'access_token' => $token,
        ]);
    }
}
