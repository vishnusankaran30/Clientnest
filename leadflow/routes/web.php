<?php

use App\Http\Controllers\Auth\AcceptInvitationController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\Communication\CommunicationController;
use App\Http\Controllers\Communication\ContactLogController;
use App\Http\Controllers\Communication\MeetingController;
use App\Http\Controllers\Communication\WhatsappTemplateController;
use App\Http\Controllers\Customers\CustomerController;
use App\Http\Controllers\Customers\LeadConversionController;
use App\Http\Controllers\Customers\ContactController;
use App\Http\Controllers\Customers\CustomerExportController;
use App\Http\Controllers\Customers\CustomerFollowUpController;
use App\Http\Controllers\Customers\CustomerNoteController;
use App\Http\Controllers\Customers\DealController;
use App\Http\Controllers\Customers\PaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Intake\QuoteController;
use App\Http\Controllers\Leads\FollowUpController;
use App\Http\Controllers\Leads\LeadController;
use App\Http\Controllers\Leads\LeadExportController;
use App\Http\Controllers\Leads\LeadImportController;
use App\Http\Controllers\Leads\LeadStatusController;
use App\Http\Controllers\Leads\NoteController;
use App\Http\Controllers\Leads\PipelineController;
use App\Http\Controllers\Settings\AvatarController;
use App\Http\Controllers\Settings\OtherSessionsController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\TwoFactorSettingsController;
use App\Http\Controllers\Team\IntegrationController;
use App\Http\Controllers\Team\InvitationController;
use App\Http\Controllers\Team\TeamController;
use App\Http\Controllers\Team\UserStatusController;
use App\Models\Invitation;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

// Public demo landing page.
Route::get('/quote/{company:public_key}', [QuoteController::class, 'create'])->name('quote.create');
Route::post('/quote/{company:public_key}', [QuoteController::class, 'store'])
    ->middleware(['throttle:quote', 'honeypot'])
    ->name('quote.store');

// Invitation links. Not "guest" only: a signed-in visitor is told to log out first.
Route::middleware('throttle:accept-invitation')->group(function () {
    Route::get('/invitations/{token}', [AcceptInvitationController::class, 'show'])->name('invitations.show');
    Route::post('/invitations/{token}', [AcceptInvitationController::class, 'store'])->name('invitations.accept');
});

// Guests only (logged-in users are redirected to the dashboard).
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])
        ->middleware(['throttle:register', 'honeypot']);

    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login');

    // Step 2 of login for users with 2FA (they have passed the password check only).
    Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'create'])
        ->name('two-factor.challenge');
    Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:login');

    // Forgot / reset password. Laravel convention names these routes "password.*".
    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])
        ->middleware(['throttle:password-email', 'honeypot'])
        ->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->middleware('throttle:password-reset')
        ->name('password.update');
});

// Logged in, but email may not be verified yet.
Route::middleware('auth')->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:verification')
        ->name('verification.send');

    // Reachable while unverified, so a mistyped email address can be corrected.
    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/settings/profile', [ProfileController::class, 'update'])
        ->middleware(['throttle:profile', 'demo.protect'])
        ->name('profile.update');
    Route::get('/users/{user}/avatar', [AvatarController::class, 'show'])
        ->can('view', 'user')
        ->name('users.avatar');
});

