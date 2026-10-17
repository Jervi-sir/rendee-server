<?php

namespace App\Http\Controllers\V1\Api\Common;

use App\Http\Controllers\Controller;
use App\Services\NabdaOtp\Contracts\NabdaOtpServiceInterface;
use App\Services\NabdaOtp\Exceptions\NabdaOtpException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class NabdaOtpTestController extends Controller
{
    public function __construct(
        protected NabdaOtpServiceInterface $nabdaOtpService
    ) {}

    /**
     * Test sending an OTP via Nabda's integrated OTP endpoint.
     *
     * POST /api/v1/nabda-otp/test/send-otp
     */
    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
        ]);

        try {
            $result = $this->nabdaOtpService->sendOtp($validated['phone']);

            return response()->json([
                'success' => $result->isSuccessful(),
                'status' => $result->status,
                'message' => $result->message,
                'phone' => $this->nabdaOtpService->normalizePhoneNumber($validated['phone']),
                'data' => $result->data,
            ], $result->status);
        } catch (NabdaOtpException $e) {
            return response()->json([
                'success' => false,
                'status' => $e->status,
                'error' => $e->getMessage(),
                'context' => $e->context(),
            ], $e->status >= 400 && $e->status < 600 ? $e->status : 500);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test verifying an OTP code via Nabda's integrated OTP verify endpoint.
     *
     * POST /api/v1/nabda-otp/test/verify-otp
     */
    public function verifyOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);

        try {
            $result = $this->nabdaOtpService->verifyOtp($validated['phone'], $validated['code']);

            return response()->json([
                'success' => $result->isSuccessful(),
                'status' => $result->status,
                'is_valid' => $result->isSuccessful(),
                'message' => $result->message,
                'phone' => $this->nabdaOtpService->normalizePhoneNumber($validated['phone']),
                'data' => $result->data,
                'error_code' => $result->errorCode,
            ], $result->status);
        } catch (NabdaOtpException $e) {
            return response()->json([
                'success' => false,
                'status' => $e->status,
                'error' => $e->getMessage(),
                'context' => $e->context(),
            ], $e->status >= 400 && $e->status < 600 ? $e->status : 500);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test sending a custom WhatsApp message or application-managed OTP.
     *
     * POST /api/v1/nabda-otp/test/send-message
     */
    public function sendMessage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'message' => ['required_without:code', 'nullable', 'string', 'max:4096'],
            'code' => ['required_without:message', 'nullable', 'string'],
            'template' => ['nullable', 'string'],
        ]);

        try {
            if (! empty($validated['code'])) {
                $result = $this->nabdaOtpService->sendCustomOtp(
                    phone: $validated['phone'],
                    code: $validated['code'],
                    template: $validated['template'] ?? null
                );
            } else {
                $result = $this->nabdaOtpService->sendMessage(
                    phone: $validated['phone'],
                    message: $validated['message']
                );
            }

            return response()->json([
                'success' => $result->isSuccessful(),
                'status' => $result->status,
                'message' => $result->message,
                'phone' => $this->nabdaOtpService->normalizePhoneNumber($validated['phone']),
                'data' => $result->data,
            ], $result->status);
        } catch (NabdaOtpException $e) {
            return response()->json([
                'success' => false,
                'status' => $e->status,
                'error' => $e->getMessage(),
                'context' => $e->context(),
            ], $e->status >= 400 && $e->status < 600 ? $e->status : 500);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'status' => 500,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
