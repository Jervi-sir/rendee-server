<?php

namespace App\Http\Controllers\V2\Commons;

use App\Http\Controllers\Controller;
use App\Models\SupportMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupprtMessageController extends Controller
{
    /**
     * GET /api/v2/support-messages/info
     *
     * Returns optional support contact channels (phone, email) for the requested target role.
     */
    public function info(Request $request): JsonResponse
    {
        $role = $request->query('role', 'partner');
        if (! in_array($role, ['partner', 'patient'], true)) {
            $role = 'partner';
        }

        $config = config("support.{$role}", []);

        return response()->json([
            'success' => true,
            'role' => $role,
            'phone' => ! empty($config['phone']) ? $config['phone'] : null,
            'phone_display' => ! empty($config['phone_display']) ? $config['phone_display'] : ($config['phone'] ?? null),
            'email' => ! empty($config['email']) ? $config['email'] : null,
        ]);
    }

    /**
     * POST /api/v2/support-messages
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:3000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'name' => ['nullable', 'string', 'max:255'],
            'lang' => ['nullable', 'string', 'in:ar,fr,en'],
        ]);

        $lang = $validated['lang'] ?? $this->resolveLang($request);
        $user = $request->user('sanctum') ?? $request->user();

        $supportMessage = SupportMessage::create([
            'user_id' => $user?->id,
            'user_role_code' => $user?->user_role_code,
            'name' => $validated['name'] ?? $user?->full_name ?? $user?->name,
            'email' => $validated['email'] ?? $user?->email,
            'phone' => $validated['phone'] ?? $user?->phone_number,
            'subject' => $validated['subject'] ?? null,
            'message' => $validated['message'],
            'status' => 'pending',
        ]);

        $messages = [
            'ar' => 'تم استلام رسالتك بنجاح وسيتواصل معك فريق الدعم قريباً.',
            'fr' => 'Votre message a bien été reçu. Notre équipe vous contactera bientôt.',
            'en' => 'Your message has been received. Our support team will contact you soon.',
        ];

        return response()->json([
            'success' => true,
            'lang' => $lang,
            'message' => $messages[$lang] ?? $messages['ar'],
            'data' => [
                'id' => $supportMessage->id,
                'subject' => $supportMessage->subject,
                'status' => $supportMessage->status,
                'created_at' => $supportMessage->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    private function resolveLang(Request $request): string
    {
        $lang = strtolower(substr((string) ($request->input('lang') ?? $request->header('Accept-Language', 'ar')), 0, 2));

        return in_array($lang, ['ar', 'fr', 'en'], true) ? $lang : 'ar';
    }
}
