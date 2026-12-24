<?php

namespace App\Mail;

use App\Models\Bill;
use App\Services\Locales;
use Illuminate\Mail\Mailable;

class BillReminderMailable extends Mailable
{
    public function __construct(
        public Bill $bill,
        public string $pdfPath,
        public int $reminderNumber,
        public string $language,
        public string $reminderMessage,
    ) {
        // Langue de communication du client (fr_CA, en_CA…) : sujet et gabarit rendus dans cette langue
        $this->locale($language);
    }

    public function build()
    {
        return $this->subject(__('Rappel de paiement — Facture #:id', ['id' => $this->bill->displayNumber()]))
            ->view('email.bill_reminder')
            ->with([
                'name'            => $this->bill->customer_name,
                'billId'          => $this->bill->displayNumber(),
                'total'           => Locales::money($this->bill->total),
                'paymentLink'     => $this->bill->stripe_payment_link,
                'providerName'    => $this->bill->provider_name,
                'reminderMessage' => $this->reminderMessage,
                'reminderNumber'  => $this->reminderNumber,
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
