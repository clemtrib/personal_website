<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Services\BillHistory;
use App\Support\Csv;
use Illuminate\Http\Request;

/**
 * Historique d'une facture (paiements, notes de crédit, radiations, relances) en PDF ou CSV.
 * Document interne, généré à la demande : jamais envoyé au client.
 */
class BillHistoryController extends Controller
{
    public function __invoke(Request $request, Bill $bill, BillHistory $history)
    {
        abort_if($bill->user_id !== auth()->id(), 403);

        if ($request->query('format') === 'csv') {
            [$header, $rows] = $history->csv($bill);

            return Csv::download($history->fileName($bill, 'csv'), $header, $rows);
        }

        return response($history->pdf($bill), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$history->fileName($bill, 'pdf').'"',
        ]);
    }
}
