<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Export complet d'un compte (portabilité, Loi 25 ; conservation des pièces avant suppression).
 * Archive ZIP : factures PDF, documents juridiques PDF, CSV (factures, paiements, clients) et profil JSON.
 */
class AccountExporter
{
    public function __construct(
        private BillPdfService $billPdf,
        private ContractSigning $signing,
    ) {}

    /** Construit l'archive et retourne son chemin absolu (fichier temporaire, à supprimer après envoi). */
    public function build(User $user): string
    {
        $path = storage_path('app/private/exports/'.$user->id.'-'.Str::random(16).'.zip');
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Création de l\'archive impossible.');
        }

        $bills = Bill::where('user_id', $user->id)->with('details')->withSum('payments', 'amount')->orderBy('id')->get();
        $payments = BillPayment::where('user_id', $user->id)->orderBy('paid_at')->get();
        $customers = Customer::where('user_id', $user->id)->orderBy('id')->get();
        $contracts = Contract::where('user_id', $user->id)->orderBy('id')->get();

        $zip->addFromString('profil.json', json_encode($this->profile($user), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $zip->addFromString('clients.csv', $this->csv(
            ['id', 'nom', 'entreprise', 'courriel', 'courriels_cc', 'adresse_1', 'adresse_2', 'code_postal', 'ville', 'province', 'pays', 'neq', 'langue', 'cree_le'],
            $customers->map(fn (Customer $c) => [
                $c->id, $c->name, $c->company, $c->email, $c->emails_cc, $c->address_line_1, $c->address_line_2,
                $c->zip_code, $c->city, $c->province, $c->country, $c->neq, $c->communication_language, $c->created_at?->toDateString(),
            ])->all(),
        ));
        $zip->addFromString('factures.csv', $this->csv(
            ['numero', 'date', 'periode_debut', 'periode_fin', 'client', 'entreprise', 'sous_total', 'tps', 'tvq', 'total', 'montant_recu', 'statut', 'envoyee', 'annulee', 'langue'],
            $bills->map(fn (Bill $b) => [
                $b->displayNumber(), $b->created_at?->toDateString(), $this->date($b->start_date), $this->date($b->end_date),
                $b->customer_name, $b->customer_company, $b->subtotal, $b->tps, $b->tvq, $b->total,
                number_format((float) ($b->payments_sum_amount ?? 0), 2, '.', ''), $b->payment_status,
                $b->is_send ? 'oui' : 'non', $b->is_cancelled ? 'oui' : 'non', $b->locale,
            ])->all(),
        ));
        $numbers = $bills->mapWithKeys(fn (Bill $b) => [$b->id => $b->displayNumber()]);
        $zip->addFromString('paiements.csv', $this->csv(
            ['facture', 'date', 'montant', 'mode', 'type', 'stripe_payment_intent', 'note'],
            $payments->map(fn (BillPayment $p) => [
                $numbers[$p->bill_id] ?? $p->bill_id, $this->date($p->paid_at), $p->amount, $p->method, $p->type, $p->stripe_payment_intent_id, $p->note,
            ])->all(),
        ));
        $zip->addFromString('documents.csv', $this->csv(
            ['numero', 'type', 'titre', 'client', 'statut', 'finalise_le', 'signe_le', 'empreinte_sha256'],
            $contracts->map(fn (Contract $c) => [
                $c->reference, $c->type, $c->title, (string) data_get($c->customer, 'name', ''), $c->status, $this->date($c->finalized_at), $this->date($c->signed_at), $c->signed_pdf_sha256 ?? $c->document_sha256,
            ])->all(),
        ));

        foreach ($bills as $bill) {
            $zip->addFile($this->billPdf->generate($bill), 'factures/'.$this->fileName('facture-'.$bill->displayNumber()).'.pdf');
        }

        foreach ($contracts as $contract) {
            if ($file = $this->contractPdf($contract)) {
                $zip->addFromString('documents/'.$this->fileName($contract->reference.'-'.$contract->title).'.pdf', $file);
            }
        }

        $zip->close();

        return $path;
    }

    private function profile(User $user): array
    {
        return collect($user->toArray())
            ->except(['id', 'stripe_id', 'pm_type', 'pm_last_four', 'google_id', 'invoice_next_number'])
            ->all();
    }

    /** PDF figé (signé ou original) s'il existe ; sinon rendu du document finalisé. Brouillons ignorés. */
    private function contractPdf(Contract $contract): ?string
    {
        foreach ([$contract->signed_pdf_path, $contract->original_pdf_path] as $stored) {
            if ($stored && Storage::disk(ContractSigning::DISK)->exists($stored)) {
                return Storage::disk(ContractSigning::DISK)->get($stored);
            }
        }

        return $contract->isFinalized() ? $this->signing->render($contract)->output() : null;
    }

    private function csv(array $header, array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // BOM : accents lisibles dans Excel
        fputcsv($handle, $header);
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $row));
        }
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    private function date(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        return $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : substr((string) $value, 0, 10);
    }

    private function fileName(string $value): string
    {
        return Str::limit(Str::slug(Str::ascii($value)), 80, '') ?: 'document';
    }
}
