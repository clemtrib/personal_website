<?php

namespace App\Mail;

use App\Models\Contract;
use Illuminate\Mail\Mailable;

/** Copie du contrat signé par les deux parties, avec certificat de signature */
class ContractSignedMail extends Mailable
{
    public function __construct(public Contract $contract, public string $recipientName, public string $pdfPath, string $locale)
    {
        $this->locale($locale);
    }

    public function subjectLine(): string
    {
        return $this->withLocale($this->locale, fn () => __('Contrat signé : :title (:reference)', ['title' => $this->contract->title, 'reference' => $this->contract->reference]));
    }

    public function build()
    {
        return $this->subject($this->subjectLine())
            ->view('email.contract_signed')
            ->attach($this->pdfPath, ['as' => $this->contract->reference.'-signe.pdf', 'mime' => 'application/pdf']);
    }
}
