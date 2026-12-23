<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    use App\Services\Locales;
    $lines = function (array $p) {
        $out = [];
        if (! empty($p['company'])) $out[] = '<strong>'.e($p['company']).'</strong>';
        if (! empty($p['person_name'])) $out[] = empty($p['company']) ? '<strong>'.e($p['person_name']).'</strong>' : e($p['person_name']);
        foreach (['address_line_1', 'address_line_2'] as $f) if (! empty($p[$f])) $out[] = e($p[$f]);
        $city = trim(implode(' ', array_filter([$p['city'] ?? null, $p['province'] ?? null, $p['zip_code'] ?? null])));
        if ($city) $out[] = e($city);
        return implode('<br>', $out);
    };
    $provider = $contract->provider ?? [];
    $customer = $contract->customer ?? [];
    $date = $contract->effective_date?->translatedFormat('j F Y');
    $place = $contract->meta('place');
    $bills = $contract->bills ?? [];
@endphp
<head>
    <meta charset="UTF-8">
    <title>{{ $contract->reference }} — {{ $contract->title }}</title>
    <style>
        @page { margin: 2cm 2.2cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; line-height: 1.5; color: #1f2937; }
        .sender { font-size: 9.5pt; margin-bottom: 24px; }
        .sender .contact { color: #4b5563; }
        .date { text-align: right; margin-bottom: 18px; }
        .delivery, .reserves { font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; margin: 0 0 4px; }
        .reserves { margin-bottom: 18px; }
        .recipient { margin-bottom: 24px; }
        .subject { font-weight: bold; margin-bottom: 18px; }
        .subject span { text-decoration: underline; }
        .body p { margin: 0 0 9px; text-align: justify; }
        .body ul, .body ol { margin: 0 0 9px 18px; padding: 0; }
        table.bills { width: 100%; border-collapse: collapse; margin: 4px 0 12px; font-size: 9.5pt; }
        table.bills th { background: #f3f4f6; text-align: left; font-weight: bold; }
        table.bills th, table.bills td { border: 1px solid #d1d5db; padding: 5px 7px; }
        table.bills .num { text-align: right; white-space: nowrap; }
        table.bills tfoot td { font-weight: bold; background: #f9fafb; }
        .signature { margin-top: 30px; page-break-inside: avoid; }
        .signature .line { border-bottom: 1px solid #374151; width: 60%; height: 42px; margin-bottom: 4px; }
        .small { font-size: 8.5pt; color: #6b7280; }
        .ref { position: fixed; bottom: -1.2cm; left: 0; right: 0; text-align: center; font-size: 8pt; color: #9ca3af; }
    </style>
</head>
<body>
    <div class="ref">{{ $contract->reference }}</div>

    <div class="sender">
        {!! $lines($provider) !!}
        <div class="contact">
            @if (! empty($provider['email'])){{ $provider['email'] }}@endif
            @if (! empty($provider['phone'])) · {{ $provider['phone'] }}@endif
            @if (! empty($provider['neq']))<br>{{ __('NEQ : :neq', ['neq' => $provider['neq']]) }}@endif
        </div>
    </div>

    <div class="date">{{ $place ? $place.', ' : '' }}{{ __('le :date', ['date' => $date]) }}</div>

    @if ($contract->meta('delivery'))
        <p class="delivery">{{ $contract->meta('delivery') }}</p>
    @endif
    @if ($contract->meta('reserves'))
        <p class="reserves">{{ __('Sous toutes réserves') }}</p>
    @endif

    <div class="recipient">{!! $lines($customer) !!}</div>

    <div class="subject">{{ __('Objet :') }} <span>{{ $contract->title }}</span></div>

    @if ($contract->meta('salutation'))
        <p>{{ $contract->meta('salutation') }}</p>
    @endif

    <div class="body">
        @foreach ($contract->clauses ?? [] as $clause)
            @if (($clause['block'] ?? null) === 'bills')
                <table class="bills">
                    <thead>
                        <tr>
                            <th>{{ __('Facture') }}</th>
                            <th>{{ __('Date') }}</th>
                            <th class="num">{{ __('Montant') }}</th>
                            <th class="num">{{ __('Déjà reçu') }}</th>
                            <th class="num">{{ __('Solde dû') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bills as $bill)
                            <tr>
                                <td>{{ $bill['number'] }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($bill['date'])->translatedFormat('j F Y') }}</td>
                                <td class="num">{{ Locales::money($bill['total']) }}</td>
                                <td class="num">{{ Locales::money($bill['paid']) }}</td>
                                <td class="num">{{ Locales::money($bill['balance']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="4">{{ __('Total dû') }}</td>
                            <td class="num">{{ Locales::money($contract->amountDue()) }}</td>
                        </tr>
                    </tfoot>
                </table>
            @else
                {{-- Corps nettoyé à l'enregistrement (HtmlSanitizer) ; variables {{…}} échappées --}}
                {!! $contract->renderBody($clause['body'] ?? '') !!}
            @endif
        @endforeach
    </div>

    <div class="signature">
        <div class="line"></div>
        <strong>{{ $provider['person_name'] ?? '' }}</strong><br>
        @if (! empty($provider['company']))<span class="small">{{ $provider['company'] }}</span>@endif
    </div>
</body>
</html>
