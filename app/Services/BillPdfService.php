<?php

namespace App\Services;

use App\Models\Bill;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Localizable;

class BillPdfService
{
    use Localizable;

    public function invalidate(Bill $bill): void
    {
        $filename = sprintf('factures/facture_%s_%s.pdf', $bill->id, $bill->hash);
        Storage::disk('local')->delete($filename);
    }

    public function generate(Bill $bill): string
    {
        $filename = sprintf('factures/facture_%s_%s.pdf', $bill->id, $bill->hash);

        // Vérifier si le fichier existe déjà
        if (Storage::disk('local')->exists($filename)) {
            return Storage::disk('local')->path($filename);
        }

        // Vérifier la présence de provider_logo et préparer les chemins
        $providerLogo = $bill->provider_logo ?? null;
        $logoPath = $providerLogo ? Storage::disk('public')->path($providerLogo) : null;
        $logoExists = $logoPath && file_exists($logoPath);

        // Préparer les données pour la vue
        $data = [
            'bill' => $bill,
            'no_taxes' => is_null($bill->tps) && is_null($bill->tvq),
            'logo' => $logoPath,
            'logoExists' => $logoExists,
        ];

        // Rendu dans la langue figée de la facture (bills.locale) : une facture émise ne change jamais
        $locale = $bill->locale ?: app(Locales::class)->defaultCode();
        $output = $this->withLocale($locale, fn () => Pdf::loadView('pdf.bill', $data)->output());

        // Sauvegarder le PDF dans le dossier storage/app/factures
        Storage::disk('local')->put($filename, $output);

        return Storage::disk('local')->path($filename);
    }
}
