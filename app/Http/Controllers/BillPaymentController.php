<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use Inertia\Inertia;

class BillPaymentController extends Controller
{
    /**
     * Page de confirmation après paiement Stripe (redirect after_completion)
     */
    public function confirm(string $hash)
    {
        $bill = Bill::where('hash', $hash)->firstOrFail();

        return Inertia::render('Bills/PaymentConfirm', [
            'bill' => [
                'id' => $bill->id,
                'customer_name' => $bill->customer_name,
                'total' => $bill->total,
                'is_paid' => $bill->is_paid,
            ],
        ]);
    }
}
