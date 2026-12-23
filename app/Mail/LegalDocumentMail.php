<?php

namespace App\Mail;

use App\Models\Contract;
use Illuminate\Mail\Mailable;

/** Envoi d'un document juridique finalisé (contrat, mise en demeure) avec son PDF en pièce jointe */
class LegalDocumentMail extends Mailable
{
    public function __construct(
        public Contract $contract,
        public string $pdfContent,
        public string $pdfName,
        public ?string $note,
        string $locale,
    ) {
        $this->locale($locale);
    }

    public function subjectLine(): string
    {
        return $this->withLocale($this->locale, fn () => $this->contract->isDemandLetter()
            ? __('Mise en demeure — :reference', ['reference' => $this->contract->reference])
            : __(':title (:reference)', ['title' => $this->contract->title, 'reference' => $this->contract->reference]));
    }

    public function build()
    {
        $provider = $this->contract->provider ?? [];
        $customer = $this->contract->customer ?? [];

        return $this->subject($this->subjectLine())
            ->view('email.legal_document')
            ->with([
                'providerName' => ($provider['company'] ?? null) ?: ($provider['person_name'] ?? ''),
                'customerName' => ($customer['person_name'] ?? null) ?: ($customer['company'] ?? ''),
            ])
            ->attachData($this->pdfContent, $this->pdfName, ['mime' => 'application/pdf']);
    }
}
