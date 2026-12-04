<?php

namespace App\Services\Otp\Contracts;

use App\Services\Otp\DTOs\OtpCheckResult;
use App\Services\Otp\DTOs\OtpSendResult;

interface OtpServiceInterface
{
    /**
     * Send an OTP using AlgeriaOTP, falling back to NabdaOTP, or bypassing if both fail.
     */
    public function send(string $phone, ?string $locale = null): OtpSendResult;

    /**
     * Check an OTP code for a previously issued verificationId.
     */
    public function check(string $verificationId, string $code): OtpCheckResult;
}
