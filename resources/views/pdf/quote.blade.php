<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 130px 40px 90px 40px; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1a1a1a;
        }

        header {
            position: fixed;
            top: -110px;
            left: 0;
            right: 0;
            height: 110px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            vertical-align: middle;
        }

        .logo-cell {
            width: 90px;
        }

        .logo-cell img {
            width: 80px;
        }

        .company-name {
            font-size: 15px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .company-details {
            font-size: 10.5px;
            line-height: 1.5;
        }

        footer {
            position: fixed;
            bottom: -70px;
            left: 0;
            right: 0;
            height: 32px;
            background-color: #8a8a8a;
            color: #ffffff;
            text-align: center;
            font-size: 10px;
            font-weight: bold;
            line-height: 32px;
        }

        h1.title {
            text-align: center;
            font-size: 15px;
            letter-spacing: 1px;
            margin: 0 0 22px;
        }

        .client-block {
            margin-bottom: 18px;
        }

        .client-block .row {
            margin-bottom: 6px;
            font-size: 11px;
        }

        .client-block .label {
            font-weight: bold;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }

        table.items th {
            background-color: #2f2f2f;
            color: #ffffff;
            font-size: 10.5px;
            text-align: left;
            padding: 7px 8px;
        }

        table.items td {
            padding: 7px 8px;
            border-bottom: 1px solid #dddddd;
            font-size: 10.5px;
        }

        table.items th.num, table.items td.num {
            text-align: right;
        }

        .total-row td {
            font-weight: bold;
            border-top: 2px solid #2f2f2f;
            border-bottom: none;
        }

        .notes {
            margin-top: 20px;
            font-size: 10.5px;
            line-height: 1.6;
            white-space: pre-line;
        }

        .signatures {
            margin-top: 70px;
            width: 100%;
        }

        .signatures td {
            text-align: center;
            font-size: 10px;
            padding-top: 6px;
            border-top: 1px solid #1a1a1a;
        }

        .signatures .gap {
            width: 40px;
            border-top: none;
        }
    </style>
</head>
<body>
    <header>
        <table class="header-table">
            <tr>
                <td class="logo-cell">
                    @if ($logoPath)
                        <img src="{{ $logoPath }}">
                    @endif
                </td>
                <td>
                    <div class="company-name">{{ $tenant->name }}</div>
                    <div class="company-details">
                        @if ($tenant->letterhead_address)
                            {{ $tenant->letterhead_address }}<br>
                        @endif
                        @if ($tenant->document_number)
                            CNPJ: {{ $tenant->document_number }}<br>
                        @endif
                        @if ($tenant->state_registration)
                            Insc. Estadual: {{ $tenant->state_registration }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </header>

    <footer>
        {{ $tenant->name }}@if($tenant->document_number) - CNPJ – {{ $tenant->document_number }}@endif
    </footer>

    <h1 class="title">ORÇAMENTO</h1>

    <div class="client-block">
        <div class="row"><span class="label">Nome:</span> {{ $quote->client_name }}</div>
        @if ($quote->client_location)
            <div class="row"><span class="label">Local:</span> {{ $quote->client_location }}</div>
        @endif
        @if ($quote->client_contact)
            <div class="row"><span class="label">Contato:</span> {{ $quote->client_contact }}</div>
        @endif
        <div class="row"><span class="label">Data:</span> {{ $quote->created_at->format('d/m/Y') }}</div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>Descrição</th>
                <th class="num">Qtd.</th>
                <th class="num">Valor unit.</th>
                <th class="num">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($quote->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="num">{{ rtrim(rtrim(number_format($item->quantity, 2, ',', '.'), '0'), ',') }}</td>
                    <td class="num">R$ {{ number_format($item->unit_price, 2, ',', '.') }}</td>
                    <td class="num">R$ {{ number_format($item->subtotal(), 2, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="3">Total</td>
                <td class="num">R$ {{ $quote->total() }}</td>
            </tr>
        </tbody>
    </table>

    @if ($quote->notes)
        <div class="notes">{{ $quote->notes }}</div>
    @endif

    <table class="signatures">
        <tr>
            <td>ASSINATURA CLIENTE</td>
            <td class="gap"></td>
            <td>RESPONSÁVEL TÉCNICO</td>
        </tr>
    </table>
</body>
</html>
