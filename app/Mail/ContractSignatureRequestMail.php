<?php

namespace App\Mail;

use App\Models\Contract;
use App\Models\ContractSignature;
use Illuminate\Mail\Mailable;

/** Invitation à signer un contrat : lien unique + PDF original en pièce jointe */
class ContractSignatureRequestMail extends Mailable
{
    public function __construct(
        public Contract $contract,
        public ContractSignature $signature,
        public string $url,
        public string $pdfPath,
        public ?string $note,
        string $locale,
    ) {
        $this->locale($locale);
    }

    public function subjectLine(): string
    {
        return $this->withLocale($this->locale, fn () => __('Contrat à signer : :title (:reference)', ['title' => $this->contract->title, 'reference' => $this->contract->reference]));
    }

    public function build()
    {
        $provider = $this->contract->provider ?? [];

        return $this->subject($this->subjectLine())
            ->view('email.contract_signature_request')
            ->with([
                'providerName' => ($provider['company'] ?? null) ?: ($provider['person_name'] ?? ''),
                'expiresAt'    => $this->signature->token_expires_at,
            ])
            ->attach($this->pdfPath, ['as' => $this->contract->reference.'.pdf', 'mime' => 'application/pdf']);
    }
}
