<?php

namespace App\Mail;

use App\Models\Bill;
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
    ) {}

    public function build()
    {
        $subject = $this->language === 'en'
            ? sprintf('Remaining balance — Invoice #%d', $this->bill->id)
            : sprintf('Solde restant — Facture #%d', $this->bill->id);

        return $this->subject($subject)
            ->view("email.bill_balance_{$this->language}")
            ->with([
                'name'         => $this->bill->customer_name,
                'billId'       => $this->bill->id,
                'total'        => number_format((float) $this->bill->total, 2),
                'paidAmount'   => number_format($this->amountPaid, 2),
                'balance'      => number_format((float) $this->bill->stripe_balance_amount, 2),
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
        $str = sprintf('facture_%d_%s_%s', $this->bill->id, $this->bill->provider_name, $this->bill->customer_name);
        $str = str_replace(' ', '', $str);
        $str = iconv('UTF-8', 'ASCII//TRANSLIT', $str);
        return preg_replace('/[^a-zA-Z0-9_]/', '', $str);
    }
}
