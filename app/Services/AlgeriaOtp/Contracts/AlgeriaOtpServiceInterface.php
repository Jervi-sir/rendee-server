<?php

namespace App\Services\AlgeriaOtp\Contracts;

use App\Services\AlgeriaOtp\DTOs\VerifyCheckResult;
use App\Services\AlgeriaOtp\DTOs\VerifySendResult;

interface AlgeriaOtpServiceInterface
{
    /**
     * Send an OTP verification code to an Algerian phone number (or Magic Number in sandbox).
     */
    public function sendVerification(
        string $phone,
        ?string $locale = null,
        ?string $idempotencyKey = null,
        string $channel = 'sms'
    ): VerifySendResult;

    /**
     * Check a user-submitted OTP code against a verificationId.
     */
    public function checkVerification(string $verificationId, string $code): VerifyCheckResult;

    /**
     * Normalize an Algerian phone number to E.164 format (+213...).
     */
    public function normalizePhoneNumber(string $phone): string;
}
