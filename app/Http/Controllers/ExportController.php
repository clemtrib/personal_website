<?php

namespace App\Http\Controllers;

use App\Services\AccountingExports;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Exports comptables CSV (factures, paiements, taxes, clients) sur une période choisie.
 */
class ExportController extends Controller
{
    public function __construct(private AccountingExports $exports) {}

    public function index(Request $request): Response
    {
        [$from, $to] = $this->period($request, now()->startOfYear(), now());

        return Inertia::render('exports/Index', [
            'from'    => $from->toDateString(),
            'to'      => $to->toDateString(),
            'years'   => $this->exports->years($request->user()),
            'summary' => $this->exports->summary($request->user(), $from, $to),
        ]);
    }

    public function download(Request $request, string $type): HttpResponse
    {
        abort_unless(in_array($type, AccountingExports::TYPES, true), 404);
        // Les clients ne dépendent pas de la période
        [$from, $to] = $type === 'customers' ? [now(), now()] : $this->period($request);

        [$header, $rows] = $this->exports->build($type, $request->user(), $from, $to);

        return Csv::download($this->exports->fileName($type, $from, $to), $header, $rows);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request, ?Carbon $defaultFrom = null, ?Carbon $defaultTo = null): array
    {
        $data = $request->validate([
            'from' => [$defaultFrom ? 'nullable' : 'required', 'date_format:Y-m-d'],
            'to'   => [$defaultTo ? 'nullable' : 'required', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
        ]);

        return [
            isset($data['from']) ? Carbon::parse($data['from']) : $defaultFrom,
            isset($data['to']) ? Carbon::parse($data['to']) : $defaultTo,
        ];
    }
}
