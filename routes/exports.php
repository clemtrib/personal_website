<?php

use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard/exports')->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->group(function () {
    Route::get('/', [ExportController::class, 'index'])->name('exports');
    Route::get('/{type}', [ExportController::class, 'download'])->name('exports.download');
});
