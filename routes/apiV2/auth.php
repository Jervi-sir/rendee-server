<?php

use App\Http\Controllers\V2\Auth\AccountController;
use App\Http\Controllers\V2\Auth\ChangePasswordController;
use App\Http\Controllers\V2\Auth\DeviceController;
use App\Http\Controllers\V2\Auth\ForgotPasswordController;
use App\Http\Controllers\V2\Auth\LoginController;
use App\Http\Controllers\V2\Auth\LogoutController;
use App\Http\Controllers\V2\Auth\MeController;
use App\Http\Controllers\V2\Auth\RegisterController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V2 Auth Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {
  // Public
  Route::post('login', [LoginController::class, 'store'])->name('api.v2.auth.login');
  Route::post('register', [RegisterController::class, 'store'])->name('api.v2.auth.register');
  Route::post('account/recover-request', [AccountController::class, 'requestRecovery'])->name('api.v2.auth.account.recover-request');

  Route::prefix('forgot-password')->group(function () {
    Route::post('send-otp', [ForgotPasswordController::class, 'sendOtp'])->name('api.v2.auth.forgot-password.send-otp');
    Route::post('verify-otp', [ForgotPasswordController::class, 'verifyOtp'])->name('api.v2.auth.forgot-password.verify-otp');
    Route::post('reset', [ForgotPasswordController::class, 'resetPassword'])->name('api.v2.auth.forgot-password.reset');
  });

  // Authenticated
  Route::middleware('auth:sanctum')->group(function () {
    Route::get('me', MeController::class)->name('api.v2.auth.me');
    Route::post('logout', LogoutController::class)->name('api.v2.auth.logout');
    Route::post('change-password', ChangePasswordController::class)->name('api.v2.auth.change-password');

    Route::post('devices', [DeviceController::class, 'store'])->name('api.v2.auth.devices.store');
    Route::delete('devices', [DeviceController::class, 'destroy'])->name('api.v2.auth.devices.destroy');
    Route::delete('account', [AccountController::class, 'destroy'])->name('api.v2.auth.account.destroy');
  });
});
