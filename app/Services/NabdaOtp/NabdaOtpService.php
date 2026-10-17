<?php

namespace App\Services\NabdaOtp;

use App\Services\NabdaOtp\Contracts\NabdaOtpServiceInterface;
use App\Services\NabdaOtp\DTOs\NabdaOtpResult;
use App\Services\NabdaOtp\Exceptions\NabdaOtpException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

class NabdaOtpService implements NabdaOtpServiceInterface
{
    protected string $apiKey;

    protected string $baseUrl;

    protected int $timeout;

    protected int $connectTimeout;

    protected int $retryTimes;

    protected int $retrySleepMs;

    protected ?string $defaultCountryCode;

    protected string $defaultTemplate;

    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        ?int $timeout = null,
        ?int $connectTimeout = null,
        ?int $retryTimes = null,
        ?int $retrySleepMs = null,
        ?string $defaultCountryCode = null,
        ?string $defaultTemplate = null
    ) {
        $this->apiKey = $apiKey ?? (string) config('services.nabda_otp.api_key', '');
        $rawBaseUrl = rtrim($baseUrl ?? (string) config('services.nabda_otp.base_url', 'https://api.nabdaotp.com'), '/');
        // Strip accidental /inst/... path if copied from browser URL
        $this->baseUrl = (string) preg_replace('#/inst/[a-f0-9\-]+.*$#i', '', $rawBaseUrl);
        $this->timeout = $timeout ?? (int) config('services.nabda_otp.timeout', 15);
        $this->connectTimeout = $connectTimeout ?? (int) config('services.nabda_otp.connect_timeout', 5);
        $this->retryTimes = $retryTimes ?? (int) config('services.nabda_otp.retry_times', 3);
        $this->retrySleepMs = $retrySleepMs ?? (int) config('services.nabda_otp.retry_sleep_ms', 100);
        $this->defaultCountryCode = $defaultCountryCode ?? config('services.nabda_otp.default_country_code', '213');
        $this->defaultTemplate = $defaultTemplate ?? (string) config('services.nabda_otp.default_template', 'رمز التحقق الخاص بك هو: :code');
    }

    /**
     * Send an OTP code to a recipient phone number via Nabda's integrated OTP service.
     * Generates a 6-digit code on Nabda and sends it via WhatsApp.
     *
     *
     * @throws NabdaOtpException
     */
    public function sendOtp(string $phone): NabdaOtpResult
    {
        $normalizedPhone = $this->normalizePhoneNumber($phone);

        $response = $this->client()->post($this->endpoint('/api/v1/messages/otp/send'), [
            'phone' => $normalizedPhone,
        ]);

        if ($response->successful()) {
            return new NabdaOtpResult(
                successful: true,
                status: $response->status(),
                message: (string) ($response->json('message') ?? 'OTP sent successfully'),
                data: $response->json()
            );
        }

        $this->handleErrorResponse($response, 'Failed to send OTP via NabdaOTP');
    }

    /**
     * Verify a previously sent OTP code for the given phone number via Nabda's OTP service.
     *
     *
     * @throws NabdaOtpException
     */
    public function verifyOtp(string $phone, string $code): NabdaOtpResult
    {
        $normalizedPhone = $this->normalizePhoneNumber($phone);
        $cleanCode = trim($code);

        $response = $this->client()->post($this->endpoint('/api/v1/messages/otp/verify'), [
            'phone' => $normalizedPhone,
            'code' => $cleanCode,
        ]);

        if ($response->successful()) {
            return new NabdaOtpResult(
                successful: true,
                status: $response->status(),
                message: (string) ($response->json('message') ?? 'OTP verified successfully'),
                data: $response->json()
            );
        }

        // HTTP 400 represents an invalid or expired code, return a result object rather than throwing
        if ($response->status() === 400) {
            return new NabdaOtpResult(
                successful: false,
                status: 400,
                message: (string) ($response->json('message') ?? 'Invalid or expired code'),
                data: $response->json(),
                errorCode: 'INVALID_OR_EXPIRED_CODE'
            );
        }

        $this->handleErrorResponse($response, 'Failed to verify OTP with NabdaOTP');
    }

    /**
     * Send a custom WhatsApp message to a recipient phone number.
     *
     *
     * @throws NabdaOtpException
     */
    public function sendMessage(string $phone, string $message): NabdaOtpResult
    {
        if (mb_strlen($message) > 4096) {
            throw new InvalidArgumentException('WhatsApp message body exceeds maximum allowed length of 4096 characters.');
        }

        $normalizedPhone = $this->normalizePhoneNumber($phone);

        $response = $this->client()->post($this->endpoint('/api/v1/messages/send'), [
            'phone' => $normalizedPhone,
            'message' => $message,
        ]);

        if ($response->successful()) {
            return new NabdaOtpResult(
                successful: true,
                status: $response->status(),
                message: (string) ($response->json('message') ?? 'Message successfully enqueued'),
                data: $response->json()
            );
        }

        $this->handleErrorResponse($response, 'Failed to enqueue WhatsApp message with NabdaOTP');
    }

    /**
     * Resolve full URL for an API endpoint path, preserving subpaths in baseUrl.
     */
    public function endpoint(string $path): string
    {
        return rtrim($this->baseUrl, '/').'/'.ltrim($path, '/');
    }

    /**
     * Send an application-managed OTP using a message template.
     *
     *
     * @throws NabdaOtpException
     */
    public function sendCustomOtp(string $phone, string $code, ?string $template = null): NabdaOtpResult
    {
        $templateToUse = $template ?? $this->defaultTemplate;
        $message = str_replace([':code', '{code}'], $code, $templateToUse);

        return $this->sendMessage($phone, $message);
    }

    /**
     * Normalize phone number to international digits format.
     */
    public function normalizePhoneNumber(string $phone): string
    {
        $cleaned = preg_replace('/[^\d]/', '', $phone) ?? '';

        // If prefixed with international 00
        if (str_starts_with($cleaned, '00')) {
            $cleaned = substr($cleaned, 2);
        }

        // If local format starting with 0 (e.g. 0551111111 or 0651111111 in Algeria)
        if (str_starts_with($cleaned, '0') && ! empty($this->defaultCountryCode)) {
            $cleaned = $this->defaultCountryCode.substr($cleaned, 1);
        }

        return $cleaned;
    }

    /**
     * Build the authenticated HTTP client with timeout, retry, and headers.
     *
     *
     * @throws NabdaOtpException
     */
    protected function client(): PendingRequest
    {
        if (empty($this->apiKey)) {
            throw NabdaOtpException::missingApiKey();
        }

        return Http::timeout($this->timeout)
            ->connectTimeout($this->connectTimeout)
            ->withHeaders([
                'Authorization' => $this->apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->retry($this->retryTimes, $this->retrySleepMs, function ($exception) {
                return $exception instanceof ConnectionException ||
                    ($exception instanceof RequestException && $exception->response?->serverError());
            }, throw: false);
    }

    /**
     * Handle non-successful HTTP responses by throwing appropriate domain exceptions.
     *
     *
     * @throws NabdaOtpException
     */
    protected function handleErrorResponse(Response $response, string $fallbackMessage): never
    {
        $status = $response->status();
        $body = $response->body();
        $json = $response->json();
        $message = is_array($json) && isset($json['message']) ? (string) $json['message'] : $fallbackMessage;

        Log::error("NabdaOTP API error [{$status}]: {$message}", [
            'status' => $status,
            'body' => $body,
        ]);

        if ($status === 401) {
            throw NabdaOtpException::invalidApiKey($body);
        }

        if ($status === 403) {
            throw NabdaOtpException::instanceSuspended($body);
        }

        throw NabdaOtpException::requestFailed($message, $status, is_array($json) ? $json : ['raw' => $body]);
    }
}
