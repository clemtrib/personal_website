<?php

namespace App\Mail;

use App\Models\ContractSignature;
use Illuminate\Mail\Mailable;

/** Code de vérification d'identité avant signature */
class ContractSignatureCodeMail extends Mailable
{
    public function __construct(public ContractSignature $signature, public string $code, string $locale)
    {
        $this->locale($locale);
    }

    public function build()
    {
        return $this->subject(__('Votre code de signature : :code', ['code' => $this->code]))
            ->view('email.contract_signature_code')
            ->with(['minutes' => ContractSignature::OTP_TTL_MINUTES, 'reference' => $this->signature->contract->reference]);
    }
}
