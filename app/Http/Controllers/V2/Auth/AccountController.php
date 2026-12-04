<?php

namespace App\Http\Controllers\V2\Auth;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public const RECOVERY_WINDOW_DAYS = 30;

    /**
     * DELETE /api/v2/auth/account
     * Soft-delete the authenticated user's account and revoke active tokens.
     */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        $user->userDevice()->delete();
        $user->tokens()->delete();
        $user->delete();

        $deletedAt = $user->deleted_at ?? now();
        $permanentDeletionAt = $deletedAt->copy()->addDays(self::RECOVERY_WINDOW_DAYS);

        return response()->json([
            'success' => true,
            'message' => 'Account deleted successfully.',
            'deleted_at' => $deletedAt->toIso8601String(),
            'permanent_deletion_at' => $permanentDeletionAt->toIso8601String(),
            'recovery_window_days' => self::RECOVERY_WINDOW_DAYS,
        ]);
    }

    /**
     * POST /api/v2/auth/account/recover-request
     * Submit a phone number so support can call the user to recover a soft-deleted account.
     */
    public function requestRecovery(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone_number' => ['required', 'string', 'max:50'],
            'account_phone' => ['nullable', 'string', 'max:50'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? 'ar';
        $callbackPhone = trim($validated['phone_number']);
        $accountPhone = isset($validated['account_phone']) ? trim($validated['account_phone']) : $callbackPhone;

        $trashedUser = $this->findTrashedUserByPhone($accountPhone)
            ?? $this->findTrashedUserByPhone($callbackPhone);

        $details = $trashedUser
            ? sprintf(
                'Account recovery requested for user #%d (%s). Callback phone: %s. Deleted at: %s.',
                $trashedUser->id,
                $trashedUser->phone_number ?? $accountPhone,
                $callbackPhone,
                $trashedUser->deleted_at?->toIso8601String() ?? 'unknown'
            )
            : sprintf(
                'Account recovery requested for phone %s. Callback phone: %s.',
                $accountPhone,
                $callbackPhone
            );

        $supportMessage = SupportMessage::create([
            'user_id' => $trashedUser?->id,
            'user_role_code' => $trashedUser?->user_role_code,
            'name' => $trashedUser?->full_name ?? $trashedUser?->name,
            'email' => $trashedUser?->email,
            'phone' => $callbackPhone,
            'subject' => 'Account Recovery Request',
            'message' => $details,
            'status' => 'pending',
        ]);

        $messages = [
            'ar' => 'تم استلام طلب استرجاع الحساب بنجاح. سنتصل بك قريباً على هذا الرقم.',
            'fr' => 'Votre demande de récupération a bien été reçue. Nous vous appellerons bientôt à ce numéro.',
            'en' => 'Your account recovery request has been received. We will call you soon at this number.',
        ];

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $messages[$lang] ?? $messages['ar'],
            'data' => [
                'id' => $supportMessage->id,
                'status' => $supportMessage->status,
            ],
        ], 201);
    }

    private function findTrashedUserByPhone(string $phoneNumber): ?User
    {
        $user = User::onlyTrashed()->where('phone_number', $phoneNumber)->first();

        if (! $user) {
            $digitsOnly = preg_replace('/[^\d]/', '', $phoneNumber);
            if (strlen($digitsOnly) >= 9) {
                $last9Digits = substr($digitsOnly, -9);
                $user = User::onlyTrashed()->where('phone_number', 'like', "%{$last9Digits}")->first();
            }
        }

        return $user;
    }
}
