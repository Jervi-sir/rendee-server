<?php

use App\Services\AlgeriaOtp\Contracts\AlgeriaOtpServiceInterface;
use App\Services\AlgeriaOtp\DTOs\VerifyCheckResult;
use App\Services\AlgeriaOtp\DTOs\VerifySendResult;
use App\Services\AlgeriaOtp\Exceptions\AlgeriaOtpException;
use App\Services\NabdaOtp\Contracts\NabdaOtpServiceInterface;
use App\Services\NabdaOtp\DTOs\NabdaOtpResult;
use App\Services\NabdaOtp\Exceptions\NabdaOtpException;
use App\Services\Otp\Contracts\OtpServiceInterface;
use App\Services\Otp\OtpService;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    Cache::flush();
});

test('it uses AlgeriaOTP when available and verifies via AlgeriaOTP', function () {
    $algeriaOtp = Mockery::mock(AlgeriaOtpServiceInterface::class);
    $nabdaOtp = Mockery::mock(NabdaOtpServiceInterface::class);

    $algeriaOtp->shouldReceive('sendVerification')
        ->once()
        ->with('+213558054300', 'fr')
        ->andReturn(new VerifySendResult('verif-123', 'pending', 300));

    $algeriaOtp->shouldReceive('checkVerification')
        ->once()
        ->with('verif-123', '123456')
        ->andReturn(new VerifyCheckResult(true, 'approved'));

    $nabdaOtp->shouldNotReceive('sendOtp');

    $service = new OtpService($algeriaOtp, $nabdaOtp);

    $sendResult = $service->send('+213558054300', 'fr');
    expect($sendResult->provider)->toBe(OtpService::PROVIDER_ALGERIA_OTP)
        ->and($sendResult->isBypassed())->toBeFalse()
        ->and($sendResult->verificationId)->toBe('verif-123');

    $checkResult = $service->check($sendResult->verificationId, '123456');
    expect($checkResult->isApproved())->toBeTrue()
        ->and($checkResult->provider)->toBe(OtpService::PROVIDER_ALGERIA_OTP);
});

test('it falls back to NabdaOTP when AlgeriaOTP fails with insufficient credits', function () {
    $algeriaOtp = Mockery::mock(AlgeriaOtpServiceInterface::class);
    $nabdaOtp = Mockery::mock(NabdaOtpServiceInterface::class);

    $algeriaOtp->shouldReceive('sendVerification')
        ->once()
        ->andThrow(AlgeriaOtpException::requestFailed('Insufficient credits', 402, 'INSUFFICIENT_CREDITS'));

    $nabdaOtp->shouldReceive('sendOtp')
        ->once()
        ->with('+213558054300')
        ->andReturn(new NabdaOtpResult(true, 200, 'Sent'));

    $nabdaOtp->shouldReceive('verifyOtp')
        ->once()
        ->with('+213558054300', '654321')
        ->andReturn(new NabdaOtpResult(true, 200, 'Verified'));

    $service = new OtpService($algeriaOtp, $nabdaOtp);

    $sendResult = $service->send('+213558054300', 'fr');
    expect($sendResult->provider)->toBe(OtpService::PROVIDER_NABDA_OTP)
        ->and($sendResult->isBypassed())->toBeFalse();

    $checkResult = $service->check($sendResult->verificationId, '654321');
    expect($checkResult->isApproved())->toBeTrue()
        ->and($checkResult->provider)->toBe(OtpService::PROVIDER_NABDA_OTP);
});

test('it bypasses and allows verification when both AlgeriaOTP and NabdaOTP fail', function () {
    $algeriaOtp = Mockery::mock(AlgeriaOtpServiceInterface::class);
    $nabdaOtp = Mockery::mock(NabdaOtpServiceInterface::class);

    $algeriaOtp->shouldReceive('sendVerification')
        ->once()
        ->andThrow(AlgeriaOtpException::requestFailed('Insufficient credits', 402, 'INSUFFICIENT_CREDITS'));

    $nabdaOtp->shouldReceive('sendOtp')
        ->once()
        ->andThrow(NabdaOtpException::requestFailed('Service unavailable', 503));

    $service = new OtpService($algeriaOtp, $nabdaOtp);

    $sendResult = $service->send('+213558054300', 'fr');
    expect($sendResult->provider)->toBe(OtpService::PROVIDER_BYPASS)
        ->and($sendResult->isBypassed())->toBeTrue();

    $checkResult = $service->check($sendResult->verificationId, '000000');
    expect($checkResult->isApproved())->toBeTrue()
        ->and($checkResult->bypassed)->toBeTrue()
        ->and($checkResult->provider)->toBe(OtpService::PROVIDER_BYPASS);
});

test('it resolves OtpServiceInterface from the container', function () {
    expect(app(OtpServiceInterface::class))->toBeInstanceOf(OtpService::class);
});
