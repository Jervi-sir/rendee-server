<?php

use App\Http\Controllers\V2\Partner\BookingController;
use App\Http\Controllers\V2\Partner\CalendarController;
use App\Http\Controllers\V2\Partner\DashboardController;
use App\Http\Controllers\V2\Partner\NotesController;
use App\Http\Controllers\V2\Partner\OnboardingController;
use App\Http\Controllers\V2\Partner\PartnerServiceController;
use App\Http\Controllers\V2\Partner\PatientController;
use App\Http\Controllers\V2\Partner\PaymentController;
use App\Http\Controllers\V2\Partner\ProfileController;
use App\Http\Controllers\V2\Partner\ScheduleController;
use App\Http\Controllers\V2\Partner\ServicesController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V2 Partner Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')
    ->prefix('partner')
    ->name('api.v2.partner.')
    ->group(function () {
        // Dashboard & Calendar
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('calendar', [CalendarController::class, 'index'])->name('calendar');

        // Payment
        Route::get('payment/subscription-url', [PaymentController::class, 'subscriptionUrl'])->name('payment.subscription-url');
        Route::get('payment/more-services-url', [PaymentController::class, 'moreServicesUrl'])->name('payment.more-services-url');

        // Profile
        Route::get('profile', [ProfileController::class, 'show'])->name('profile.show');
        Route::match(['put', 'patch'], 'profile', [ProfileController::class, 'update'])->name('profile.update');

        // Schedule
        Route::get('schedule', [ScheduleController::class, 'show'])->name('schedule.show');
        Route::post('schedule/upsert', [ScheduleController::class, 'upsert'])->name('schedule.upsert');

        // Services
        Route::get('services', [PartnerServiceController::class, 'index'])->name('services.index');
        Route::get('services/{id}', [ServicesController::class, 'show'])->name('services.show');
        Route::post('services', [PartnerServiceController::class, 'store'])->name('services.store');
        Route::match(['put', 'patch'], 'services/{id}', [PartnerServiceController::class, 'update'])->name('services.update');
        Route::delete('services/{id}', [PartnerServiceController::class, 'destroy'])->name('services.destroy');

        // Onboarding
        Route::prefix('onboarding')->name('onboarding.')->group(function () {
            Route::get('/', [OnboardingController::class, 'index'])->name('index');
            Route::post('complete', [OnboardingController::class, 'complete'])->name('complete');
            Route::post('speciality', [OnboardingController::class, 'stepSpeciality'])->name('speciality');
            Route::post('location', [OnboardingController::class, 'stepLocation'])->name('location');
            Route::post('services', [OnboardingController::class, 'stepServices'])->name('services');
            Route::post('schedule', [OnboardingController::class, 'stepSchedule'])->name('schedule');
            Route::post('contacts', [OnboardingController::class, 'stepContacts'])->name('contacts');
        });

        // Bookings
        Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{id}', [BookingController::class, 'show'])->name('bookings.show');
        Route::match(['put', 'patch'], 'bookings/{id}', [BookingController::class, 'update'])->name('bookings.update');

        // Patients & Notes
        Route::get('patients', [PatientController::class, 'index'])->name('patients.index');
        Route::match(['put', 'patch'], 'patients/notes/{noteId}', [PatientController::class, 'updateNote'])->name('patients.notes.update');
        Route::delete('patients/notes/{noteId}', [PatientController::class, 'destroyNote'])->name('patients.notes.destroy');
        Route::get('patients/{id}', [PatientController::class, 'show'])->name('patients.show');
        Route::post('patients/{id}/notes', [PatientController::class, 'storeNote'])->name('patients.notes.store');

        // Notes
        Route::get('notes', [NotesController::class, 'index'])->name('notes.index');
        Route::post('notes', [NotesController::class, 'store'])->name('notes.store');
        Route::match(['put', 'patch'], 'notes/{id}', [NotesController::class, 'update'])->name('notes.update');
        Route::delete('notes/{id}', [NotesController::class, 'destroy'])->name('notes.destroy');
    });
