<?php

namespace App\Services\NabdaOtp\Contracts;

use App\Services\NabdaOtp\DTOs\NabdaOtpResult;

interface NabdaOtpServiceInterface
{
    /**
     * Send an OTP code to a recipient phone number via Nabda's integrated OTP service.
     * Generates a 6-digit code on Nabda and sends it via WhatsApp.
     *
     * @param  string  $phone  Recipient phone number (international format or local with country code auto-detection)
     */
    public function sendOtp(string $phone): NabdaOtpResult;

    /**
     * Verify a previously sent OTP code for the given phone number via Nabda's OTP service.
     *
     * @param  string  $phone  Recipient phone number
     * @param  string  $code  6-digit OTP code
     */
    public function verifyOtp(string $phone, string $code): NabdaOtpResult;

    /**
     * Send a custom WhatsApp message to a recipient phone number.
     * Useful when the application manages its own OTP generation and verification logic.
     *
     * @param  string  $phone  Recipient phone number
     * @param  string  $message  Message body (up to 4096 characters)
     */
    public function sendMessage(string $phone, string $message): NabdaOtpResult;

    /**
     * Helper to send an application-managed OTP using a message template.
     *
     * @param  string  $phone  Recipient phone number
     * @param  string  $code  OTP code to be interpolated into the template
     * @param  string|null  $template  Optional custom template containing :code or {code} placeholder
     */
    public function sendCustomOtp(string $phone, string $code, ?string $template = null): NabdaOtpResult;

    /**
     * Normalize phone number to international format (digits only, e.g. 213551111111).
     */
    public function normalizePhoneNumber(string $phone): string;
}
