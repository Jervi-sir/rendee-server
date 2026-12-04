<?php

use App\Services\AlgeriaOtp\AlgeriaOtpService;
use App\Services\AlgeriaOtp\Contracts\AlgeriaOtpServiceInterface;
use App\Services\AlgeriaOtp\DTOs\VerifyCheckResult;
use App\Services\AlgeriaOtp\DTOs\VerifySendResult;
use App\Services\AlgeriaOtp\Exceptions\AlgeriaOtpException;
use App\Services\AlgeriaOtp\Facades\AlgeriaOtp;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('services.algeria_otp.api_key', 'aotp_test_123');
    config()->set('services.algeria_otp.base_url', 'https://api.algeriaotp.test');
    config()->set('services.algeria_otp.default_locale', 'fr');
});

test('it normalizes algerian phone numbers to E.164 format', function () {
    $service = new AlgeriaOtpService;

    expect($service->normalizePhoneNumber('0551234567'))->toBe('+213551234567');
    expect($service->normalizePhoneNumber('00213551234567'))->toBe('+213551234567');
    expect($service->normalizePhoneNumber('+213 551 234 567'))->toBe('+213551234567');
    expect($service->normalizePhoneNumber('+213000000000'))->toBe('+213000000000');
});

test('it throws missing api key exception when api key is empty', function () {
    $service = new AlgeriaOtpService(apiKey: '');

    $service->sendVerification('+213000000000');
})->throws(AlgeriaOtpException::class, 'AlgeriaOTP API key is not configured');

test('it sends verification otp and returns VerifySendResult', function () {
    Http::fake([
        'https://api.algeriaotp.test/v1/verify/send' => Http::response([
            'verificationId' => '550e8400-e29b-41d4-a716-446655440000',
            'status' => 'pending',
            'expiresIn' => 300,
        ], 200),
    ]);

    $result = AlgeriaOtp::sendVerification('0551234567', 'en', 'idem-key-1');

    expect($result)->toBeInstanceOf(VerifySendResult::class)
        ->and($result->isPending())->toBeTrue()
        ->and($result->verificationId)->toBe('550e8400-e29b-41d4-a716-446655440000')
        ->and($result->expiresIn)->toBe(300);

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.algeriaotp.test/v1/verify/send'
            && $request->hasHeader('X-Api-Key', 'aotp_test_123')
            && $request->hasHeader('Idempotency-Key', 'idem-key-1')
            && $request['phone'] === '+213551234567'
            && $request['locale'] === 'en'
            && $request['channel'] === 'sms';
    });
});

test('it checks verification otp and returns approved result', function () {
    Http::fake([
        'https://api.algeriaotp.test/v1/verify/check' => Http::response([
            'status' => 'approved',
        ], 200),
    ]);

    $result = app(AlgeriaOtpServiceInterface::class)->checkVerification(
        '550e8400-e29b-41d4-a716-446655440000',
        '000000'
    );

    expect($result)->toBeInstanceOf(VerifyCheckResult::class)
        ->and($result->isApproved())->toBeTrue()
        ->and($result->isDenied())->toBeFalse()
        ->and($result->status)->toBe('approved');
});

test('it returns denied result with attempts remaining when code is wrong', function () {
    Http::fake([
        'https://api.algeriaotp.test/v1/verify/check' => Http::response([
            'status' => 'denied',
            'attemptsRemaining' => 3,
        ], 200),
    ]);

    $result = AlgeriaOtp::checkVerification('550e8400-e29b-41d4-a716-446655440000', '123456');

    expect($result->isApproved())->toBeFalse()
        ->and($result->isDenied())->toBeTrue()
        ->and($result->attemptsRemaining)->toBe(3)
        ->and($result->isExpiredOrLocked())->toBeFalse();
});

test('it returns expired or not found result on 400 NOT_FOUND during check', function () {
    Http::fake([
        'https://api.algeriaotp.test/v1/verify/check' => Http::response([
            'statusCode' => 400,
            'code' => 'NOT_FOUND',
            'message' => 'Verification not found',
        ], 400),
    ]);

    $result = AlgeriaOtp::checkVerification('550e8400-e29b-41d4-a716-446655440000', '000000');

    expect($result->isApproved())->toBeFalse()
        ->and($result->isExpiredOrLocked())->toBeTrue()
        ->and($result->errorCode)->toBe('NOT_FOUND');
});

test('it throws rate limited exception with retryAfter on 429 response', function () {
    Http::fake([
        'https://api.algeriaotp.test/v1/verify/send' => Http::response([
            'statusCode' => 429,
            'code' => 'PHONE_RATE_LIMITED',
            'message' => 'Rate limit exceeded (PHONE_RATE_LIMITED)',
            'retryAfter' => 842,
        ], 429, ['Retry-After' => '842']),
    ]);

    try {
        AlgeriaOtp::sendVerification('+213551234567');
        $this->fail('Expected AlgeriaOtpException was not thrown.');
    } catch (AlgeriaOtpException $e) {
        expect($e->status)->toBe(429)
            ->and($e->errorCode)->toBe('PHONE_RATE_LIMITED')
            ->and($e->retryAfter)->toBe(842);
    }
});
