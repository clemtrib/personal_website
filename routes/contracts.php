<?php

use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractSigningController;
use App\Http\Controllers\PublicContractSignatureController;
use Illuminate\Support\Facades\Route;

/*
 * Documents juridiques (abonnés) : même contrôleur, type déduit du nom de route.
 * - contracts.*      : contrats de service
 * - demand-letters.* : lettres de mise en demeure (factures impayées)
 * - ndas.*           : ententes de confidentialité
 * - amendments.*     : avenants à un contrat
 * - quotes.*         : soumissions (devis), convertibles en facture
 */
foreach (['contracts' => 'dashboard/contracts', 'demand-letters' => 'dashboard/demand-letters', 'ndas' => 'dashboard/ndas', 'amendments' => 'dashboard/amendments', 'quotes' => 'dashboard/quotes'] as $name => $prefix) {
    Route::prefix($prefix)->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->name($name)->group(function () use ($name) {
        Route::get('/list', [ContractController::class, 'index'])->name('');
        Route::post('/create', [ContractController::class, 'store'])->name('.store');
        if ($name === 'contracts') {
            Route::post('/{contract}/bills', [ContractController::class, 'syncBills'])->name('.bills');
        }
        if ($name === 'quotes') {
            Route::post('/{contract}/to-bill', [ContractController::class, 'toBill'])->name('.toBill');
        }
        if ($name === 'demand-letters') {
            Route::post('/from-bill/{bill}', [ContractController::class, 'fromBill'])->name('.fromBill');
        }

        Route::post('/clauses', [ContractController::class, 'storeClause'])->name('.clauses.store');
        Route::put('/clauses/{clause}', [ContractController::class, 'updateClause'])->name('.clauses.update');
        Route::delete('/clauses/{clause}', [ContractController::class, 'destroyClause'])->name('.clauses.destroy');

        Route::get('/{contract}/edit', [ContractController::class, 'edit'])->name('.edit');
        Route::put('/{contract}', [ContractController::class, 'update'])->name('.update');
        Route::post('/{contract}/finalize', [ContractController::class, 'finalize'])->name('.finalize');
        Route::post('/{contract}/duplicate', [ContractController::class, 'duplicate'])->name('.duplicate');
        Route::get('/{contract}/pdf', [ContractController::class, 'pdf'])->name('.pdf');
        Route::post('/{contract}/send', [ContractController::class, 'send'])->middleware('throttle:10,1')->name('.send');
        Route::delete('/{contract}', [ContractController::class, 'destroy'])->name('.destroy');
    });
}

/* Signature électronique — côté prestataire (contrats de service uniquement) */
Route::prefix('dashboard/contracts/{contract}/signature')->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->name('contracts.signature.')->group(function () {
    Route::post('/request', [ContractSigningController::class, 'request'])->middleware('throttle:10,1')->name('request');
    Route::post('/sign', [ContractSigningController::class, 'sign'])->name('sign');
    Route::post('/{signature}/cancel', [ContractSigningController::class, 'cancel'])->name('cancel');
    Route::get('/signed-pdf', [ContractSigningController::class, 'signedPdf'])->name('signedPdf');
});

/* Signature électronique — page publique du client (lien unique reçu par courriel) */
Route::prefix('sign/{token}')->name('contract-signature.')->where(['token' => '[A-Za-z0-9]{48}'])->group(function () {
    Route::get('/', [PublicContractSignatureController::class, 'show'])->name('show');
    Route::get('/document', [PublicContractSignatureController::class, 'document'])->name('document');
    Route::post('/code', [PublicContractSignatureController::class, 'sendCode'])->middleware('throttle:5,10')->name('code');
    Route::post('/verify', [PublicContractSignatureController::class, 'verifyCode'])->middleware('throttle:10,1')->name('verify');
    Route::post('/', [PublicContractSignatureController::class, 'sign'])->middleware('throttle:10,1')->name('sign');
});
