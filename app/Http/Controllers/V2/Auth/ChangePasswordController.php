<?php

namespace App\Http\Controllers\V2\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class ChangePasswordController extends Controller
{
    /**
     * POST /api/v2/auth/change-password
     */
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $lang = $this->resolveLang($request);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'string', 'confirmed', Password::min(6)],
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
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
            'lang' => $lang,
            'message' => $this->msg('password_changed', $lang),
        ]);
    }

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
}
