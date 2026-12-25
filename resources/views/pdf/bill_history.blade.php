<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('Historique de la facture #:id', ['id' => $bill->displayNumber()]) }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .muted { color: #555; }
        table.entries { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table.entries th { background-color: #e5e5e5; text-align: left; }
        table.entries th, table.entries td { border: 1px solid #999; padding: 5px 6px; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        table.summary td { padding: 2px 12px 2px 0; }
        .internal { color: #b91c1c; font-weight: bold; }
    </style>
</head>
<body>
    <table width="100%">
        <tr>
            <td style="vertical-align: top;">
                <h2 style="margin: 0;">{{ __('Historique de la facture #:id', ['id' => $bill->displayNumber()]) }}</h2>
                <p class="muted" style="margin: 4px 0;">
                    {{ __('Facture du :date', ['date' => $bill->created_at->format('d/m/Y')]) }}
                    @if($bill->start_date && $bill->end_date)
                    · {{ __('Période du :start au :end', ['start' => \Illuminate\Support\Carbon::parse($bill->start_date)->format('d/m/Y'), 'end' => \Illuminate\Support\Carbon::parse($bill->end_date)->format('d/m/Y')]) }}
                    @endif
                    <br />{{ __('Édité le :date', ['date' => now()->format('d/m/Y H:i')]) }}
                </p>
                <p class="internal" style="margin: 4px 0;">{{ __('Document interne — inclut les radiations, non destiné au client') }}</p>
            </td>
            <td style="vertical-align: top; text-align: right; width: 40%;">
                <strong>{{ __('Client :') }}</strong><br />
                @foreach([$bill->customer_name, $bill->customer_company, $bill->customer_address_line_1, trim($bill->customer_city.' '.$bill->customer_province.' '.$bill->customer_zip_code)] as $line)
                @if(!empty($line)){{ $line }}<br />@endif
                @endforeach
            </td>
        </tr>
    </table>

    <table class="summary" style="margin-top: 12px;">
        <tr><td>{{ __('Total de la facture') }}</td><td class="num">{{ number_format($summary['total'], 2, ',', ' ') }} $</td></tr>
        <tr><td>{{ __('Paiements reçus') }}</td><td class="num">{{ number_format($summary['paid'], 2, ',', ' ') }} $</td></tr>
        <tr><td>{{ __('Notes de crédit') }}</td><td class="num">{{ number_format($summary['credited'], 2, ',', ' ') }} $</td></tr>
        <tr><td>{{ __('Radiations') }}</td><td class="num">{{ number_format($summary['written_off'], 2, ',', ' ') }} $</td></tr>
        <tr><td><strong>{{ __('Reste à payer') }}</strong></td><td class="num"><strong>{{ number_format($summary['due'], 2, ',', ' ') }} $</strong></td></tr>
        <tr><td>{{ __('Statut') }}</td><td class="num">{{ $status }}</td></tr>
    </table>

    <table class="entries">
        <tr>
            <th>{{ __('Date') }}</th>
            <th>{{ __('Opération') }}</th>
            <th>{{ __('Référence') }}</th>
            <th>{{ __('Détail') }}</th>
            <th class="num">{{ __('Débit') }}</th>
            <th class="num">{{ __('Crédit') }}</th>
            <th class="num">{{ __('Solde') }}</th>
        </tr>
        @foreach($entries as $entry)
        <tr>
            <td style="white-space: nowrap;">{{ \Illuminate\Support\Carbon::parse($entry['date'])->format('d/m/Y') }}</td>
            <td>{{ $entry['type'] }}</td>
            <td>{{ $entry['reference'] }}</td>
            <td>{{ $entry['detail'] }}</td>
            <td class="num">{{ $entry['debit'] ? number_format($entry['debit'], 2, ',', ' ').' $' : '' }}</td>
            <td class="num">{{ $entry['credit'] ? number_format($entry['credit'], 2, ',', ' ').' $' : '' }}</td>
            <td class="num">{{ number_format($entry['balance'], 2, ',', ' ') }} $</td>
        </tr>
        @endforeach
    </table>

    <p class="muted" style="margin-top: 16px;">
        {{ __('Les factures, notes de crédit et radiations émises ne sont jamais modifiées : chaque correction apparaît comme une opération distincte.') }}
    </p>
</body>
</html>
