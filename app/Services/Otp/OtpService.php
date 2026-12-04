<?php

namespace App\Services\Otp;

use App\Services\AlgeriaOtp\Contracts\AlgeriaOtpServiceInterface;
use App\Services\AlgeriaOtp\Exceptions\AlgeriaOtpException;
use App\Services\NabdaOtp\Contracts\NabdaOtpServiceInterface;
use App\Services\Otp\Contracts\OtpServiceInterface;
use App\Services\Otp\DTOs\OtpCheckResult;
use App\Services\Otp\DTOs\OtpSendResult;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class OtpService implements OtpServiceInterface
{
    public const PROVIDER_ALGERIA_OTP = 'algeria_otp';

    public const PROVIDER_NABDA_OTP = 'nabda_otp';

    public const PROVIDER_BYPASS = 'bypass';

    protected const DEFAULT_TTL_SECONDS = 300;

    public function __construct(
        protected AlgeriaOtpServiceInterface $algeriaOtp,
        protected NabdaOtpServiceInterface $nabdaOtp,
    ) {}

    /**
     * Send an OTP using AlgeriaOTP, falling back to NabdaOTP, or bypassing if both fail.
     */
    public function send(string $phone, ?string $locale = null): OtpSendResult
    {
        try {
            $result = $this->algeriaOtp->sendVerification($phone, $locale);

            $this->storeSession($result->verificationId, [
                'provider' => self::PROVIDER_ALGERIA_OTP,
                'phone' => $phone,
            ], $result->expiresIn);

            return new OtpSendResult(
                verificationId: $result->verificationId,
                provider: self::PROVIDER_ALGERIA_OTP,
                bypassed: false,
                expiresIn: $result->expiresIn,
            );
        } catch (Throwable $e) {
            Log::warning('AlgeriaOTP failed, falling back to NabdaOTP', [
                'phone' => $phone,
                'error' => $e->getMessage(),
                'error_code' => $e instanceof AlgeriaOtpException ? $e->errorCode : null,
            ]);
        }

        try {
            $this->nabdaOtp->sendOtp($phone);
            $verificationId = Str::uuid()->toString();

            $this->storeSession($verificationId, [
                'provider' => self::PROVIDER_NABDA_OTP,
                'phone' => $phone,
            ], self::DEFAULT_TTL_SECONDS);

            return new OtpSendResult(
                verificationId: $verificationId,
                provider: self::PROVIDER_NABDA_OTP,
                bypassed: false,
                expiresIn: self::DEFAULT_TTL_SECONDS,
            );
        } catch (Throwable $e) {
            Log::warning('NabdaOTP fallback failed, bypassing OTP verification', [
                'phone' => $phone,
                'error' => $e->getMessage(),
            ]);
        }

        $verificationId = Str::uuid()->toString();

        $this->storeSession($verificationId, [
            'provider' => self::PROVIDER_BYPASS,
            'phone' => $phone,
        ], self::DEFAULT_TTL_SECONDS);

        return new OtpSendResult(
            verificationId: $verificationId,
            provider: self::PROVIDER_BYPASS,
            bypassed: true,
            expiresIn: self::DEFAULT_TTL_SECONDS,
        );
    }

    /**
     * Check an OTP code for a previously issued verificationId.
     */
    public function check(string $verificationId, string $code): OtpCheckResult
    {
        $session = Cache::get($this->cacheKey($verificationId));

        if (! is_array($session) || ! isset($session['provider'], $session['phone'])) {
            return new OtpCheckResult(
                approved: false,
                provider: 'unknown',
                reason: 'expired_or_not_found',
            );
        }

        $provider = (string) $session['provider'];
        $phone = (string) $session['phone'];

        if ($provider === self::PROVIDER_BYPASS) {
            Cache::forget($this->cacheKey($verificationId));

            return new OtpCheckResult(
                approved: true,
                provider: self::PROVIDER_BYPASS,
                bypassed: true,
            );
        }

        if ($provider === self::PROVIDER_ALGERIA_OTP) {
            $result = $this->algeriaOtp->checkVerification($verificationId, $code);

            if ($result->isApproved()) {
                Cache::forget($this->cacheKey($verificationId));
            }

            return new OtpCheckResult(
                approved: $result->isApproved(),
                provider: self::PROVIDER_ALGERIA_OTP,
                attemptsRemaining: $result->attemptsRemaining,
                reason: $result->reason,
            );
        }

        if ($provider === self::PROVIDER_NABDA_OTP) {
            $result = $this->nabdaOtp->verifyOtp($phone, $code);

            if ($result->isSuccessful()) {
                Cache::forget($this->cacheKey($verificationId));

                return new OtpCheckResult(
                    approved: true,
                    provider: self::PROVIDER_NABDA_OTP,
                );
            }

            return new OtpCheckResult(
                approved: false,
                provider: self::PROVIDER_NABDA_OTP,
                reason: $result->isInvalidOrExpired() ? 'invalid_or_expired' : $result->message,
            );
        }

        return new OtpCheckResult(
            approved: false,
            provider: $provider,
            reason: 'unsupported_provider',
        );
    }

    /**
     * @param  array{provider: string, phone: string}  $payload
     */
    protected function storeSession(string $verificationId, array $payload, int $ttlSeconds): void
    {
        Cache::put($this->cacheKey($verificationId), $payload, now()->addSeconds($ttlSeconds));
    }

    protected function cacheKey(string $verificationId): string
    {
        return "otp:session:{$verificationId}";
    }
}
