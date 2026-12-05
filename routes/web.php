<?php

use App\Http\Controllers\Admin\CompetitionController as AdminCompetitionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\EventReportController;
use App\Http\Controllers\Admin\FormFieldController;
use App\Http\Controllers\Admin\LegalDocumentController as AdminLegalDocumentController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Admin\PaymentSettingController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\SecurityEventController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WaitlistController as AdminWaitlistController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Site\EventController as SiteEventController;
use App\Http\Controllers\Site\LegalDocumentController;
use App\Http\Controllers\Site\OrderLinkController;
use App\Http\Controllers\Site\RegistrationController;
use App\Http\Controllers\Site\WaitlistController;
use Illuminate\Support\Facades\Route;

// --- Public site ---
Route::get('/', [SiteEventController::class, 'index'])->name('home');
Route::get('/zawody/{event:slug}', [SiteEventController::class, 'show'])->name('events.show');
Route::post('/zawody/{event:slug}/zapisz', [RegistrationController::class, 'store'])
    ->middleware('throttle:10,1')->name('registrations.store');
Route::post('/zawody/{event:slug}/lista-rezerwowa/{competition}', [WaitlistController::class, 'store'])
    ->middleware('throttle:10,1')->name('waitlist.store');
Route::middleware('signed')->prefix('lista-rezerwowa/{entry:public_id}')->name('waitlist.')->group(function () {
    Route::get('/', [WaitlistController::class, 'show'])->name('show');
    Route::post('/przyjmij', [WaitlistController::class, 'accept'])->middleware('throttle:10,1')->name('accept');
    Route::post('/rezygnacja', [WaitlistController::class, 'withdraw'])->name('withdraw');
});
Route::get('/zawody/{event:slug}/dokumenty/{type}/{version?}', [LegalDocumentController::class, 'showForEvent'])
    ->whereNumber('version')->name('legal.event');
Route::get('/dokumenty/{type}/{version?}', [LegalDocumentController::class, 'show'])->whereNumber('version')->name('legal.show');
Route::get('/zamowienia/przypomnij', [OrderLinkController::class, 'create'])->name('order-links.create');
Route::post('/zamowienia/przypomnij', [OrderLinkController::class, 'store'])->middleware('throttle:order-links')->name('order-links.store');
Route::get('/zamowienia/{order:public_id}', [RegistrationController::class, 'showOrder'])
    ->middleware('signed')->name('orders.show');

// --- Payments ---
Route::get('/zamowienia/{order:public_id}/platnosc/przelewy24', [PaymentController::class, 'start'])->middleware('signed')->name('payments.start');
Route::get('/zamowienia/{order:public_id}/platnosc/{provider}', [PaymentController::class, 'startProvider'])->middleware('signed')->name('payments.start.provider');
Route::get('/platnosci/przelewy24/powrot/{order:public_id}', [PaymentController::class, 'paymentReturn'])->name('payments.return');
Route::post('/platnosci/przelewy24/powiadomienie', [PaymentController::class, 'notify'])->name('payments.notify');
Route::post('/platnosci/paynow/powiadomienie', [PaymentController::class, 'paynowNotify'])->name('payments.paynow.notify');
Route::post('/platnosci/autopay/itn', [PaymentController::class, 'autopayNotify'])->name('payments.autopay.itn');

// --- Staff authentication (no public sign-up) ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
    Route::get('/login/2fa', [TwoFactorChallengeController::class, 'create'])->name('two-factor.challenge');
    Route::post('/login/2fa', [TwoFactorChallengeController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.verify');
    Route::get('/haslo/przypomnij', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/haslo/przypomnij', [PasswordResetController::class, 'email'])->middleware('throttle:password-reset')->name('password.email');
    Route::get('/haslo/reset/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/haslo/reset', [PasswordResetController::class, 'update'])->middleware('throttle:password-reset')->name('password.update');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->prefix('profil')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'show'])->name('show');
    Route::put('/haslo', [ProfileController::class, 'updatePassword'])->middleware('throttle:5,1')->name('password');
    Route::post('/2fa', [ProfileController::class, 'startTwoFactor'])->name('two-factor.start');
    Route::post('/2fa/potwierdz', [ProfileController::class, 'confirmTwoFactor'])->middleware('throttle:two-factor')->name('two-factor.confirm');
    Route::post('/2fa/kody', [ProfileController::class, 'regenerateRecoveryCodes'])->middleware('throttle:5,1')->name('two-factor.recovery');
    Route::delete('/2fa', [ProfileController::class, 'disableTwoFactor'])->middleware('throttle:5,1')->name('two-factor.disable');
});

