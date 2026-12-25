<?php

namespace App\Mail;

use App\Models\CreditNote;
use App\Services\CreditNotePdfService;
use App\Services\Locales;
use Illuminate\Mail\Mailable;

/** Envoie au client la note de crédit (PDF joint), dans la langue de la facture d'origine */
class CreditNoteMailable extends Mailable
{
    public function __construct(public CreditNote $note, public string $pdfPath)
    {
        $this->locale($note->locale ?: app(Locales::class)->defaultCode());
    }

    public function build()
    {
        $bill = $this->note->bill;

        return $this->subject(__('Note de crédit :number — Facture #:id', ['number' => $this->note->number, 'id' => $bill->displayNumber()]))
            ->view('email.credit_note')
            ->with([
                'name'         => $bill->customer_name,
                'number'       => $this->note->number,
                'billId'       => $bill->displayNumber(),
                'total'        => Locales::money($this->note->total),
                'balance'      => Locales::money($bill->balanceDue()),
                'settled'      => $bill->balanceDue() <= 0,
                'providerName' => $bill->provider_name,
            ])
            ->attach($this->pdfPath, ['as' => CreditNotePdfService::downloadName($this->note), 'mime' => 'application/pdf']);
    }
}
