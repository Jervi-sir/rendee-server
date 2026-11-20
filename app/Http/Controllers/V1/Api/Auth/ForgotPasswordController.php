<?php

namespace App\Http\Controllers\V1\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ForgotPasswordController extends Controller
{
    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    private function msg(string $key, string $lang): string
    {
        $messages = [
            'account_not_found' => [
                'ar' => 'لم يتم العثور على أي حساب مرتبط برقم الهاتف أو البريد الإلكتروني المدخل.',
                'fr' => 'Aucun compte trouvé avec ce numéro de téléphone ou cet e-mail.',
                'en' => 'No account found with the provided phone number or email.',
            ],
            'otp_sent' => [
                'ar' => 'تم إرسال رمز التحقق بنجاح.',
                'fr' => 'Code de vérification envoyé avec succès.',
                'en' => 'Verification code sent successfully.',
            ],
            'user_not_found' => [
                'ar' => 'المستخدم غير موجود.',
                'fr' => 'Utilisateur introuvable.',
                'en' => 'User not found.',
            ],
            'otp_invalid' => [
                'ar' => 'رمز التحقق غير صحيح أو انتهت صلاحيته.',
                'fr' => 'Le code de vérification est invalide ou a expiré.',
                'en' => 'The verification code is invalid or has expired.',
            ],
            'otp_verified' => [
                'ar' => 'تم التحقق من الرمز بنجاح.',
                'fr' => 'Code vérifié avec succès.',
                'en' => 'Code verified successfully.',
            ],
            'reset_expired' => [
                'ar' => 'انتهت صلاحية جلسة إعادة تعيين كلمة المرور، يرجى إعادة المحاولة.',
                'fr' => 'La session de réinitialisation a expiré, veuillez réessayer.',
                'en' => 'Password reset session expired, please try again.',
            ],
            'password_reset' => [
                'ar' => 'تمت إعادة تعيين كلمة المرور بنجاح.',
                'fr' => 'Mot de passe réinitialisé avec succès.',
                'en' => 'Password reset successfully.',
            ],
        ];

        return $messages[$key][$lang] ?? $messages[$key]['ar'];
    }

    /**
     * Step 1: Send OTP code to email or phone number.
     * POST /api/v1/auth/forgot-password/send-otp
     *
     * Request JSON:
     * {
     *   "identifier": "0551111111" // or "email@example.com"
     * }
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);

        // Find user by phone_number or email
        $user = User::where('phone_number', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user) {
            $digitsOnly = preg_replace('/[^\d]/', '', $identifier);
            if (strlen($digitsOnly) >= 9) {
                $last9Digits = substr($digitsOnly, -9);
                $user = User::where('phone_number', 'like', "%{$last9Digits}")->first();
            }
        }

        if (! $user) {
            throw ValidationException::withMessages([
                'identifier' => [$this->msg('account_not_found', $lang)],
            ]);
        }

        // Generate 4-digit or 6-digit OTP code (e.g., 123456 or in local/dev test code: 1234)
        $otpCode = app()->environment('local', 'testing') ? '123456' : (string) random_int(100000, 999999);

        // Store OTP in cache for 15 minutes keyed by identifier
        $cacheKey = 'password_reset_otp_'.md5(strtolower($user->phone_number ?: $user->email));
        Cache::put($cacheKey, [
            'user_id' => $user->id,
            'otp' => $otpCode,
            'identifier' => $identifier,
        ], now()->addMinutes(15));

        return response()->json([
            'success' => true,
            'message' => $this->msg('otp_sent', $lang),
            'debug_otp' => app()->environment('local', 'testing') ? $otpCode : null,
            'identifier' => $identifier,
        ]);
    }

    /**
     * Step 2: Verify OTP code and issue a password reset token.
     * POST /api/v1/auth/forgot-password/verify-otp
     *
     * Request JSON:
     * {
     *   "identifier": "0551111111",
     *   "otp": "123456"
     * }
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'otp' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);

        $user = User::where('phone_number', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user) {
            $digitsOnly = preg_replace('/[^\d]/', '', $identifier);
            if (strlen($digitsOnly) >= 9) {
                $last9Digits = substr($digitsOnly, -9);
                $user = User::where('phone_number', 'like', "%{$last9Digits}")->first();
            }
        }

        if (! $user) {
            throw ValidationException::withMessages([
                'identifier' => [$this->msg('user_not_found', $lang)],
            ]);
        }

        $cacheKey = 'password_reset_otp_'.md5(strtolower($user->phone_number ?: $user->email));
        $cachedData = Cache::get($cacheKey);

        if (! $cachedData || $cachedData['otp'] !== trim($validated['otp'])) {
            throw ValidationException::withMessages([
                'otp' => [$this->msg('otp_invalid', $lang)],
            ]);
        }

        // Generate a reset verification token
        $resetToken = bin2hex(random_bytes(32));
        $resetCacheKey = 'password_reset_token_'.$resetToken;
        Cache::put($resetCacheKey, [
            'user_id' => $user->id,
        ], now()->addMinutes(30));

        // Invalidate the OTP
        Cache::forget($cacheKey);

        return response()->json([
            'success' => true,
            'message' => $this->msg('otp_verified', $lang),
            'reset_token' => $resetToken,
        ]);
    }

    /**
     * Step 3: Reset password with verified token.
     * POST /api/v1/auth/forgot-password/reset
     *
     * Request JSON:
     * {
     *   "reset_token": "...",
     *   "new_password": "newpassword123",
     *   "new_password_confirmation": "newpassword123"
     * }
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $validated = $request->validate([
            'reset_token' => ['required', 'string'],
            'new_password' => ['required', 'string', 'confirmed', Password::min(6)],
        ]);

        $resetCacheKey = 'password_reset_token_'.$validated['reset_token'];
        $cachedData = Cache::get($resetCacheKey);

        if (! $cachedData || empty($cachedData['user_id'])) {
            throw ValidationException::withMessages([
                'reset_token' => [$this->msg('reset_expired', $lang)],
            ]);
        }

        /** @var User|null $user */
        $user = User::find($cachedData['user_id']);
        if (! $user) {
            throw ValidationException::withMessages([
                'reset_token' => [$this->msg('user_not_found', $lang)],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
            'password_plaintext' => $validated['new_password'],
        ])->save();

        Cache::forget($resetCacheKey);

        // Automatically log in the user and return auth token
        $token = $user->createToken('linked-app')->plainTextToken;

        return response()->json(
            $user->formatAuthResponse($token, $this->msg('password_reset', $lang))
        );
    }
}
