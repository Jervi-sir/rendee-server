<?php

use App\Http\Controllers\V2\Commons\AppVersionController;
use App\Http\Controllers\V2\Commons\CatalogController;
use App\Http\Controllers\V2\Commons\ContactController;
use App\Http\Controllers\V2\Commons\SupprtMessageController;
use App\Http\Controllers\V2\Commons\TermsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| V2 Common Routes
|--------------------------------------------------------------------------
*/

// Public
Route::get('app/version-check', [AppVersionController::class, 'check'])->name('api.v2.app.version-check');
Route::get('catalogs', [CatalogController::class, 'index'])->name('api.v2.catalogs');
Route::get('support-messages/info', [SupprtMessageController::class, 'info'])->name('api.v2.support-messages.info');
Route::post('support-messages', [SupprtMessageController::class, 'store'])->name('api.v2.support-messages.store');

Route::prefix('terms')->name('api.v2.terms.')->group(function () {
    Route::get('/', [TermsController::class, 'index'])->name('index');
    Route::get('patient', [TermsController::class, 'patient'])->name('patient');
    Route::get('partner', [TermsController::class, 'partner'])->name('partner');
    Route::get('actions', [TermsController::class, 'actions'])->name('actions');
});

// Authenticated
Route::middleware('auth:sanctum')->group(function () {
    Route::prefix('contacts')->group(function () {
        Route::get('/', [ContactController::class, 'index'])->name('api.v2.contacts.index');
        Route::get('{id}', [ContactController::class, 'show'])->name('api.v2.contacts.show');
        Route::post('upsert', [ContactController::class, 'upsert'])->name('api.v2.contacts.upsert');
        Route::delete('{id}', [ContactController::class, 'destroy'])->name('api.v2.contacts.destroy');
    });
});
