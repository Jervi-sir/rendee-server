<?php

namespace App\Http\Controllers\V1\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ChangePasswordController extends Controller
{
    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }

    private function msg(string $key, string $lang): string
    {
        $messages = [
            'current_password_incorrect' => [
                'ar' => 'كلمة المرور الحالية غير صحيحة.',
                'fr' => 'Le mot de passe actuel est incorrect.',
                'en' => 'The current password is incorrect.',
            ],
            'password_changed' => [
                'ar' => 'تم تغيير كلمة المرور بنجاح.',
                'fr' => 'Mot de passe modifié avec succès.',
                'en' => 'Password changed successfully.',
            ],
        ];

        return $messages[$key][$lang] ?? $messages[$key]['ar'];
    }

    /**
     * POST /api/v1/auth/change-password
     *
     * Request JSON:
     * {
     *   "current_password": "password123",
     *   "new_password": "newpassword123",
     *   "new_password_confirmation": "newpassword123"
     * }
     */
    public function __invoke(Request $request): JsonResponse
    {
        $lang = $this->resolveLang($request);
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'confirmed', Password::min(6)],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! $user || ! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [$this->msg('current_password_incorrect', $lang)],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
            'password_plaintext' => $validated['new_password'],
        ])->save();

        return response()->json([
            'success' => true,
            'message' => $this->msg('password_changed', $lang),
        ]);
    }
}
