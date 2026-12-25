<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\BillController;
use App\Http\Controllers\BillHistoryController;
use App\Http\Controllers\CreditNoteController;

Route::prefix('dashboard/bills')->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->group(function () {
    Route::get('/list', [BillController::class, 'index'])->name('bills');
    Route::get('/create', [BillController::class, 'create'])->name('bills.create');
    Route::post('/create', [BillController::class, 'store'])->name('bills.store');
    Route::get('/{bill}/edit', [BillController::class, 'edit'])->name('bills.edit');
    Route::get('/download/{bill}', [BillController::class, 'downloadInvoice'])->name('bills.download');
    Route::get('/{bill}/history', BillHistoryController::class)->name('bills.history');
    Route::get('/send_by_mail/{bill}', [BillController::class, 'sendByMail'])->name('bills.sendByMail');
    Route::delete('/{bill}', [BillController::class, 'destroy'])->name('bills.destroy');
    Route::get('/bills/export/{year}', [BillController::class, 'exportYearlyCsv'])->name('bills.exportYearlyCsv');
    Route::post('/{bill}/payments', [BillController::class, 'storePayment'])->name('bills.payments.store');
    Route::post('/{bill}/send-balance', [BillController::class, 'sendBalance'])->name('bills.sendBalance');
    Route::delete('/{bill}/payments/{payment}', [BillController::class, 'destroyPayment'])->name('bills.payments.destroy');
    Route::post('/{bill}/credit-notes', [CreditNoteController::class, 'store'])->name('bills.creditNotes.store');
    Route::post('/{bill}/write-offs', [CreditNoteController::class, 'writeOff'])->name('bills.writeOffs.store');
    Route::get('/credit-notes/{creditNote}/download', [CreditNoteController::class, 'download'])->name('creditNotes.download');
    Route::post('/credit-notes/{creditNote}/send', [CreditNoteController::class, 'send'])->name('creditNotes.send');
    Route::post('/{bill}/send-reminder/{reminderNumber}', [BillController::class, 'sendReminder'])
        ->name('bills.sendReminder')
        ->where('reminderNumber', '[12]');
});
