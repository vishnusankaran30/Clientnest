<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\FollowUpController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\NoteController;
use App\Http\Controllers\Intake\WebhookController;
use Illuminate\Support\Facades\Route;

// URLs here start with /api. No sessions or CSRF: each endpoint authenticates itself.
Route::post('/webhooks/leads', WebhookController::class)
    ->middleware('throttle:webhook')
    ->name('webhooks.leads');

// Version prefix, so a future v2 can change without breaking existing clients.
Route::prefix('v1')->name('api.')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:login')
        ->name('login');

    Route::middleware(['auth:sanctum', 'throttle:api', 'api.account'])->group(function () {
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        // No create/edit routes: those only serve HTML forms.
        Route::apiResource('leads', LeadController::class)->except('update');
        Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');

        Route::prefix('leads/{lead}')->name('leads.')->scopeBindings()->group(function () {
            Route::get('/notes', [NoteController::class, 'index'])->name('notes.index');
            Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
            Route::delete('/notes/{note}', [NoteController::class, 'destroy'])
                ->can('delete', 'note')
                ->name('notes.destroy');

            Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
            Route::post('/follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
            Route::patch('/follow-ups/{followUp}/complete', [FollowUpController::class, 'complete'])
                ->can('complete', 'followUp')
                ->name('follow-ups.complete');
            Route::delete('/follow-ups/{followUp}', [FollowUpController::class, 'destroy'])
                ->can('delete', 'followUp')
                ->name('follow-ups.destroy');
        });
    });
});
