<?php

namespace App\Services\NabdaOtp\Facades;

use App\Services\NabdaOtp\Contracts\NabdaOtpServiceInterface;
use App\Services\NabdaOtp\DTOs\NabdaOtpResult;
use App\Services\NabdaOtp\NabdaOtpService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static NabdaOtpResult sendOtp(string $phone)
 * @method static NabdaOtpResult verifyOtp(string $phone, string $code)
 * @method static NabdaOtpResult sendMessage(string $phone, string $message)
 * @method static NabdaOtpResult sendCustomOtp(string $phone, string $code, ?string $template = null)
 * @method static string normalizePhoneNumber(string $phone)
 *
 * @see NabdaOtpService
 */
class NabdaOtp extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return NabdaOtpServiceInterface::class;
    }
}
