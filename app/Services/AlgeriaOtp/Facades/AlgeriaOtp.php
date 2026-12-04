<?php

namespace App\Services\AlgeriaOtp\Facades;

use App\Services\AlgeriaOtp\AlgeriaOtpService;
use App\Services\AlgeriaOtp\Contracts\AlgeriaOtpServiceInterface;
use App\Services\AlgeriaOtp\DTOs\VerifyCheckResult;
use App\Services\AlgeriaOtp\DTOs\VerifySendResult;
use Illuminate\Support\Facades\Facade;

/**
 * @method static VerifySendResult sendVerification(string $phone, ?string $locale = null, ?string $idempotencyKey = null, string $channel = 'sms')
 * @method static VerifyCheckResult checkVerification(string $verificationId, string $code)
 * @method static string normalizePhoneNumber(string $phone)
 *
 * @see AlgeriaOtpService
 */
class AlgeriaOtp extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AlgeriaOtpServiceInterface::class;
    }
}
