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
            margin: 0 0 4px;
        }

        p.subtitle {
            text-align: center;
            font-size: 10.5px;
            color: #555555;
            margin: 0 0 22px;
        }

        h2.day-heading {
            font-size: 12px;
            background-color: #2f2f2f;
            color: #ffffff;
            padding: 7px 10px;
            margin: 18px 0 0;
            letter-spacing: 0.3px;
        }

        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 4px;
        }

        table.items th {
            background-color: #ececec;
            font-size: 10.5px;
            text-align: left;
            padding: 7px 8px;
            border-bottom: 1px solid #cccccc;
        }

        table.items td {
            padding: 7px 8px;
            border-bottom: 1px solid #dddddd;
            font-size: 10.5px;
        }

        table.items tr:last-child td {
            border-bottom: 1px solid #cccccc;
        }

        .empty {
            text-align: center;
            color: #777777;
            padding: 40px 0;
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
                            CNPJ: {{ $tenant->document_number }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </header>

    <footer>
        {{ $tenant->name }}@if($tenant->document_number) - CNPJ – {{ $tenant->document_number }}@endif
    </footer>

    <h1 class="title">AGENDAMENTOS</h1>
    <p class="subtitle">
        Gerado em {{ now()->format('d/m/Y \à\s H:i') }}
        @if ($professionalName)
            &middot; Profissional: {{ $professionalName }}
        @endif
    </p>

    @forelse ($groupedAppointments as $date => $appointments)
        @php($day = \Illuminate\Support\Carbon::parse($date))
        <h2 class="day-heading">{{ ucfirst($day->translatedFormat('l')) }}, {{ $day->format('d/m/Y') }}</h2>
        <table class="items">
            <thead>
                <tr>
                    <th style="width: 60px;">Horário</th>
                    <th>Cliente</th>
                    <th>Serviço</th>
                    <th>Profissional</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($appointments as $appointment)
                    <tr>
                        <td>{{ $appointment->starts_at->format('H:i') }}</td>
                        <td>{{ $appointment->customer->name }}</td>
                        <td>{{ $appointment->service?->name ?? '—' }}</td>
                        <td>{{ $appointment->professional?->name ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <p class="empty">Nenhum agendamento confirmado.</p>
    @endforelse
</body>
</html>
