<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\Response;

/**
 * Fichiers CSV lisibles dans Excel : UTF-8 avec BOM (sinon les accents sont mal affichés).
 */
class Csv
{
    /** @param  iterable<array<int, mixed>>  $rows */
    public static function make(array $header, iterable $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $header);
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($v) => is_bool($v) ? (int) $v : $v, $row));
        }
        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        return $content;
    }

    /** @param  iterable<array<int, mixed>>  $rows */
    public static function download(string $filename, array $header, iterable $rows): Response
    {
        return response(self::make($header, $rows), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
