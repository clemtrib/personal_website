<?php

namespace App\Mail;

use App\Models\Bill;
use App\Services\Locales;
use Illuminate\Mail\Mailable;

/**
 * Envoie au client le lien Stripe pour régler le solde restant d'une facture
 * partiellement payée. La facture d'origine (inchangée) est jointe pour référence.
 */
class BillBalanceMailable extends Mailable
{
    public function __construct(
        public Bill $bill,
        public string $pdfPath,
        public string $language,
        public float $amountPaid,
    ) {
        // Langue de communication du client (fr_CA, en_CA…)
        $this->locale($language);
    }

    public function build()
    {
        return $this->subject(__('Solde restant — Facture #:id', ['id' => $this->bill->displayNumber()]))
            ->view('email.bill_balance')
            ->with([
                'name'         => $this->bill->customer_name,
                'billId'       => $this->bill->displayNumber(),
                'total'        => Locales::money($this->bill->total),
                'paidAmount'   => Locales::money($this->amountPaid),
                'balance'      => Locales::money($this->bill->stripe_balance_amount),
                'paymentLink'  => $this->bill->stripe_balance_payment_link,
                'providerName' => $this->bill->provider_name,
            ])
            ->attach($this->pdfPath, [
                'as'   => $this->buildFilename() . '.pdf',
                'mime' => 'application/pdf',
            ]);
    }

    private function buildFilename(): string
    {
        $str = sprintf('facture_%s_%s_%s', $this->bill->displayNumber(), $this->bill->provider_name, $this->bill->customer_name);
        $str = str_replace(' ', '', $str);
        $str = iconv('UTF-8', 'ASCII//TRANSLIT', $str);
        return preg_replace('/[^a-zA-Z0-9_]/', '', $str);
    }
}
