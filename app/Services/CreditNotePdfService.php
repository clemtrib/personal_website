<?php

namespace App\Services;

use App\Models\CreditNote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Traits\Localizable;

/**
 * PDF d'une note de crédit (figée : générée une fois puis servie depuis le disque).
 * Rendue dans la langue de la facture d'origine.
 */
class CreditNotePdfService
{
    use Localizable;

    public function generate(CreditNote $note): string
    {
        $filename = sprintf('notes_credit/note_credit_%s_%s.pdf', $note->id, $note->hash);
        if (Storage::disk('local')->exists($filename)) {
            return Storage::disk('local')->path($filename);
        }

        $bill = $note->bill;
        $logoPath = $bill->provider_logo ? Storage::disk('public')->path($bill->provider_logo) : null;

        $data = [
            'note'       => $note,
            'bill'       => $bill,
            'logo'       => $logoPath,
            'logoExists' => $logoPath && file_exists($logoPath),
        ];

        $locale = $note->locale ?: app(Locales::class)->defaultCode();
        $output = $this->withLocale($locale, fn () => Pdf::loadView('pdf.credit_note', $data)->output());
        Storage::disk('local')->put($filename, $output);

        return Storage::disk('local')->path($filename);
    }

    /** Nom de fichier lisible pour le téléchargement et la pièce jointe */
    public static function downloadName(CreditNote $note): string
    {
        $str = iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(' ', '', sprintf('%s_%s_%s', $note->isWriteOff() ? 'radiation' : 'note_credit', $note->number, $note->bill->customer_name)));

        return preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $str).'.pdf';
    }
}
