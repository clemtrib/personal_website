<?php

use App\Http\Controllers\ServiceOfferController;
use Illuminate\Support\Facades\Route;

// Offres de service : ouvertes à tous les abonnés (portfolio pour l'admin, profil public pour les freelances)
Route::prefix('dashboard/service-offers')->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->group(function () {
    Route::get('/list', [ServiceOfferController::class, 'index'])->name('service-offers');
    Route::get('/create', [ServiceOfferController::class, 'create'])->name('service-offers.create');
    Route::post('/create', [ServiceOfferController::class, 'store'])->name('service-offers.store');
    Route::patch('/settings', [ServiceOfferController::class, 'updateSettings'])->name('service-offers.settings');
    Route::post('/suggestions', [ServiceOfferController::class, 'addSuggestions'])->name('service-offers.suggestions');
    Route::post('/reorder', [ServiceOfferController::class, 'reorder'])->name('service-offers.reorder');
    Route::get('/{offer}/edit', [ServiceOfferController::class, 'edit'])->name('service-offers.edit');
    Route::put('/{offer}', [ServiceOfferController::class, 'update'])->name('service-offers.update');
    Route::patch('/{offer}/toggle-visibility', [ServiceOfferController::class, 'toggleVisibility'])->name('service-offers.toggleVisibility');
    Route::delete('/{offer}', [ServiceOfferController::class, 'destroy'])->name('service-offers.destroy');
});
