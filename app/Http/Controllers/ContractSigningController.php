<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\ContractSignature;
use App\Services\ContractSigning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Signature électronique, côté prestataire (/dashboard/contracts/{contract}/signature/…).
 * Contrats, ententes de confidentialité et avenants finalisés de l'utilisateur.
 */
class ContractSigningController extends Controller
{
    public function __construct(private ContractSigning $signing) {}

    private function authorizeContract(Contract $contract): void
    {
        abort_if($contract->user_id !== auth()->id(), 403);
        abort_unless($contract->isSignable(), 404);
    }

    private function abortUnlessSignable(Contract $contract): void
    {
        abort_unless($contract->status === Contract::STATUS_FINALIZED, 403, __('Seul un contrat finalisé et pas encore signé peut être signé.'));
    }

    public function request(Request $request, Contract $contract)
    {
        $this->authorizeContract($contract);
        $this->abortUnlessSignable($contract);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'email'   => ['required', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->signing->requestCustomerSignature($contract, $request->user(), trim($data['name']), trim($data['email']), $data['message'] ?? null);

        return back()->with('success', __('Lien de signature envoyé à :email.', ['email' => $data['email']]));
    }

    public function sign(Request $request, Contract $contract)
    {
        $this->authorizeContract($contract);
        $this->abortUnlessSignable($contract);
        abort_if($contract->signatureFor(ContractSignature::ROLE_PROVIDER)?->isSigned(), 403, __('Vous avez déjà signé ce contrat.'));

        $data = $request->validate([
            'signed_name' => ['required', 'string', 'max:255'],
            'consent'     => ['accepted'],
            'image'       => ['nullable', 'string', 'max:300000'],
        ]);

        $this->signing->signAsProvider($contract, $request->user(), $data['signed_name'], $data['image'] ?? null, $request);

        return back()->with('success', $contract->fresh()->isSigned()
            ? __('Contrat signé par les deux parties : la copie signée a été envoyée.')
            : __('Votre signature est enregistrée.'));
    }

    public function cancel(Request $request, Contract $contract, ContractSignature $signature)
    {
        $this->authorizeContract($contract);
        abort_if($signature->contract_id !== $contract->id || ! $signature->isPending() || $signature->role !== ContractSignature::ROLE_CUSTOMER, 403);

        $signature->update(['cancelled_at' => now()]);

        return back()->with('success', __('Demande de signature annulée : le lien ne fonctionne plus.'));
    }

    public function signedPdf(Contract $contract)
    {
        $this->authorizeContract($contract);
        abort_unless($contract->signed_pdf_path && Storage::disk('local')->exists($contract->signed_pdf_path), 404);

        return Storage::disk('local')->download($contract->signed_pdf_path, $contract->reference.'-signe.pdf');
    }
}
