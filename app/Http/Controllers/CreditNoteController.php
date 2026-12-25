<?php

namespace App\Http\Controllers;

use App\Mail\CreditNoteMailable;
use App\Models\Bill;
use App\Models\CreditNote;
use App\Services\CreditNotePdfService;
use App\Services\StripePaymentLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Notes de crédit : émission sur une facture envoyée, PDF, envoi au client.
 * Radiations de créance : écriture interne sur le reste dû (entente, jugement), PDF interne, jamais envoyée au client.
 * Une écriture émise n'est ni modifiable ni supprimable ; la facture d'origine n'est jamais modifiée.
 */
class CreditNoteController extends Controller
{
    public function store(Request $request, Bill $bill, StripePaymentLinkService $links)
    {
        abort_if($bill->user_id !== auth()->id(), 403);

        if ($bill->is_cancelled || ! $bill->is_send) {
            return back()->with('error', __('Une note de crédit ne peut être émise que sur une facture envoyée et non annulée.'));
        }

        if ($bill->creditableAmount() <= 0) {
            return back()->with('error', __('Cette facture est déjà réglée : aucune note de crédit ne peut être émise.'));
        }

        $data = $request->validate([
            'reason'           => ['required', 'string', 'max:2000'],
            'issued_at'        => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'lines'            => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.label'    => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'lines.*.rate'     => ['required', 'numeric', 'min:0.01', 'max:10000000'],
        ]);

        try {
            $note = CreditNote::issue($bill, $data['lines'], $data['reason'], $data['issued_at'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['lines' => $e->getMessage()]);
        }

        // Le lien de la facture complète est désactivé ; un lien pour le solde est créé s'il reste un montant dû
        $links->syncPaymentLinks($bill);

        return back()->with('success', __('Note de crédit :number émise', ['number' => $note->number]));
    }

    /**
     * Radiation de créance : réduit le reste dû d'un montant taxes comprises (calculé à l'écran, par exemple
     * « le client paiera 55 % »). Aucune communication au client.
     */
    public function writeOff(Request $request, Bill $bill, StripePaymentLinkService $links)
    {
        abort_if($bill->user_id !== auth()->id(), 403);

        if ($bill->is_cancelled || ! $bill->is_send) {
            return back()->with('error', __('Une radiation ne peut être enregistrée que sur une facture envoyée et non annulée.'));
        }

        if ($bill->creditableAmount() <= 0) {
            return back()->with('error', __('Cette facture est déjà réglée : il ne reste rien à radier.'));
        }

        $data = $request->validate([
            'reason'    => ['required', 'string', 'max:2000'],
            'issued_at' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount'    => ['required', 'numeric', 'min:0.01', 'max:10000000'],
        ]);

        try {
            $entry = CreditNote::writeOff($bill, (float) $data['amount'], $data['reason'], $data['issued_at'] ?? null);
        } catch (\DomainException $e) {
            return back()->withErrors(['amount' => $e->getMessage()]);
        }

        // Le lien de paiement suit le nouveau reste dû (aucun courriel envoyé)
        $links->syncPaymentLinks($bill);

        return back()->with('success', __('Radiation :number enregistrée', ['number' => $entry->number]));
    }

    public function download(CreditNote $creditNote, CreditNotePdfService $pdf)
    {
        abort_if($creditNote->user_id !== auth()->id(), 403);

        return response()->file($pdf->generate($creditNote), [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.CreditNotePdfService::downloadName($creditNote).'"',
        ]);
    }

    public function send(CreditNote $creditNote, CreditNotePdfService $pdf)
    {
        abort_if($creditNote->user_id !== auth()->id(), 403);
        // Une radiation est un document interne : elle n'est jamais transmise au client
        abort_if($creditNote->isWriteOff(), 403);
        $customer = $creditNote->bill->customer;
        if (! $customer?->email) {
            return back()->with('error', __('Le client n\'a pas d\'adresse email'));
        }

        try {
            $mail = Mail::to($customer->email);
            if ($customer->emails_cc) {
                $mail->cc(explode(';', $customer->emails_cc));
            }
            if (config('site.billing.email')) {
                $mail->bcc(config('site.billing.email'));
            }
            $mail->send(new CreditNoteMailable($creditNote, $pdf->generate($creditNote)));
            $creditNote->update(['sent_at' => now()]);

            return back()->with('success', __('Note de crédit envoyée au client'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
