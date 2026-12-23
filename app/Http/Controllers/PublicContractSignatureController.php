<?php

namespace App\Http\Controllers;

use App\Models\ContractSignature;
use App\Services\ContractSigning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

/**
 * Page publique de signature d'un contrat par le client (/sign/{token}).
 * Le jeton identifie la demande ; l'identité est confirmée par un code envoyé au courriel du signataire,
 * mémorisé dans la session du navigateur qui a saisi le code.
 */
class PublicContractSignatureController extends Controller
{
    public function __construct(private ContractSigning $signing) {}

    private function resolve(string $token): ContractSignature
    {
        $signature = ContractSignature::findByToken($token);
        abort_if(! $signature || $signature->role !== ContractSignature::ROLE_CUSTOMER, 404);
        abort_if($signature->isCancelled(), 410, __('Ce lien de signature a été annulé par l\'expéditeur.'));
        abort_if($signature->isExpired(), 410, __('Ce lien de signature a expiré. Demandez un nouveau lien à l\'expéditeur.'));

        return $signature;
    }

    private function sessionKey(ContractSignature $signature): string
    {
        return 'contract_signature_verified.'.$signature->id;
    }

    private function isVerified(Request $request, ContractSignature $signature): bool
    {
        return $request->session()->get($this->sessionKey($signature)) === true;
    }

    public function show(Request $request, string $token)
    {
        $signature = $this->resolve($token);
        $contract = $signature->contract;
        app()->setLocale($this->signing->customerLocale($contract));

        return Inertia::render('Contracts/Sign', [
            'token'     => $token,
            'contract'  => [
                'reference'      => $contract->reference,
                'title'          => $contract->title,
                'effective_date' => $contract->effective_date?->toDateString(),
                'provider'       => $contract->provider,
                'customer'       => $contract->customer,
                'clauses'        => array_map(fn ($c) => array_merge($c, ['body' => $contract->renderBody($c['body'] ?? '')]), $contract->clauses ?? []),
                'signed'         => $contract->isSigned(),
                'document_sha256' => $contract->document_sha256,
            ],
            'signer'    => [
                'name'         => $signature->name,
                'email_masked' => $this->mask($signature->email),
                'verified'     => $this->isVerified($request, $signature),
                'signed_at'    => $signature->signed_at,
                'code_sent'    => $signature->otp_expires_at?->isFuture() ?? false,
            ],
        ]);
    }

    public function document(string $token)
    {
        $signature = $this->resolve($token);
        $contract = $signature->contract;
        $path = $contract->isSigned() && $contract->signed_pdf_path ? $contract->signed_pdf_path : $this->signing->freezeOriginal($contract);
        $name = $contract->reference.($contract->isSigned() ? '-signe' : '').'.pdf';

        return Storage::disk('local')->download($path, $name);
    }

    public function sendCode(Request $request, string $token)
    {
        $signature = $this->resolve($token);
        abort_if($signature->isSigned(), 403);

        $this->signing->sendCode($signature);

        return back()->with('success', __('Code envoyé à :email.', ['email' => $this->mask($signature->email)]));
    }

    public function verifyCode(Request $request, string $token)
    {
        $signature = $this->resolve($token);
        abort_if($signature->isSigned(), 403);
        $data = $request->validate(['code' => ['required', 'digits:6']]);

        if (! $this->signing->verifyCode($signature, $data['code'])) {
            return back()->withErrors(['code' => $signature->fresh()->otp_attempts >= ContractSignature::OTP_MAX_ATTEMPTS
                ? __('Trop d\'essais : demandez un nouveau code.')
                : __('Code invalide ou expiré.')]);
        }

        $request->session()->put($this->sessionKey($signature), true);

        return back();
    }

    public function sign(Request $request, string $token)
    {
        $signature = $this->resolve($token);
        abort_if($signature->isSigned(), 403, __('Ce contrat est déjà signé.'));
        abort_unless($this->isVerified($request, $signature), 403, __('Confirmez d\'abord votre identité avec le code reçu par courriel.'));

        $data = $request->validate([
            'signed_name' => ['required', 'string', 'max:255'],
            'consent'     => ['accepted'],
            'image'       => ['nullable', 'string', 'max:300000'],
        ]);

        $this->signing->signAsCustomer($signature, $data['signed_name'], $data['image'] ?? null, $request);
        $request->session()->forget($this->sessionKey($signature));

        return back()->with('success', __('Merci, votre signature est enregistrée.'));
    }

    /** j***@exemple.com */
    private function mask(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).str_repeat('•', max(2, min(6, mb_strlen($local) - 1))).'@'.$domain;
    }
}
