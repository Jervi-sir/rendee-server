<?php

use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config()->set('services.nabda_otp.api_key', 'test_prod_key');
    config()->set('services.nabda_otp.base_url', 'https://api.nabda.test');
    config()->set('services.nabda_otp.default_country_code', '213');
});

test('send-otp endpoint validates required phone', function () {
    $response = $this->postJson(route('api.v1.nabda-otp.send-otp'), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['phone']);
});

test('send-otp endpoint successfully sends otp via Nabda', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/send' => Http::response([
            'message' => 'OTP sent successfully',
            'phone' => '213551234567',
        ], 200),
    ]);

    $response = $this->postJson(route('api.v1.nabda-otp.send-otp'), [
        'phone' => '0551234567',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'status' => 200,
            'message' => 'OTP sent successfully',
            'phone' => '213551234567',
        ]);
});

test('send-otp endpoint handles api error gracefully', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/send' => Http::response([
            'message' => 'Invalid API Key',
        ], 401),
    ]);

    $response = $this->postJson(route('api.v1.nabda-otp.send-otp'), [
        'phone' => '0551234567',
    ]);

    $response->assertStatus(401)
        ->assertJson([
            'success' => false,
            'status' => 401,
        ]);
});

test('verify-otp endpoint validates required phone and code', function () {
    $response = $this->postJson(route('api.v1.nabda-otp.verify-otp'), []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['phone', 'code']);
});

test('verify-otp endpoint successfully verifies valid code', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/verify' => Http::response([
            'message' => 'OTP verified successfully',
        ], 200),
    ]);

    $response = $this->postJson(route('api.v1.nabda-otp.verify-otp'), [
        'phone' => '0551234567',
        'code' => '123456',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'is_valid' => true,
            'status' => 200,
            'message' => 'OTP verified successfully',
            'phone' => '213551234567',
        ]);
});

test('verify-otp endpoint handles invalid or expired code as 400', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/otp/verify' => Http::response([
            'message' => 'Invalid or expired code',
        ], 400),
    ]);

    $response = $this->postJson(route('api.v1.nabda-otp.verify-otp'), [
        'phone' => '0551234567',
        'code' => '999999',
    ]);

    $response->assertStatus(400)
        ->assertJson([
            'success' => false,
            'is_valid' => false,
            'status' => 400,
            'message' => 'Invalid or expired code',
            'error_code' => 'INVALID_OR_EXPIRED_CODE',
        ]);
});

test('send-message endpoint successfully sends custom message', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/send' => Http::response([
            'message' => 'Message successfully enqueued',
        ], 200),
    ]);

    $response = $this->postJson(route('api.v1.nabda-otp.send-message'), [
        'phone' => '0551234567',
        'message' => 'Testing custom message in production',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'status' => 200,
            'phone' => '213551234567',
        ]);
});

test('send-message endpoint sends custom code with template', function () {
    Http::fake([
        'https://api.nabda.test/api/v1/messages/send' => Http::response([
            'message' => 'Message successfully enqueued',
        ], 200),
    ]);

    $response = $this->postJson(route('api.v1.nabda-otp.send-message'), [
        'phone' => '0551234567',
        'code' => '849201',
        'template' => 'Your test code is :code',
    ]);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'status' => 200,
        ]);
});
