<?php

use App\Http\Controllers\V2\Patient\ActionController;
use App\Http\Controllers\V2\Patient\BookingController;
use App\Http\Controllers\V2\Patient\FeedController;
use App\Http\Controllers\V2\Patient\FeedMapController;
use App\Http\Controllers\V2\Patient\MyProfileController;
use App\Http\Controllers\V2\Patient\NotesController;
use App\Http\Controllers\V2\Patient\OnboardingController;
use App\Http\Controllers\V2\Patient\PartnerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V2 Patient Routes
|--------------------------------------------------------------------------
*/

// Public / Optional Auth
Route::prefix('patient')
    ->name('api.v2.patient.')
    ->group(function () {
        Route::get('feed', [FeedController::class, 'index'])->name('feed');
        Route::get('map', [FeedMapController::class, 'index'])->name('map');
        Route::get('partners/{id}', [PartnerController::class, 'show'])->name('partners.show');
    });

// Authenticated
Route::middleware('auth:sanctum')
    ->prefix('patient')
    ->name('api.v2.patient.')
    ->group(function () {
        // Profile
        Route::get('profile', [MyProfileController::class, 'show'])->name('profile.show');
        Route::match(['put', 'patch', 'post'], 'profile', [MyProfileController::class, 'update'])->name('profile.update');

        // Onboarding
        Route::get('onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
        Route::post('onboarding', [OnboardingController::class, 'update'])->name('onboarding.update');

        // Bookings (attempt must be registered before bookings/{id})
        Route::get('bookings/attempt', [BookingController::class, 'attemptBooking'])->name('bookings.attempt');
        Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{id}', [BookingController::class, 'show'])->name('bookings.show');
        Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::match(['put', 'patch'], 'bookings/{id}', [BookingController::class, 'update'])->name('bookings.update');

        // Actions
        Route::post('toggle-like', [ActionController::class, 'toggleLike'])->name('toggle-like');

        // Notes
        Route::get('notes', [NotesController::class, 'index'])->name('notes.index');
        Route::get('notes/{id}', [NotesController::class, 'show'])->name('notes.show');
    });
