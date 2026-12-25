@php($title = $note->isWriteOff() ? __('Radiation de créance :number', ['number' => $note->number]) : __('Note de crédit :number', ['number' => $note->number]))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; }
        .muted { color: #555; }
        table#products { width: 100%; border-collapse: collapse; border: 1px solid #333; margin-bottom: 20px; }
        table#products th { background-color: #cccccc; }
        table#products th, table#products td { border: 1px solid #333333; padding: 8px; text-align: left; }
        .box { border: 1px solid #ccc; padding: 10px; margin: 16px 0; }
    </style>
</head>
<body>
    <table width="100%" style="margin-bottom: 20px;">
        <tr>
            <td style="vertical-align: top;">
                <h2 style="margin: 0;">{{ $title }}</h2>
                @if($note->isWriteOff())
                <p style="margin: 4px 0; color: #b91c1c; font-weight: bold;">{{ __('Document interne — non transmis au client') }}</p>
                @endif
                <p class="muted">
                    {{ __('Date : :date', ['date' => $note->issued_at->format('d/m/Y')]) }}<br />
                    {{ __('Se rapporte à la facture #:id du :date', ['id' => $bill->displayNumber(), 'date' => $bill->created_at->format('d/m/Y')]) }}
                </p>
            </td>
            <td style="vertical-align: top; text-align: right;">
                @if($logoExists)
                <img src="{{ $logo }}" style="height: 80px; width: auto;">
                @endif
            </td>
        </tr>
    </table>

    <table width="100%" style="margin-bottom: 20px;">
        <tr>
            <td style="vertical-align: top; width: 50%;">
                <strong>{{ __('De :') }}</strong><br />
                @foreach([$bill->provider_person_name, $bill->provider_name, $bill->provider_address_line_1, $bill->provider_address_line_2, trim($bill->provider_city.' '.$bill->provider_province.' '.$bill->provider_zip_code), $bill->provider_mail, $bill->provider_phone] as $line)
                @if(!empty($line)){{ $line }}<br />@endif
                @endforeach
            </td>
            <td style="vertical-align: top; width: 50%;">
                <strong>{{ __('À :') }}</strong><br />
                @foreach([$bill->customer_name, $bill->customer_company, $bill->customer_address_line_1, $bill->customer_address_line_2, trim($bill->customer_city.' '.$bill->customer_province.' '.$bill->customer_zip_code)] as $line)
                @if(!empty($line)){{ $line }}<br />@endif
                @endforeach
            </td>
        </tr>
    </table>

    <h3>{{ __('Motif') }}</h3>
    <p>{!! nl2br(e($note->reason)) !!}</p>

    <h3>{{ $note->isWriteOff() ? __('Montant radié') : __('Détails du crédit') }}</h3>
    <table id="products">
        <tr>
            <th>{{ __('Libellé') }}</th>
            <th>{{ __('Quantité') }}</th>
            <th>{{ __('Prix unitaire') }}</th>
            <th>{{ __('Total') }}</th>
        </tr>
        @foreach($note->lines as $line)
        <tr>
            <td>{{ $line['label'] }}</td>
            <td>{{ $line['quantity'] }}</td>
            <td>{{ number_format($line['rate'], 2) }} $</td>
            <td>{{ number_format($line['quantity'] * $line['rate'], 2) }} $</td>
        </tr>
        @endforeach
    </table>

    <p>{{ __('Sous-total :') }} {{ number_format($note->subtotal, 2) }} $</p>
    @if($note->tps !== null)
    <p>{{ __('TPS (5%) :') }} {{ number_format($note->tps, 2) }} $ @if($bill->id_tps)<span class="muted">({{ $bill->id_tps }})</span>@endif</p>
    <p>{{ __('TVQ (9,975%) :') }} {{ number_format($note->tvq, 2) }} $ @if($bill->id_tvq)<span class="muted">({{ $bill->id_tvq }})</span>@endif</p>
    @endif
    <h3>{{ $note->isWriteOff() ? __('Total radié :') : __('Total crédité :') }} {{ number_format($note->total, 2) }} $</h3>

    <div class="box muted">
        @if($note->isWriteOff())
        {{ __('Écriture interne : ce montant de la facture #:id (total : :total $) est considéré comme irrécouvrable et retiré du solde à recevoir. La facture d\'origine reste inchangée. Les taxes sont réparties dans les mêmes proportions que sur la facture.', ['id' => $bill->displayNumber(), 'total' => number_format($bill->total, 2)]) }}
        @else
        {{ __('Ce montant est porté au crédit du client et vient en déduction de la facture #:id (total : :total $). La facture d\'origine reste inchangée.', ['id' => $bill->displayNumber(), 'total' => number_format($bill->total, 2)]) }}
        @endif
    </div>
</body>
</html>
