<?php

namespace App\Http\Controllers\V2\Auth;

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
    /**
     * POST /api/v2/auth/forgot-password/send-otp
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);
        $user = $this->findUserByIdentifier($identifier);

        if (! $user) {
            throw ValidationException::withMessages([
                'identifier' => [$this->msg('account_not_found', $lang)],
            ]);
        }

        $otpCode = app()->environment('local', 'testing') ? '123456' : (string) random_int(100000, 999999);
        $cacheKey = $this->otpCacheKey($user);

        Cache::put($cacheKey, [
            'user_id' => $user->id,
            'otp' => $otpCode,
            'identifier' => $identifier,
        ], now()->addMinutes(15));

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $this->msg('otp_sent', $lang),
            'debug_otp' => app()->environment('local', 'testing') ? $otpCode : null,
            'identifier' => $identifier,
        ]);
    }

    /**
     * POST /api/v2/auth/forgot-password/verify-otp
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'otp' => ['required', 'string'],
        ]);

        $identifier = trim($validated['identifier']);
        $user = $this->findUserByIdentifier($identifier);

        if (! $user) {
            throw ValidationException::withMessages([
                'identifier' => [$this->msg('user_not_found', $lang)],
            ]);
        }

        $cacheKey = $this->otpCacheKey($user);
        $cachedData = Cache::get($cacheKey);

        if (! $cachedData || $cachedData['otp'] !== trim($validated['otp'])) {
            throw ValidationException::withMessages([
                'otp' => [$this->msg('otp_invalid', $lang)],
            ]);
        }

        $resetToken = bin2hex(random_bytes(32));
        Cache::put('password_reset_token_'.$resetToken, [
            'user_id' => $user->id,
        ], now()->addMinutes(30));

        Cache::forget($cacheKey);

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $this->msg('otp_verified', $lang),
            'reset_token' => $resetToken,
        ]);
    }

    /**
     * POST /api/v2/auth/forgot-password/reset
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

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $this->msg('password_reset', $lang),
            'target' => $user->user_role_code,
            'token_type' => 'Bearer',
            'access_token' => $token,
        ]);
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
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

        return $user;
    }

    private function otpCacheKey(User $user): string
    {
        return 'password_reset_otp_'.md5(strtolower((string) ($user->phone_number ?: $user->email)));
    }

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
}
