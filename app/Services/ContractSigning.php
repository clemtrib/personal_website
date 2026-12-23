<?php

namespace App\Services;

use App\Mail\ContractSignatureCodeMail;
use App\Mail\ContractSignatureRequestMail;
use App\Mail\ContractSignedMail;
use App\Models\Contract;
use App\Models\ContractSignature;
use App\Models\Customer;
use App\Models\DocumentSend;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Signature électronique des contrats (LCCJTI, art. 2827 C.c.Q.).
 *
 * 1. Au premier envoi pour signature, le PDF du contrat finalisé est figé sur disque et son empreinte SHA-256 enregistrée :
 *    c'est ce document précis que les parties signent.
 * 2. Le client reçoit un lien unique (jeton haché en base, expirant), confirme son identité par un code envoyé à son courriel,
 *    saisit son nom, coche son consentement et peut tracer sa signature.
 * 3. Le prestataire signe depuis son espace (session authentifiée).
 * 4. Quand les deux parties ont signé : PDF signé avec certificat de signature (trace d'audit), envoyé aux deux parties.
 */
class ContractSigning
{
    private const DISK = 'local';

    public function __construct(private Locales $locales) {}

    /** Rendu PDF du contrat ; avec $signed, les signatures et le certificat sont ajoutés */
    public function render(Contract $contract, bool $signed = false): \Barryvdh\DomPDF\PDF
    {
        $signatures = $signed ? $contract->signatures()->whereNotNull('signed_at')->get()->keyBy('role') : collect();

        return Pdf::loadView('pdf.contract', ['contract' => $contract, 'signatures' => $signatures, 'certificate' => $signed]);
    }

    /** Fige le PDF original (une seule fois) et retourne son chemin sur le disque privé */
    public function freezeOriginal(Contract $contract): string
    {
        if ($contract->original_pdf_path && Storage::disk(self::DISK)->exists($contract->original_pdf_path)) {
            return $contract->original_pdf_path;
        }

        $content = $this->render($contract)->output();
        $path = sprintf('contracts/%d/%s-%s-original.pdf', $contract->user_id, $contract->reference, Str::random(12));
        Storage::disk(self::DISK)->put($path, $content);

        $contract->update(['original_pdf_path' => $path, 'document_sha256' => hash('sha256', $content)]);

        return $path;
    }

    public function absolutePath(string $path): string
    {
        return Storage::disk(self::DISK)->path($path);
    }

    public function customerLocale(Contract $contract): string
    {
        $language = $contract->customer_id ? Customer::whereKey($contract->customer_id)->value('communication_language') : null;

        return $this->locales->communicationCode($language);
    }

    /** Envoie (ou renvoie) le lien de signature au client ; une demande précédente encore en attente est annulée */
    public function requestCustomerSignature(Contract $contract, User $sender, string $name, string $email, ?string $message = null): ContractSignature
    {
        $path = $this->freezeOriginal($contract);
        $token = Str::random(48);

        $signature = DB::transaction(function () use ($contract, $name, $email, $token) {
            $contract->signatures()->where('role', ContractSignature::ROLE_CUSTOMER)->whereNull('signed_at')->whereNull('cancelled_at')
                ->update(['cancelled_at' => now()]);

            return $contract->signatures()->create([
                'role'             => ContractSignature::ROLE_CUSTOMER,
                'name'             => $name,
                'email'            => $email,
                'token_hash'       => ContractSignature::hashToken($token),
                'token_expires_at' => now()->addDays(ContractSignature::TOKEN_TTL_DAYS),
            ]);
        });

        $mail = new ContractSignatureRequestMail($contract, $signature, route('contract-signature.show', $token), $this->absolutePath($path), $message, $this->customerLocale($contract));
        Mail::to($email, $name)->send($mail);
        $this->logSend($contract, $sender, DocumentSend::KIND_SIGNATURE_REQUEST, $email, $mail->subjectLine());

        return $signature;
    }

    /** Envoie un code de vérification à 6 chiffres au courriel du signataire */
    public function sendCode(ContractSignature $signature): void
    {
        $code = (string) random_int(100000, 999999);
        $signature->update([
            'otp_hash'       => Hash::make($code),
            'otp_expires_at' => now()->addMinutes(ContractSignature::OTP_TTL_MINUTES),
            'otp_attempts'   => 0,
        ]);

        Mail::to($signature->email, $signature->name)->send(new ContractSignatureCodeMail($signature, $code, $this->customerLocale($signature->contract)));
    }

    /** Vérifie le code ; au-delà de OTP_MAX_ATTEMPTS essais, le code est invalidé */
    public function verifyCode(ContractSignature $signature, string $code): bool
    {
        if (! $signature->otp_hash || ! $signature->otp_expires_at || $signature->otp_expires_at->isPast()
            || $signature->otp_attempts >= ContractSignature::OTP_MAX_ATTEMPTS) {
            return false;
        }

        if (! Hash::check($code, $signature->otp_hash)) {
            $signature->increment('otp_attempts');

            return false;
        }

        $signature->update(['otp_hash' => null, 'otp_expires_at' => null, 'email_verified_at' => now()]);

        return true;
    }

    /** Enregistre la signature du client (identité vérifiée par code) */
    public function signAsCustomer(ContractSignature $signature, string $signedName, ?string $image, Request $request): void
    {
        $contract = $signature->contract;
        $this->freezeOriginal($contract);

        $signature->update($this->signatureAttributes($contract->fresh(), $signedName, $image, $request));

        $this->completeIfReady($contract->fresh());
    }

    /** Enregistre la signature du prestataire depuis son espace (session authentifiée) */
    public function signAsProvider(Contract $contract, User $user, string $signedName, ?string $image, Request $request): ContractSignature
    {
        $this->freezeOriginal($contract);
        $contract->refresh();

        $signature = $contract->signatures()->create(array_merge([
            'role'              => ContractSignature::ROLE_PROVIDER,
            'name'              => $contract->provider['person_name'] ?? $user->name,
            'email'             => $user->email,
            'email_verified_at' => now(),
        ], $this->signatureAttributes($contract, $signedName, $image, $request)));

        $this->completeIfReady($contract->fresh());

        return $signature;
    }

    /** Les deux parties ont signé : PDF signé + certificat, statut « signé », copie envoyée aux deux parties */
    public function completeIfReady(Contract $contract): bool
    {
        $provider = $contract->signatureFor(ContractSignature::ROLE_PROVIDER);
        $customer = $contract->signatureFor(ContractSignature::ROLE_CUSTOMER);
        if (! $provider?->isSigned() || ! $customer?->isSigned() || $contract->isSigned()) {
            return false;
        }

        $contract->update(['status' => Contract::STATUS_SIGNED, 'signed_at' => max($provider->signed_at, $customer->signed_at)]);

        $content = $this->render($contract->fresh(), signed: true)->output();
        $path = sprintf('contracts/%d/%s-%s-signe.pdf', $contract->user_id, $contract->reference, Str::random(12));
        Storage::disk(self::DISK)->put($path, $content);
        $contract->update(['signed_pdf_path' => $path, 'signed_pdf_sha256' => hash('sha256', $content)]);

        $owner = $contract->user;
        foreach ([[$customer, $this->customerLocale($contract)], [$provider, $owner->locale ?: $this->locales->defaultCode()]] as [$signer, $locale]) {
            $mail = new ContractSignedMail($contract, $signer->name, $this->absolutePath($path), $locale);
            Mail::to($signer->email, $signer->name)->send($mail);
            $this->logSend($contract, $owner, DocumentSend::KIND_SIGNED_COPY, $signer->email, $mail->subjectLine());
        }

        return true;
    }

    public function logSend(Contract $contract, User $user, string $kind, string $to, string $subject, ?string $cc = null): DocumentSend
    {
        return $contract->sends()->create(['user_id' => $user->id, 'kind' => $kind, 'to' => $to, 'cc' => $cc, 'subject' => Str::limit($subject, 250)]);
    }

    private function signatureAttributes(Contract $contract, string $signedName, ?string $image, Request $request): array
    {
        return [
            'signed_at'       => now(),
            'signed_name'     => trim($signedName),
            'signature_image' => $this->validImage($image),
            'ip'              => $request->ip(),
            'user_agent'      => Str::limit((string) $request->userAgent(), 490, ''),
            'document_sha256' => $contract->document_sha256,
            'otp_hash'        => null,
        ];
    }

    /** N'accepte qu'une image PNG en data URL, décodable et raisonnablement petite */
    private function validImage(?string $image): ?string
    {
        if (! $image || ! preg_match('#^data:image/png;base64,([A-Za-z0-9+/=]+)$#', $image, $m) || strlen($image) > 300_000) {
            return null;
        }
        $binary = base64_decode($m[1], true);

        return $binary !== false && str_starts_with($binary, "\x89PNG") ? $image : null;
    }
}
