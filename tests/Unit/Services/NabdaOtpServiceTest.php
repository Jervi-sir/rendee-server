<?php

use App\Services\NabdaOtp\Contracts\NabdaOtpServiceInterface;
use App\Services\NabdaOtp\DTOs\NabdaOtpResult;
use App\Services\NabdaOtp\Exceptions\NabdaOtpException;
use App\Services\NabdaOtp\Facades\NabdaOtp;
use App\Services\NabdaOtp\NabdaOtpService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('services.nabda_otp.api_key', 'test_api_key_123');
    config()->set('services.nabda_otp.base_url', 'https://api.nabda.test');
    config()->set('services.nabda_otp.default_country_code', '213');
});

test('it normalizes phone numbers correctly', function () {
    $service = new NabdaOtpService;

    // Algerian local formats starting with 0
    expect($service->normalizePhoneNumber('0551234567'))->toBe('213551234567');
    expect($service->normalizePhoneNumber('0661234567'))->toBe('213661234567');
    expect($service->normalizePhoneNumber('0771234567'))->toBe('213771234567');

    // Phone with spaces, hyphens, and brackets
    expect($service->normalizePhoneNumber('+213 (0) 551-23-45-67'))->toBe('2130551234567');
    expect($service->normalizePhoneNumber('+213 551 234 567'))->toBe('213551234567');

    // International format without +
    expect($service->normalizePhoneNumber('14155552671'))->toBe('14155552671');

    // International format with 00 prefix
    expect($service->normalizePhoneNumber('00213551234567'))->toBe('213551234567');
});

test('it cleans accidental instance subpath from base url and resolves endpoints correctly', function () {
    $service = new NabdaOtpService(baseUrl: 'https://api.nabdaotp.com/inst/aedbddde-bda2-4f21-9043-f490ab3c8040/');

    expect($service->endpoint('/api/v1/messages/otp/send'))
        ->toBe('https://api.nabdaotp.com/api/v1/messages/otp/send');
    expect($service->endpoint('api/v1/messages/send'))
        ->toBe('https://api.nabdaotp.com/api/v1/messages/send');
});

test('it throws missing api key exception when api key is empty', function () {
    $service = new NabdaOtpService(apiKey: '');

    $service->sendOtp('0551234567');
})->throws(NabdaOtpException::class, 'NabdaOTP API key is not configured');

test('it sends otp via integrated otp endpoint successfully', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/send' => Http::response([
            'message' => 'OTP sent successfully',
            'phone' => '213551234567',
        ], 200),
    ]);

    $service = new NabdaOtpService;
    $result = $service->sendOtp('0551234567');

    expect($result->isSuccessful())->toBeTrue();
    expect($result->status)->toBe(200);
    expect($result->message)->toBe('OTP sent successfully');
    expect($result->data['phone'])->toBe('213551234567');

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.nabda.test/api/v1/messages/otp/send'
            && $request->header('Authorization')[0] === 'test_api_key_123'
            && $request['phone'] === '213551234567';
    });
});

test('it throws invalid api key exception when sending otp with bad api key', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/send' => Http::response([
            'message' => 'Invalid API Key',
        ], 401),
    ]);

    $service = new NabdaOtpService;
    $service->sendOtp('0551234567');
})->throws(NabdaOtpException::class, 'Invalid NabdaOTP API Key (401)');

test('it throws instance suspended exception on 403', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/send' => Http::response([
            'message' => 'Instance suspended',
        ], 403),
    ]);

    $service = new NabdaOtpService;
    $service->sendOtp('0551234567');
})->throws(NabdaOtpException::class, 'NabdaOTP Instance is suspended (403)');

