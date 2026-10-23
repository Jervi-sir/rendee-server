<?php

namespace App\Http\Controllers\V1\Api\Common;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\Notification\PushNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class NotificationDebugController extends Controller
{
    public function __construct(
        protected PushNotificationService $pushService
    ) {}

    /**
     * Diagnostic report on registered devices and push tokens in the system.
     *
     * GET /api/v1/notifications/debug/devices
     */
    public function listDevices(Request $request): JsonResponse
    {
        $devices = UserDevice::with('user:id,name,full_name,email,user_role_code')
            ->orderBy('updated_at', 'desc')
            ->limit(30)
            ->get()
            ->map(function ($device) {
                $token = $device->push_notification_token;
                $isExpoToken = $token && (str_starts_with($token, 'ExponentPushToken[') || str_starts_with($token, 'ExpoPushToken['));

                return [
                    'device_id' => $device->id,
                    'user_id' => $device->user_id,
                    'user_name' => $device->user?->name ?? $device->user?->full_name,
                    'user_role' => $device->user?->user_role_code,
                    'device_name' => $device->device_name,
                    'platform' => $device->platform,
                    'has_token' => ! empty($token),
                    'token_preview' => $token ? substr($token, 0, 15) . '...' . substr($token, -8) : null,
                    'full_token' => $token,
                    'is_expo_format' => $isExpoToken,
                    'push_enabled' => (bool) $device->push_notifications_enabled,
                    'is_active' => (bool) $device->is_active,
                    'last_active_at' => $device->last_active_at?->toIso8601String(),
                    'updated_at' => $device->updated_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'success' => true,
            'total_devices' => UserDevice::count(),
            'devices_with_token' => UserDevice::whereNotNull('push_notification_token')->where('push_notification_token', '!=', '')->count(),
            'active_push_devices' => UserDevice::whereNotNull('push_notification_token')
                ->where('push_notifications_enabled', true)
                ->where('is_active', true)
                ->count(),
            'devices' => $devices,
        ]);
    }

    /**
     * Send test push notification and return detailed Expo & FCM diagnostics.
     *
     * POST /api/v1/notifications/debug/send
     *
     * Body options:
     * - token: string (optional - directly target an ExponentPushToken)
     * - user_id: int (optional - target a user ID in database)
     * - title: string (optional)
     * - body: string (optional)
     * - channel_id: string (default: "default")
     */
    public function sendTest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['nullable', 'string'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'title' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'channel_id' => ['nullable', 'string'],
            'sound' => ['nullable', 'string'],
            'priority' => ['nullable', 'string', 'in:default,normal,high,max'],
        ]);

        $title = $validated['title'] ?? '🔔 اختبار إشعار راندي (Rendee Debug)';
        $body = $validated['body'] ?? ('تم إرسال هذا الإشعار التجريبي في: ' . now()->toDateTimeString());
        $channelId = $validated['channel_id'] ?? 'default';
        $sound = $validated['sound'] ?? 'default';
        $priority = $validated['priority'] ?? 'high';

        // Target tokens collector
        $targetTokens = [];

        if (! empty($validated['token'])) {
            $targetTokens[] = trim($validated['token']);
        } elseif (! empty($validated['user_id'])) {
            $userTokens = UserDevice::where('user_id', $validated['user_id'])
                ->whereNotNull('push_notification_token')
                ->where('push_notification_token', '!=', '')
                ->pluck('push_notification_token')
                ->all();

            $targetTokens = array_merge($targetTokens, $userTokens);
        } else {
            // Pick latest registered token from database if nothing specified
            $latestToken = UserDevice::whereNotNull('push_notification_token')
                ->where('push_notification_token', '!=', '')
                ->orderBy('updated_at', 'desc')
                ->value('push_notification_token');

            if ($latestToken) {
                $targetTokens[] = $latestToken;
            }
        }

        if (empty($targetTokens)) {
            return response()->json([
                'success' => false,
                'message' => 'No push token provided and no device with token found in database.',
                'hint' => 'Provide a "token" or "user_id" in the request body.',
            ], 422);
        }

        // Prepare messages for Expo Push API
        $messages = [];
        foreach ($targetTokens as $token) {
            $messages[] = [
                'to' => $token,
                'sound' => $sound,
                'title' => $title,
                'body' => $body,
                'channelId' => $channelId,
                'priority' => $priority,
                '_displayInForeground' => true,
                'data' => [
                    'type' => 'debug_test',
                    'timestamp' => now()->toIso8601String(),
                    'sent_by' => 'NotificationDebugController',
                ],
            ];
        }

        // Call Expo Push API directly to get the raw response
        try {
            $response = Http::timeout(15)->withHeaders([
                'Accept' => 'application/json',
                'Accept-Encoding' => 'gzip, deflate',
                'Content-Type' => 'application/json',
            ])->post('https://exp.host/--/api/v2/push/send', $messages);

            $responseData = $response->json();
            $receiptIds = [];

            // Extract ticket/receipt IDs if available to explain error details
            if (isset($responseData['data']) && is_array($responseData['data'])) {
                foreach ($responseData['data'] as $ticket) {
                    if (isset($ticket['id'])) {
                        $receiptIds[] = $ticket['id'];
                    }
                }
            }

            return response()->json([
                'success' => $response->successful(),
                'http_status' => $response->status(),
                'target_tokens' => $targetTokens,
                'payload_sent' => $messages,
                'expo_response' => $responseData,
                'receipt_ids' => $receiptIds,
                'diagnostics' => [
                    'fcm_warning' => 'If status is ok but no notification appears on Android, FCM V1 Service Account is likely not configured in Expo Dashboard.',
                    'channel_used' => $channelId,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ], 500);
        }
    }

    /**
     * Check receipt status by receipt IDs to see why Google FCM rejected the delivery (if any).
     *
     * POST /api/v1/notifications/debug/receipts
     * Body: { "ids": ["xxxx-xxxx-..."] }
     */
    public function checkReceipts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['string'],
        ]);

        try {
            $response = Http::timeout(15)->post('https://exp.host/--/api/v2/push/getReceipts', [
                'ids' => $validated['ids'],
            ]);

            return response()->json([
                'success' => $response->successful(),
                'data' => $response->json(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
