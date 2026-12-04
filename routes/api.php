<?php

use App\Http\Controllers\OtpTestController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

Route::get('/health', function () {
    return response()->json([
        'status' => 'alive',
        'app' => config('app.name', 'Rendee'),
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('api.health');

Route::prefix('v1')->group(function () {
    Route::get('/health', function () {
        return response()->json([
            'status' => 'alive',
            'version' => 'v1',
            'app' => config('app.name', 'Rendee'),
            'timestamp' => now()->toIso8601String(),
        ]);
    })->name('api.v1.health');

    require __DIR__ . '/api/common.php';
    require __DIR__ . '/api/patient.php';
    require __DIR__ . '/api/partner.php';
});


Route::prefix('v2')->group(function () {
    Route::get('/health', function () {
        return response()->json([
            'status' => 'alive',
            'version' => 'v1',
            'app' => config('app.name', 'Rendee'),
            'timestamp' => now()->toIso8601String(),
        ]);
    })->name('api.v1.health');

    require __DIR__ . '/apiV2/auth.php';
    require __DIR__ . '/apiV2/common.php';
    require __DIR__ . '/apiV2/patient.php';
    require __DIR__ . '/apiV2/partner.php';
});

if (! app()->isProduction()) {
    Route::prefix('test/otp')->group(function () {
        Route::post('/send', [OtpTestController::class, 'send'])->name('api.test.otp.send');
        Route::post('/check', [OtpTestController::class, 'check'])->name('api.test.otp.check');
    });
}
