<?php

namespace App\Http\Controllers;

use App\Services\Otp\Contracts\OtpServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OtpTestController extends Controller
{
    public function send(Request $request, OtpServiceInterface $otp): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'locale' => ['nullable', 'string', 'in:en,fr,ar'],
        ]);

        $result = $otp->send(
            phone: $validated['phone'],
            locale: $validated['locale'] ?? null,
        );

        return response()->json([
            'message' => $result->isBypassed()
                ? 'OTP bypassed (all providers unavailable).'
                : 'OTP sent successfully.',
            'data' => $result->toArray(),
        ]);
    }

    public function check(Request $request, OtpServiceInterface $otp): JsonResponse
    {
        $validated = $request->validate([
            'verification_id' => ['required', 'string'],
            'code' => ['required', 'string', 'min:4', 'max:8'],
        ]);

        $result = $otp->check(
            verificationId: $validated['verification_id'],
            code: $validated['code'],
        );

        return response()->json([
            'message' => $result->isApproved() ? 'OTP verified.' : 'OTP verification failed.',
            'data' => $result->toArray(),
        ], $result->isApproved() ? 200 : 422);
    }
}
