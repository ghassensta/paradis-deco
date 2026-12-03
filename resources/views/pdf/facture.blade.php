@php
    /** @var array $doc  type, number, date, order_number, customer, lines, subtotal, shipping, total, company */
    $dt = fn ($v) => number_format((float) $v, 3, ',', ' ') . ' DT';
    $company = $doc['company'];
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $doc['type'] }} {{ $doc['number'] }}</title>
    <style>
        @page { margin: 28px 34px; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; color: #1c1b19; font-size: 11px; line-height: 1.5; margin: 0; }
        .muted { color: #6b7280; }
        .gold { color: #a8842f; }

        .head { width: 100%; border-bottom: 2px solid #dfb54e; padding-bottom: 14px; }
        .head td { vertical-align: top; }
        .logo { height: 46px; margin-bottom: 6px; }
        .shop-name { font-size: 15px; font-weight: bold; }
        .doc-title { font-size: 22px; font-weight: bold; text-align: right; }
        .doc-meta { text-align: right; margin-top: 4px; }

        .parties { width: 100%; margin: 20px 0 8px; }
        .parties td { vertical-align: top; width: 50%; }
        .box { background: #faf8f4; border-radius: 6px; padding: 10px 12px; }
        .label { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #a8842f; margin-bottom: 4px; }

        table.lines { width: 100%; border-collapse: collapse; margin-top: 16px; }
        table.lines th { background: #1c1b19; color: #fff; font-size: 10px; text-align: left; padding: 7px 8px; }
        table.lines td { padding: 8px; border-bottom: 1px solid #ece7dc; }
        .num { text-align: right; white-space: nowrap; }
        .center { text-align: center; }

        table.totals { width: 46%; margin-left: 54%; border-collapse: collapse; margin-top: 12px; }
        table.totals td { padding: 5px 8px; }
        table.totals .grand td { border-top: 2px solid #dfb54e; font-size: 14px; font-weight: bold; padding-top: 8px; }

        .note { margin-top: 26px; font-size: 10px; }
        .footer { position: fixed; bottom: -8px; left: 0; right: 0; text-align: center; font-size: 9px; color: #6b7280; border-top: 1px solid #ece7dc; padding-top: 6px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                @if (! empty($company['logo']))
                    <img src="{{ $company['logo'] }}" class="logo" alt="{{ $company['name'] }}">
                @endif
                <div class="shop-name">{{ $company['name'] }}</div>
                @if ($company['address'])<div class="muted">{{ $company['address'] }}</div>@endif
                @if ($company['phone'])<div class="muted">Tél. : {{ $company['phone'] }}</div>@endif
                @if ($company['email'])<div class="muted">{{ $company['email'] }}</div>@endif
            </td>
            <td>
                <div class="doc-title">{{ $doc['type'] }}</div>
                <div class="doc-meta">
                    <div><strong>N° {{ $doc['number'] }}</strong></div>
                    <div class="muted">Date : {{ $doc['date'] }}</div>
                    @if (! empty($doc['order_number']))
                        <div class="muted">Commande : {{ $doc['order_number'] }}</div>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <table class="parties">
        <tr>
            <td style="padding-right: 8px;">
                <div class="box">
                    <div class="label">Client</div>
                    <strong>{{ $doc['customer']['name'] }}</strong><br>
                    @if ($doc['customer']['phone'])Tél. : {{ $doc['customer']['phone'] }}<br>@endif
                    @if ($doc['customer']['email']){{ $doc['customer']['email'] }}<br>@endif
                    @if ($doc['customer']['address']){{ $doc['customer']['address'] }}@endif
                </div>
            </td>
            <td style="padding-left: 8px;">
                <div class="box">
                    <div class="label">Paiement</div>
                    Paiement à la livraison<br>
                    <span class="muted">Montants en dinars tunisiens (DT)</span>
                </div>
            </td>
        </tr>
    </table>

    <table class="lines">
        <thead>
            <tr>
                <th>Désignation</th>
                <th class="center" style="width: 50px;">Qté</th>
                <th class="num" style="width: 110px;">Prix unitaire</th>
                <th class="num" style="width: 110px;">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($doc['lines'] as $line)
                <tr>
                    <td>
                        {{ $line['name'] }}
                        @if (! empty($line['variant']))<br><span class="muted">{{ $line['variant'] }}</span>@endif
                    </td>
                    <td class="center">{{ $line['quantity'] }}</td>
                    <td class="num">{{ $dt($line['unit_price']) }}</td>
                    <td class="num">{{ $dt($line['total']) }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="center muted">Aucun article</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Sous-total</td>
            <td class="num">{{ $dt($doc['subtotal']) }}</td>
        </tr>
        <tr>
            <td>Livraison</td>
            <td class="num">{{ $doc['shipping'] > 0 ? $dt($doc['shipping']) : 'Offerte' }}</td>
        </tr>
        <tr class="grand">
            <td>Total à payer</td>
            <td class="num gold">{{ $dt($doc['total']) }}</td>
        </tr>
    </table>

    <div class="note muted">
        Merci pour votre commande. Pour toute question, contactez-nous{{ $company['phone'] ? ' au ' . $company['phone'] : '' }}{{ $company['email'] ? ' ou à ' . $company['email'] : '' }}.
    </div>

    <div class="footer">{{ $company['name'] }} — {{ $doc['type'] }} {{ $doc['number'] }}</div>
</body>
</html>
