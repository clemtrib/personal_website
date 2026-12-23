<?php

use App\Http\Controllers\ContractController;
use Illuminate\Support\Facades\Route;

/*
 * Documents juridiques (abonnés) : même contrôleur, type déduit du nom de route.
 * - contracts.*      : contrats de service
 * - demand-letters.* : lettres de mise en demeure (factures impayées)
 */
foreach (['contracts' => 'dashboard/contracts', 'demand-letters' => 'dashboard/demand-letters'] as $name => $prefix) {
    Route::prefix($prefix)->middleware(['auth', 'verified', 'subscribed', 'onboarded'])->name($name)->group(function () {
        Route::get('/list', [ContractController::class, 'index'])->name('');
        Route::post('/create', [ContractController::class, 'store'])->name('.store');

        Route::post('/clauses', [ContractController::class, 'storeClause'])->name('.clauses.store');
        Route::put('/clauses/{clause}', [ContractController::class, 'updateClause'])->name('.clauses.update');
        Route::delete('/clauses/{clause}', [ContractController::class, 'destroyClause'])->name('.clauses.destroy');

        Route::get('/{contract}/edit', [ContractController::class, 'edit'])->name('.edit');
        Route::put('/{contract}', [ContractController::class, 'update'])->name('.update');
        Route::post('/{contract}/finalize', [ContractController::class, 'finalize'])->name('.finalize');
        Route::post('/{contract}/duplicate', [ContractController::class, 'duplicate'])->name('.duplicate');
        Route::get('/{contract}/pdf', [ContractController::class, 'pdf'])->name('.pdf');
        Route::delete('/{contract}', [ContractController::class, 'destroy'])->name('.destroy');
    });
}
