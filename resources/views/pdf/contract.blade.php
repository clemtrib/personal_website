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
    $signatures = $signatures ?? collect();
    $certificate = $certificate ?? false;
    $tz = 'America/Toronto'; // heure du Québec (heure de l'Est)
    $stamp = fn ($d) => $d?->copy()->timezone($tz)->translatedFormat('j F Y, H:i:s T');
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
        .lines { width: 100%; border-collapse: collapse; margin-top: 22px; }
        .lines th { background: #f3f4f6; font-size: 8.5pt; text-transform: uppercase; color: #4b5563; text-align: left; padding: 6px 8px; }
        .lines td { border-bottom: 1px solid #e5e7eb; padding: 6px 8px; }
        .lines .num { text-align: right; white-space: nowrap; }
        .lines tfoot td { border: none; padding: 3px 8px; }
        .lines tfoot tr.total td { font-weight: bold; font-size: 11.5pt; border-top: 2px solid #374151; padding-top: 6px; }
        .signed-box { height: 46px; margin-bottom: 4px; border-bottom: 1px solid #374151; }
        .signed-box img { max-height: 44px; max-width: 220px; }
        .signed-name { font-family: DejaVu Serif, serif; font-style: italic; font-size: 14pt; line-height: 44px; }
        .certificate { page-break-before: always; }
        .certificate h1 { font-size: 14pt; }
        .certificate table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .certificate td { border: 1px solid #e5e7eb; padding: 3px 7px; font-size: 8pt; line-height: 1.3; vertical-align: top; }
        .certificate td.k { width: 32%; color: #6b7280; }
        .mono { font-family: DejaVu Sans Mono, monospace; font-size: 7pt; word-break: break-all; }
    </style>
</head>
<body>
    <h1>{{ mb_strtoupper($contract->title) }}</h1>
    <div class="meta">{{ $contract->reference }}@if($date) · {{ $contract->isQuote() ? $date : __('En vigueur le :date', ['date' => $date]) }}@endif</div>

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

    @if ($contract->isQuote())
        @php $totals = $contract->quoteTotals(); $money = fn ($v) => \App\Services\Locales::money($v); @endphp
        <table class="lines">
            <thead><tr><th>{{ __('Description') }}</th><th class="num">{{ __('Quantité') }}</th><th class="num">{{ __('Prix unitaire') }}</th><th class="num">{{ __('Montant') }}</th></tr></thead>
            <tbody>
                @foreach (($contract->meta ?? [])['lines'] ?? [] as $line)
                    <tr>
                        <td>{{ $line['label'] }}</td>
                        <td class="num">{{ rtrim(rtrim(number_format((float) $line['quantity'], 2, ',', ' '), '0'), ',') }}</td>
                        <td class="num">{{ $money($line['rate']) }}</td>
                        <td class="num">{{ $money((float) $line['quantity'] * (float) $line['rate']) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr><td colspan="3" class="num">{{ __('Sous-total') }}</td><td class="num">{{ $money($totals['subtotal']) }}</td></tr>
                @if ($totals['tps'] !== null)
                    <tr><td colspan="3" class="num">{{ __('TPS (5 %)') }}</td><td class="num">{{ $money($totals['tps']) }}</td></tr>
                    <tr><td colspan="3" class="num">{{ __('TVQ (9,975 %)') }}</td><td class="num">{{ $money($totals['tvq']) }}</td></tr>
                @endif
                <tr class="total"><td colspan="3" class="num">{{ __('Total') }}</td><td class="num">{{ $money($totals['total']) }}</td></tr>
            </tfoot>
        </table>
        <p class="small">{{ __('Soumission valable jusqu\'au :date.', ['date' => $contract->quoteValidUntil()?->translatedFormat('j F Y')]) }}</p>
    @endif

    @foreach ($contract->clauses ?? [] as $i => $clause)
        <div class="clause">
            <h2>{{ $i + 1 }}. {{ $clause['title'] }}</h2>
            {{-- Corps nettoyé à l'enregistrement (App\Support\HtmlSanitizer) ou issu des clauses génériques ; variables {{…}} remplacées --}}
            {!! $contract->renderBody($clause['body'] ?? '') !!}
        </div>
    @endforeach

    <div class="signatures">
    <table width="100%">
        <tr>
            @foreach (['provider' => __('Le Prestataire'), 'customer' => __('Le Client')] as $key => $label)
                @php $sig = $signatures->get($key); @endphp
                <td>
                    <strong>{{ $label }}</strong><br>
                    <span class="small">{{ $contract->{$key}['company'] ?? null ?: ($contract->{$key}['person_name'] ?? '') }}</span>
                    @if ($sig)
                        <div class="signed-box">
                            @if ($sig->signature_image)
                                <img src="{{ $sig->signature_image }}" alt="">
                            @else
                                <span class="signed-name">{{ $sig->signed_name }}</span>
                            @endif
                        </div>
                        <span class="small">{{ __('Signé électroniquement par :name', ['name' => $sig->signed_name]) }}</span><br>
                        <span class="small">{{ __('le :date', ['date' => $stamp($sig->signed_at)]) }}</span>
                    @else
                        <div class="line"></div>
                        <span class="small">{{ __('Signature') }}</span><br><br>
                        <span class="small">{{ __('Nom :') }} ______________________ &nbsp; {{ __('Date :') }} ____________</span>
                    @endif
                </td>
            @endforeach
        </tr>
    </table>
    </div>

    @if ($certificate)
        <div class="certificate">
            <h1>{{ __('Certificat de signature électronique') }}</h1>
            <div class="meta">{{ $contract->reference }} — {{ $contract->title }}</div>

            <table>
                <tr><td class="k">{{ __('Document signé') }}</td><td>{{ __('PDF original généré le :date', ['date' => $stamp($contract->signatures->min('created_at'))]) }}</td></tr>
                <tr><td class="k">{{ __('Empreinte SHA-256 du document signé') }}</td><td class="mono">{{ $contract->document_sha256 }}</td></tr>
                <tr><td class="k">{{ __('Contrat signé le') }}</td><td>{{ $stamp($contract->signed_at) }}</td></tr>
            </table>

            @foreach (['provider' => __('Le Prestataire'), 'customer' => __('Le Client')] as $key => $label)
                @php $sig = $signatures->get($key); @endphp
                @if ($sig)
                    <table>
                        <tr><td class="k"><strong>{{ $label }}</strong></td><td><strong>{{ $sig->signed_name }}</strong></td></tr>
                        <tr><td class="k">{{ __('Courriel') }}</td><td>{{ $sig->email }}</td></tr>
                        <tr><td class="k">{{ __('Vérification de l\'identité') }}</td><td>
                            {{ $key === 'provider' ? __('Session authentifiée du compte du prestataire') : __('Code à usage unique envoyé à l\'adresse courriel, validé le :date', ['date' => $stamp($sig->email_verified_at)]) }}
                        </td></tr>
                        <tr><td class="k">{{ __('Consentement') }}</td><td>{{ __('A coché « J\'ai lu le contrat et j\'accepte de le signer électroniquement » et saisi son nom') }}{{ $sig->signature_image ? ' '.__('et tracé sa signature') : '' }}</td></tr>
                        <tr><td class="k">{{ __('Date et heure') }}</td><td>{{ $stamp($sig->signed_at) }}</td></tr>
                        <tr><td class="k">{{ __('Adresse IP') }}</td><td>{{ $sig->ip }}</td></tr>
                        <tr><td class="k">{{ __('Navigateur') }}</td><td class="mono">{{ $sig->user_agent }}</td></tr>
                        <tr><td class="k">{{ __('Empreinte du document au moment de la signature') }}</td><td class="mono">{{ $sig->document_sha256 }}</td></tr>
                    </table>
                @endif
            @endforeach

            <p class="small">{{ __('Signature électronique réalisée conformément à la Loi concernant le cadre juridique des technologies de l\'information (RLRQ, c. C-1.1) et à l\'article 2827 du Code civil du Québec. L\'empreinte SHA-256 permet de vérifier que le document n\'a pas été modifié depuis sa signature.') }}</p>
        </div>
    @endif
</body>
</html>
