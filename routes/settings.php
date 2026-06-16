<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\ProfileReportController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('auth')->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/billing', [ProfileController::class, 'editBilling'])->name('billing.edit');
    Route::patch('settings/billing', [ProfileController::class, 'updateBilling'])->name('billing.update');
    Route::post('settings/billing/logo', [ProfileController::class, 'updateLogo'])->name('profile.logo');
    Route::delete('settings/billing/logo', [ProfileController::class, 'deleteLogo'])->name('profile.logo.delete');

    Route::get('settings/freelancer', [ProfileController::class, 'editFreelancer'])->name('freelancer.edit');
    Route::patch('settings/freelancer', [ProfileController::class, 'updateFreelancer'])->name('freelancer.update');
    Route::post('settings/freelancer/photo', [ProfileController::class, 'updateProfilePhoto'])->name('freelancer.photo');
    Route::delete('settings/freelancer/photo', [ProfileController::class, 'deleteProfilePhoto'])->name('freelancer.photo.delete');

    Route::get('settings/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('settings/password', [PasswordController::class, 'update'])->name('password.update');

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
});