// --- Panel: staff (obsługa) and admin ---
Route::middleware(['auth', 'active', 'two-factor', 'can:staff'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('events/{event}/stats', [EventReportController::class, 'stats'])->name('events.stats');
    Route::get('events/{event}/start-list', [EventReportController::class, 'startList'])->name('events.start-list');
    Route::get('events/{event}/waitlist', [AdminWaitlistController::class, 'index'])->name('events.waitlist');
    Route::post('events/{event}/waitlist/process', [AdminWaitlistController::class, 'process'])->name('events.waitlist.process');
    Route::post('waitlist/{entry}/remove', [AdminWaitlistController::class, 'remove'])->name('waitlist.remove');
    Route::get('events/{event}/start-list.csv', [EventReportController::class, 'startListCsv'])->name('events.start-list.csv');
    Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
    Route::post('orders/{order}/confirm', [AdminOrderController::class, 'confirm'])->name('orders.confirm');
    Route::post('orders/{order}/cancel', [AdminOrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/resend', [AdminOrderController::class, 'resendLink'])->middleware('throttle:10,1')->name('orders.resend');
    Route::post('orders/{order}/entries/{entry}/cancel', [AdminOrderController::class, 'cancelEntry'])->name('orders.entries.cancel');
    Route::get('payments', [AdminPaymentController::class, 'index'])->name('payments.index');
    Route::get('payments/{payment}', [AdminPaymentController::class, 'show'])->name('payments.show');
    Route::post('payments/{payment}/retry', [AdminPaymentController::class, 'retry'])->name('payments.retry');
    Route::get('registrations', [AdminRegistrationController::class, 'index'])->name('registrations.index');
    Route::get('registrations/export', [AdminRegistrationController::class, 'export'])->name('registrations.export');
    Route::get('registrations/{registration}', [AdminRegistrationController::class, 'show'])->name('registrations.show');
    Route::get('registrations/{registration}/edit', [AdminRegistrationController::class, 'edit'])->name('registrations.edit');
    Route::patch('registrations/{registration}', [AdminRegistrationController::class, 'update'])->name('registrations.update');
});

Route::middleware(['auth', 'active', 'two-factor', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::resource('events', AdminEventController::class)->except(['show', 'destroy']);
    Route::post('events/{event}/publish', [AdminEventController::class, 'publish'])->name('events.publish');
    Route::post('events/{event}/unpublish', [AdminEventController::class, 'unpublish'])->name('events.unpublish');
    Route::post('events/{event}/copy', [AdminEventController::class, 'copy'])->name('events.copy');
    Route::post('events/{event}/cancel', [AdminEventController::class, 'cancel'])->name('events.cancel');
    Route::post('events/{event}/toggle-registrations', [AdminEventController::class, 'toggleRegistrations'])->name('events.toggle-registrations');
    Route::get('events/{event}/form-fields', [FormFieldController::class, 'index'])->name('form-fields.index');
    Route::post('events/{event}/form-fields', [FormFieldController::class, 'store'])->name('form-fields.store');
    Route::post('events/{event}/form-fields/copy', [FormFieldController::class, 'copyFrom'])->name('form-fields.copy');
    Route::patch('events/{event}/form-fields/{field}', [FormFieldController::class, 'update'])->name('form-fields.update');
    Route::post('events/{event}/form-fields/{field}/toggle', [FormFieldController::class, 'toggle'])->name('form-fields.toggle');
    Route::get('events/{event}/competitions', [AdminCompetitionController::class, 'index'])->name('competitions.index');
    Route::post('events/{event}/competitions', [AdminCompetitionController::class, 'store'])->name('competitions.store');
    Route::patch('events/{event}/competitions/{competition}', [AdminCompetitionController::class, 'update'])->name('competitions.update');
    Route::post('events/{event}/competitions/{competition}/duplicate', [AdminCompetitionController::class, 'duplicate'])->name('competitions.duplicate');
    Route::post('events/{event}/competitions/{competition}/toggle', [AdminCompetitionController::class, 'toggle'])->name('competitions.toggle');
    Route::get('events/{event}/competitions/{competition}/slots', [AdminCompetitionController::class, 'slots'])->name('competitions.slots');
    Route::post('events/{event}/competitions/{competition}/slots/generate', [AdminCompetitionController::class, 'generateSlots'])->name('competitions.slots.generate');
    Route::patch('events/{event}/competitions/{competition}/slots/{slot}', [AdminCompetitionController::class, 'updateSlot'])->name('competitions.slots.update');
    Route::get('settings/payments', [PaymentSettingController::class, 'edit'])->name('settings.payments.edit');
    Route::post('settings/payments', [PaymentSettingController::class, 'update'])->name('settings.payments.update');
    Route::post('settings/payments/test', [PaymentSettingController::class, 'test'])->name('settings.payments.test');
    Route::post('orders/{order}/anonymize', [AdminOrderController::class, 'anonymize'])->name('orders.anonymize');
    Route::get('legal-documents', [AdminLegalDocumentController::class, 'index'])->name('legal-documents.index');
    Route::get('legal-documents/create', [AdminLegalDocumentController::class, 'create'])->name('legal-documents.create');
    Route::post('legal-documents', [AdminLegalDocumentController::class, 'store'])->name('legal-documents.store');
    Route::get('legal-documents/{document}', [AdminLegalDocumentController::class, 'show'])->name('legal-documents.show');
    Route::post('legal-documents/{document}/publish', [AdminLegalDocumentController::class, 'publish'])->name('legal-documents.publish');
    Route::delete('legal-documents/{document}', [AdminLegalDocumentController::class, 'destroy'])->name('legal-documents.destroy');
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('users', [UserController::class, 'store'])->name('users.store');
    Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('users/{user}/reset', [UserController::class, 'sendReset'])->middleware('throttle:5,1')->name('users.reset');
    Route::get('security-events', [SecurityEventController::class, 'index'])->name('security-events.index');
});
