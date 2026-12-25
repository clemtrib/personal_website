<?php

use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\LandingContentController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\LegalPageController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ProfileReportController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\TwoFactorController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('settings/profile/export', [ProfileController::class, 'export'])->middleware('throttle:3,10')->name('profile.export');

    Route::get('settings/billing', [ProfileController::class, 'editBilling'])->name('billing.edit');
    Route::patch('settings/billing', [ProfileController::class, 'updateBilling'])->name('billing.update');
    Route::post('settings/billing/logo', [ProfileController::class, 'updateLogo'])->name('profile.logo');
    Route::delete('settings/billing/logo', [ProfileController::class, 'deleteLogo'])->name('profile.logo.delete');

    Route::get('settings/freelancer', [ProfileController::class, 'editFreelancer'])->name('freelancer.edit');
    Route::patch('settings/freelancer', [ProfileController::class, 'updateFreelancer'])->name('freelancer.update');
    Route::post('settings/freelancer/geocode', [ProfileController::class, 'geocode'])->middleware('throttle:10,1')->name('freelancer.geocode');
    Route::post('settings/freelancer/photo', [ProfileController::class, 'updateProfilePhoto'])->name('freelancer.photo');
    Route::delete('settings/freelancer/photo', [ProfileController::class, 'deleteProfilePhoto'])->name('freelancer.photo.delete');
    Route::get('settings/template', [ProfileController::class, 'editTemplate'])->name('template.edit');
    Route::patch('settings/template', [ProfileController::class, 'updateTemplate'])->name('template.update');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->name('password.update');

    // Double authentification (TOTP)
    Route::get('settings/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.show');
    Route::post('settings/two-factor', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('settings/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
        Route::post('settings/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateCodes'])->name('two-factor.recovery-codes');
        Route::delete('settings/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
    });

    Route::get('settings/appearance', function () {
        return Inertia::render('settings/Appearance');
    })->name('appearance');

    Route::get('settings/subscription', [SubscriptionController::class, 'settings'])->name('subscription.settings');

    Route::get('settings/payment', [ProfileController::class, 'editPayment'])->name('payment.edit');
    Route::patch('settings/payment', [ProfileController::class, 'updatePayment'])->name('payment.update');
    Route::delete('settings/payment', [ProfileController::class, 'destroyPayment'])->name('payment.destroy');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/users', [AdminUserController::class, 'index'])->name('admin.users');
    Route::get('/users/{user}/payment', [AdminUserController::class, 'editPayment'])->name('admin.users.payment');
    Route::patch('/users/{user}/payment', [AdminUserController::class, 'updatePayment'])->name('admin.users.payment.update');
    Route::delete('/users/{user}/payment', [AdminUserController::class, 'destroyPayment'])->name('admin.users.payment.destroy');

    Route::get('/reports', [ProfileReportController::class, 'index'])->name('admin.reports');
    Route::patch('/reports/{report}', [ProfileReportController::class, 'update'])->name('admin.reports.update');
    Route::post('/reports/{report}/hide', [ProfileReportController::class, 'hide'])->name('admin.reports.hide');

    Route::get('/legal', [LegalPageController::class, 'index'])->name('admin.legal');
    Route::get('/legal/{legalPage}/edit', [LegalPageController::class, 'edit'])->name('admin.legal.edit');
    Route::patch('/legal/{legalPage}', [LegalPageController::class, 'update'])->name('admin.legal.update');

    Route::get('/support', [AdminSupportController::class, 'index'])->name('admin.support');
    Route::patch('/support/{supportMessage}/read', [AdminSupportController::class, 'markRead'])->name('admin.support.read');

    Route::get('/landing', [LandingContentController::class, 'edit'])->name('admin.landing');
    Route::patch('/landing', [LandingContentController::class, 'update'])->name('admin.landing.update');

    Route::get('/languages', [LanguageController::class, 'index'])->name('admin.languages');
    Route::get('/languages/create', [LanguageController::class, 'create'])->name('admin.languages.create');
    Route::post('/languages', [LanguageController::class, 'store'])->name('admin.languages.store');
    Route::post('/languages/reorder', [LanguageController::class, 'reorder'])->name('admin.languages.reorder');
    Route::get('/languages/{language}/edit', [LanguageController::class, 'edit'])->name('admin.languages.edit');
    Route::patch('/languages/{language}', [LanguageController::class, 'update'])->name('admin.languages.update');
    Route::delete('/languages/{language}', [LanguageController::class, 'destroy'])->name('admin.languages.destroy');

    Route::get('/alerts', [AlertController::class, 'index'])->name('admin.alerts');
    Route::post('/alerts/reorder', [AlertController::class, 'reorder'])->name('admin.alerts.reorder');
    Route::get('/alerts/create', [AlertController::class, 'create'])->name('admin.alerts.create');
    Route::post('/alerts', [AlertController::class, 'store'])->name('admin.alerts.store');
    Route::get('/alerts/{alert}/edit', [AlertController::class, 'edit'])->name('admin.alerts.edit');
    Route::patch('/alerts/{alert}', [AlertController::class, 'update'])->name('admin.alerts.update');
    Route::delete('/alerts/{alert}', [AlertController::class, 'destroy'])->name('admin.alerts.destroy');
});