test('it verifies valid otp successfully', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/verify' => Http::response([
            'message' => 'OTP verified successfully',
            'phone' => '213551234567',
        ], 200),
    ]);

    $service = new NabdaOtpService;
    $result = $service->verifyOtp('0551234567', '123456');

    expect($result->isSuccessful())->toBeTrue();
    expect($result->status)->toBe(200);
    expect($result->message)->toBe('OTP verified successfully');

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.nabda.test/api/v1/messages/otp/verify'
            && $request['phone'] === '213551234567'
            && $request['code'] === '123456';
    });
});

test('it returns unsuccessful result on invalid or expired code without throwing', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/verify' => Http::response([
            'message' => 'Invalid or expired code',
        ], 400),
    ]);

    $service = new NabdaOtpService;
    $result = $service->verifyOtp('0551234567', '999999');

    expect($result->isSuccessful())->toBeFalse();
    expect($result->isInvalidOrExpired())->toBeTrue();
    expect($result->status)->toBe(400);
    expect($result->errorCode)->toBe('INVALID_OR_EXPIRED_CODE');
    expect($result->message)->toBe('Invalid or expired code');
});

test('it sends custom whatsapp message successfully', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/send' => Http::response([
            'message' => 'Message successfully enqueued',
        ], 200),
    ]);

    $service = new NabdaOtpService;
    $result = $service->sendMessage('0551234567', 'Your code is 654321');

    expect($result->isSuccessful())->toBeTrue();
    expect($result->status)->toBe(200);

    Http::assertSent(function (Request $request) {
        return $request->url() === 'https://api.nabda.test/api/v1/messages/send'
            && $request['phone'] === '213551234567'
            && $request['message'] === 'Your code is 654321';
    });
});

test('it rejects messages exceeding 4096 characters', function () {
    $service = new NabdaOtpService;
    $longMessage = str_repeat('a', 4097);

    $service->sendMessage('0551234567', $longMessage);
})->throws(InvalidArgumentException::class, 'maximum allowed length of 4096');

test('it formats and sends custom otp with custom template', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/send' => Http::response([
            'message' => 'Message successfully enqueued',
        ], 200),
    ]);

    $service = new NabdaOtpService;
    $result = $service->sendCustomOtp('0551234567', '458921', 'Rendee App: رمز الدخول الخاص بك هو :code');

    expect($result->isSuccessful())->toBeTrue();

    Http::assertSent(function (Request $request) {
        return $request['phone'] === '213551234567'
            && $request['message'] === 'Rendee App: رمز الدخول الخاص بك هو 458921';
    });
});

test('it works through the facade and service container binding', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/send' => Http::response([
            'message' => 'OTP sent successfully',
        ], 200),
    ]);

    expect(app(NabdaOtpServiceInterface::class))->toBeInstanceOf(NabdaOtpService::class);

    $result = NabdaOtp::sendOtp('0551234567');
    expect($result->isSuccessful())->toBeTrue();
});

test('it throws request failed exception on 500 server error', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/send' => Http::response([
            'message' => 'Internal server error',
        ], 500),
    ]);

    $service = new NabdaOtpService(retryTimes: 1, retrySleepMs: 0);
    $service->sendOtp('0551234567');
})->throws(NabdaOtpException::class, 'Internal server error');

test('it uses default template for sendCustomOtp when template argument is omitted', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/send' => Http::response([
            'message' => 'Message successfully enqueued',
        ], 200),
    ]);

    $service = new NabdaOtpService(defaultTemplate: 'رمز التحقق: :code');
    $service->sendCustomOtp('0551234567', '998877');

    Http::assertSent(function (Request $request) {
        return $request['phone'] === '213551234567'
            && $request['message'] === 'رمز التحقق: 998877';
    });
});

test('it converts result to array correctly', function () {
    $result = new NabdaOtpResult(
        successful: true,
        status: 200,
        message: 'Success',
        data: ['id' => 'msg_123'],
        errorCode: null
    );

    expect($result->toArray())->toBe([
        'successful' => true,
        'status' => 200,
        'message' => 'Success',
        'data' => ['id' => 'msg_123'],
        'error_code' => null,
    ]);
});
