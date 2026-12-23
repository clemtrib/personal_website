<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $party = function (array $p, string $role) {
        $lines = [];
        $name = $p['company'] ?? null;
        $person = $p['person_name'] ?? null;
        $lines[] = '<strong>'.e($name ?: $person ?: '—').'</strong>';
        if ($name && $person) $lines[] = e(__('représentée par :name', ['name' => $person]));
        if (! empty($p['neq'])) $lines[] = e(__('NEQ : :neq', ['neq' => $p['neq']]));
        foreach (['address_line_1', 'address_line_2'] as $f) if (! empty($p[$f])) $lines[] = e($p[$f]);
        $city = trim(implode(' ', array_filter([$p['city'] ?? null, $p['province'] ?? null, $p['zip_code'] ?? null])));
        if ($city) $lines[] = e($city);
        if (! empty($p['email'])) $lines[] = e($p['email']);
        if (! empty($p['phone'])) $lines[] = e($p['phone']);
        return implode('<br>', $lines);
    };
    $date = $contract->effective_date?->translatedFormat('j F Y');
@endphp
<head>
    <meta charset="UTF-8">
    <title>{{ $contract->reference }} — {{ $contract->title }}</title>
    <style>
        @page { margin: 2.2cm 2cm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5pt; line-height: 1.5; color: #1f2937; }
        h1 { font-size: 17pt; text-align: center; margin: 0 0 4px; letter-spacing: 0.5px; }
        .meta { text-align: center; color: #6b7280; font-size: 9pt; margin-bottom: 26px; }
        .parties td { vertical-align: top; width: 50%; padding: 10px 12px; border: 1px solid #e5e7eb; }
        .role { font-size: 8.5pt; text-transform: uppercase; color: #6b7280; letter-spacing: 0.6px; margin-bottom: 4px; }
        .defined { font-size: 9pt; color: #6b7280; margin-top: 6px; }
        h2 { font-size: 11pt; margin: 18px 0 4px; page-break-after: avoid; }
        .clause p { margin: 0 0 6px; text-align: justify; }
        .clause ul, .clause ol { margin: 0 0 6px 18px; padding: 0; }
        .signatures { margin-top: 36px; page-break-inside: avoid; }
        .signatures table { width: 100%; }
        .signatures td { width: 50%; vertical-align: top; padding-right: 24px; }
        .line { border-bottom: 1px solid #374151; height: 46px; margin-bottom: 4px; }
        .small { font-size: 8.5pt; color: #6b7280; }
    </style>
</head>
<body>
    <h1>{{ mb_strtoupper($contract->title) }}</h1>
    <div class="meta">{{ $contract->reference }}@if($date) · {{ __('En vigueur le :date', ['date' => $date]) }}@endif</div>

    <table class="parties" width="100%" cellspacing="0">
        <tr>
            <td>
                <div class="role">{{ __('Entre') }}</div>
                {!! $party($contract->provider ?? [], 'provider') !!}
                <div class="defined">{{ __('ci-après « le Prestataire »') }}</div>
            </td>
            <td>
                <div class="role">{{ __('Et') }}</div>
                {!! $party($contract->customer ?? [], 'customer') !!}
                <div class="defined">{{ __('ci-après « le Client »') }}</div>
            </td>
        </tr>
    </table>

    @foreach ($contract->clauses ?? [] as $i => $clause)
        <div class="clause">
            <h2>{{ $i + 1 }}. {{ $clause['title'] }}</h2>
            {{-- Corps nettoyé à l'enregistrement (App\Support\HtmlSanitizer) ou issu des clauses génériques --}}
            {!! $clause['body'] !!}
        </div>
    @endforeach

    <div class="signatures">
    <table width="100%">
        <tr>
            @foreach (['provider' => __('Le Prestataire'), 'customer' => __('Le Client')] as $key => $label)
                <td>
                    <strong>{{ $label }}</strong><br>
                    <span class="small">{{ $contract->{$key}['company'] ?? null ?: ($contract->{$key}['person_name'] ?? '') }}</span>
                    <div class="line"></div>
                    <span class="small">{{ __('Signature') }}</span><br><br>
                    <span class="small">{{ __('Nom :') }} ______________________ &nbsp; {{ __('Date :') }} ____________</span>
                </td>
            @endforeach
        </tr>
    </table>
    </div>
</body>
</html>
