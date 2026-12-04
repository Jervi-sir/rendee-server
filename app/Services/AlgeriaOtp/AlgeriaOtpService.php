<?php

namespace App\Services\AlgeriaOtp;

use App\Services\AlgeriaOtp\Contracts\AlgeriaOtpServiceInterface;
use App\Services\AlgeriaOtp\DTOs\VerifyCheckResult;
use App\Services\AlgeriaOtp\DTOs\VerifySendResult;
use App\Services\AlgeriaOtp\Exceptions\AlgeriaOtpException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AlgeriaOtpService implements AlgeriaOtpServiceInterface
{
    protected string $apiKey;

    protected string $baseUrl;

    protected int $timeout;

    protected int $connectTimeout;

    protected int $retryTimes;

    protected int $retrySleepMs;

    protected ?string $defaultLocale;

    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        ?int $timeout = null,
        ?int $connectTimeout = null,
        ?int $retryTimes = null,
        ?int $retrySleepMs = null,
        ?string $defaultLocale = null
    ) {
        $this->apiKey = $apiKey ?? (string) config('services.algeria_otp.api_key', '');
        $this->baseUrl = rtrim($baseUrl ?? (string) config('services.algeria_otp.base_url', 'https://api.algeriaotp.com'), '/');
        $this->timeout = $timeout ?? (int) config('services.algeria_otp.timeout', 15);
        $this->connectTimeout = $connectTimeout ?? (int) config('services.algeria_otp.connect_timeout', 5);
        $this->retryTimes = $retryTimes ?? (int) config('services.algeria_otp.retry_times', 2);
        $this->retrySleepMs = $retrySleepMs ?? (int) config('services.algeria_otp.retry_sleep_ms', 200);
        $this->defaultLocale = $defaultLocale ?? config('services.algeria_otp.default_locale');
    }

    /**
     * Send an OTP verification code to an Algerian phone number (or Magic Number in sandbox).
     *
     * @throws AlgeriaOtpException
     */
    public function sendVerification(
        string $phone,
        ?string $locale = null,
        ?string $idempotencyKey = null,
        string $channel = 'sms'
    ): VerifySendResult {
        $normalizedPhone = $this->normalizePhoneNumber($phone);
        $effectiveLocale = $locale ?? $this->defaultLocale;

        if ($effectiveLocale !== null && ! in_array($effectiveLocale, ['en', 'fr', 'ar'], true)) {
            throw new InvalidArgumentException("Unsupported AlgeriaOTP locale '{$effectiveLocale}'. Allowed values: en, fr, ar.");
        }

        $payload = array_filter([
            'phone' => $normalizedPhone,
            'locale' => $effectiveLocale,
            'channel' => $channel,
        ], static fn ($value) => $value !== null);

        $request = $this->client()->withHeaders([
            'Idempotency-Key' => $idempotencyKey ?? Str::uuid()->toString(),
        ]);

        $response = $request->post($this->endpoint('/v1/verify/send'), $payload);

        if ($response->successful()) {
            return new VerifySendResult(
                verificationId: (string) $response->json('verificationId'),
                status: (string) ($response->json('status') ?? 'pending'),
                expiresIn: (int) ($response->json('expiresIn') ?? 300),
            );
        }

        $this->handleErrorResponse($response, 'Failed to send verification OTP via AlgeriaOTP');
    }

    /**
     * Check a user-submitted OTP code against a verificationId.
     *
     * @throws AlgeriaOtpException
     */
    public function checkVerification(string $verificationId, string $code): VerifyCheckResult
    {
        $cleanVerificationId = trim($verificationId);
        $cleanCode = trim($code);

        if ($cleanVerificationId === '') {
            throw new InvalidArgumentException('Verification ID cannot be empty.');
        }

        if ($cleanCode === '') {
            throw new InvalidArgumentException('OTP code cannot be empty.');
        }

        $response = $this->client()->post($this->endpoint('/v1/verify/check'), [
            'verificationId' => $cleanVerificationId,
            'code' => $cleanCode,
        ]);

        if ($response->successful()) {
            $status = (string) ($response->json('status') ?? 'denied');

            return new VerifyCheckResult(
                approved: $status === 'approved',
                status: $status,
                attemptsRemaining: $response->json('attemptsRemaining') !== null
                    ? (int) $response->json('attemptsRemaining')
                    : null,
                reason: $response->json('reason') !== null
                    ? (string) $response->json('reason')
                    : null,
            );
        }

        if ($response->status() === 400 && $response->json('code') === 'NOT_FOUND') {
            return new VerifyCheckResult(
                approved: false,
                status: 'denied',
                attemptsRemaining: 0,
                reason: 'expired_or_not_found',
                errorCode: 'NOT_FOUND',
            );
        }

        $this->handleErrorResponse($response, 'Failed to check verification OTP via AlgeriaOTP');
    }

    /**
     * Normalize an Algerian phone number to E.164 format (+213...).
     */
    public function normalizePhoneNumber(string $phone): string
    {
        $digits = preg_replace('/[^\d]/', '', $phone) ?? '';

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '0')) {
            $digits = '213'.substr($digits, 1);
        }

        if ($digits === '') {
            throw new InvalidArgumentException('Phone number cannot be empty.');
        }

        return '+'.$digits;
    }

    public function endpoint(string $path): string
    {
        return $this->baseUrl.'/'.ltrim($path, '/');
    }

    /**
     * @throws AlgeriaOtpException
     */
    protected function client(): PendingRequest
    {
        if ($this->apiKey === '') {
            throw AlgeriaOtpException::missingApiKey();
        }

        return Http::timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->withHeaders([
                'X-Api-Key' => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->retry($this->retryTimes, $this->retrySleepMs, function ($exception) {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException && $exception->response?->serverError());
            }, throw: false);
    }

    /**
     * @throws AlgeriaOtpException
     */
    protected function handleErrorResponse(Response $response, string $fallbackMessage): never
    {
        $status = $response->status();
        $body = $response->body();
        $json = $response->json();
        $errorCode = is_array($json) && isset($json['code']) ? (string) $json['code'] : null;
        $message = is_array($json) && isset($json['message']) ? (string) $json['message'] : $fallbackMessage;

        Log::error("AlgeriaOTP API error [{$status}]: {$message}", [
            'status' => $status,
            'error_code' => $errorCode,
            'body' => $body,
        ]);

        if ($status === 429) {
            $retryAfter = is_array($json) && isset($json['retryAfter'])
                ? (int) $json['retryAfter']
                : ($response->header('Retry-After') !== '' ? (int) $response->header('Retry-After') : null);

            throw AlgeriaOtpException::rateLimited(
                $message,
                $errorCode,
                $retryAfter,
                is_array($json) ? $json : ['raw' => $body]
            );
        }

        throw AlgeriaOtpException::requestFailed(
            $message,
            $status,
            $errorCode,
            is_array($json) ? $json : ['raw' => $body]
        );
    }
}
