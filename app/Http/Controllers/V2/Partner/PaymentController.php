<?php

namespace App\Http\Controllers\V2\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * GET /api/v2/partner/payment/subscription-url
     */
    public function subscriptionUrl(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner profile not found.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'url' => 'https://rendee.app',
        ]);
    }

    /**
     * GET /api/v2/partner/payment/more-services-url
     */
    public function moreServicesUrl(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (! $user->partner) {
            return response()->json([
                'success' => false,
                'message' => 'Partner profile not found.',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'url' => 'https://rendee.app',
        ]);
    }
}