// Logged in AND verified: the actual app.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/leads/export', LeadExportController::class)
        ->middleware('throttle:bulk')
        ->name('leads.export');

    Route::middleware('admin')->prefix('leads/import')->name('leads.import.')->group(function () {
        Route::get('/', [LeadImportController::class, 'create'])->name('create');
        Route::get('/sample', [LeadImportController::class, 'sample'])->name('sample');
        Route::post('/', [LeadImportController::class, 'store'])->middleware('throttle:bulk')->name('store');
        Route::get('/{import}', [LeadImportController::class, 'show'])->name('show');
        Route::post('/{import}/confirm', [LeadImportController::class, 'confirm'])->name('confirm');
    });

    Route::middleware('admin')->group(function () {
        Route::get('/integrations', [IntegrationController::class, 'show'])->name('integrations.show');
        Route::post('/integrations/webhook-secret', [IntegrationController::class, 'rotateSecret'])
            ->middleware('throttle:password-confirm')
            ->name('integrations.secret');
    });

    // One line = the 7 standard CRUD routes (leads.index, leads.create, ...).
    Route::resource('leads', LeadController::class);
    Route::get('/pipeline', PipelineController::class)->name('pipeline');
    Route::patch('/leads/{lead}/status', LeadStatusController::class)
        ->middleware('throttle:lead-status')
        ->name('leads.status');

    Route::post('/leads/{lead}/convert', LeadConversionController::class)->name('leads.convert');
    Route::get('/customers/export', CustomerExportController::class)
        ->middleware('throttle:bulk')
        ->name('customers.export');
    // Customers are created by converting a lead, so there is no create route.
    Route::resource('customers', CustomerController::class)->except(['create', 'store']);

    // Calling, WhatsApp and meetings: the same actions for leads and customers.
    foreach (['lead', 'customer'] as $subject) {
        Route::prefix("{$subject}s/{{$subject}}")->name("{$subject}s.")->middleware('throttle:contact-log')->group(function () use ($subject) {
            Route::post('/calls', [ContactLogController::class, "{$subject}Call"])->name('calls.store');
            Route::post('/whatsapp', [ContactLogController::class, "{$subject}Whatsapp"])->name('whatsapp.store');
            Route::post('/meetings', [MeetingController::class, 'storeFor'.ucfirst($subject)])->name('meetings.store');
        });
    }
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
    Route::post('/meetings/{meeting}/email', [MeetingController::class, 'email'])
        ->middleware('throttle:meeting-email')
        ->name('meetings.email');
    Route::patch('/meetings/{meeting}/cancel', [MeetingController::class, 'cancel'])->name('meetings.cancel');
    Route::get('/calls-meetings', [CommunicationController::class, 'index'])->name('communications.index');
    Route::get('/calls-meetings/export', [CommunicationController::class, 'export'])
        ->middleware('throttle:bulk')
        ->name('communications.export');

    Route::middleware('admin')->prefix('settings/whatsapp-templates')->name('whatsapp-templates.')->group(function () {
        Route::get('/', [WhatsappTemplateController::class, 'index'])->name('index');
        Route::post('/', [WhatsappTemplateController::class, 'store'])->name('store');
        Route::put('/{template}', [WhatsappTemplateController::class, 'update'])->name('update');
        Route::delete('/{template}', [WhatsappTemplateController::class, 'destroy'])->name('destroy');
    });

    // scopeBindings(): the child record must belong to {customer}, or it is a 404.
    Route::prefix('customers/{customer}')->name('customers.')->scopeBindings()->group(function () {
        foreach (['contacts' => ContactController::class, 'deals' => DealController::class, 'payments' => PaymentController::class] as $name => $controller) {
            $parameter = '{'.\Illuminate\Support\Str::singular($name).'}';

            Route::post("/{$name}", [$controller, 'store'])->name("{$name}.store");
            Route::put("/{$name}/{$parameter}", [$controller, 'update'])->name("{$name}.update");
            Route::delete("/{$name}/{$parameter}", [$controller, 'destroy'])->name("{$name}.destroy");
        }

        Route::post('/notes', [CustomerNoteController::class, 'store'])->name('notes.store');
        Route::delete('/notes/{note}', [CustomerNoteController::class, 'destroy'])
            ->can('delete', 'note')
            ->name('notes.destroy');

        Route::post('/follow-ups', [CustomerFollowUpController::class, 'store'])->name('follow-ups.store');
        Route::patch('/follow-ups/{followUp}/complete', [CustomerFollowUpController::class, 'complete'])
            ->can('complete', 'followUp')
            ->name('follow-ups.complete');
        Route::delete('/follow-ups/{followUp}', [CustomerFollowUpController::class, 'destroy'])
            ->can('delete', 'followUp')
            ->name('follow-ups.destroy');
    });

    // scopeBindings(): {note} and {followUp} must belong to {lead}, or it is a 404.
    Route::prefix('leads/{lead}')->name('leads.')->scopeBindings()->group(function () {
        Route::post('/notes', [NoteController::class, 'store'])->name('notes.store');
        Route::delete('/notes/{note}', [NoteController::class, 'destroy'])
            ->can('delete', 'note')
            ->name('notes.destroy');

        Route::post('/follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
        Route::patch('/follow-ups/{followUp}/complete', [FollowUpController::class, 'complete'])
            ->can('complete', 'followUp')
            ->name('follow-ups.complete');
        Route::delete('/follow-ups/{followUp}', [FollowUpController::class, 'destroy'])
            ->can('delete', 'followUp')
            ->name('follow-ups.destroy');
    });

    Route::post('/settings/profile/avatar', [AvatarController::class, 'update'])
        ->middleware(['throttle:profile', 'avatars.enabled'])
        ->name('profile.avatar.update');
    Route::delete('/settings/profile/avatar', [AvatarController::class, 'destroy'])->middleware('avatars.enabled')->name('profile.avatar.destroy');

    Route::prefix('settings/security')->name('security.')->group(function () {
        Route::get('/', [SecurityController::class, 'show'])->name('show');
        Route::delete('/other-sessions', [OtherSessionsController::class, 'destroy'])
            ->middleware('throttle:password-confirm')
            ->name('sessions.destroy-others');
        Route::post('/two-factor', [TwoFactorSettingsController::class, 'enable'])
            ->middleware(['throttle:password-confirm', 'demo.protect'])
            ->name('two-factor.enable');
        Route::post('/two-factor/confirm', [TwoFactorSettingsController::class, 'confirm'])
            ->middleware('throttle:6,1')
            ->name('two-factor.confirm');
        Route::delete('/two-factor', [TwoFactorSettingsController::class, 'disable'])
            ->middleware(['throttle:password-confirm', 'demo.protect'])
            ->name('two-factor.disable');
        Route::put('/password', [PasswordController::class, 'update'])
            ->middleware(['throttle:password-confirm', 'demo.protect'])
            ->name('password.update');
    });
});

// Admin only. "admin" guards the whole group; ->can() checks the individual record.
Route::middleware(['auth', 'verified', 'admin'])->prefix('team')->name('team.')->group(function () {
    Route::get('/', [TeamController::class, 'index'])->name('index');

    Route::post('/invitations', [InvitationController::class, 'store'])
        ->middleware('throttle:invitations')
        ->can('create', Invitation::class)
        ->name('invitations.store');
    Route::post('/invitations/{invitation}/resend', [InvitationController::class, 'resend'])
        ->middleware('throttle:invitations')
        ->can('manage', 'invitation')
        ->name('invitations.resend');
    Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy'])
        ->can('manage', 'invitation')
        ->name('invitations.destroy');

    Route::patch('/users/{user}/deactivate', [UserStatusController::class, 'deactivate'])
        ->can('changeStatus', 'user')
        ->name('users.deactivate');
    Route::patch('/users/{user}/activate', [UserStatusController::class, 'activate'])
        ->can('changeStatus', 'user')
        ->name('users.activate');
});
