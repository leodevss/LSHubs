<!DOCTYPE html>
<html lang="pt-BR">
<body style="margin:0;padding:24px;background:#f7f8fb;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#0f172a;">
    <div style="max-width:560px;margin:0 auto;background:#fff;border-radius:16px;border:1px solid #e5e7eb;overflow:hidden;">
        <div style="background:#0d7a5f;color:#fff;padding:18px 22px;">
            <div style="font-size:12px;opacity:.8;text-transform:uppercase;letter-spacing:.1em;font-weight:700;">Problema relatado #{{ $report->id }}</div>
            <div style="font-size:19px;font-weight:800;margin-top:4px;">{{ $report->tenant?->name ?? ($report->source === 'landing' ? 'Visitante do lshubs.com' : 'Loja') }}</div>
            <div style="font-size:12px;opacity:.85;margin-top:2px;">{{ \App\Models\SupportReport::sources()[$report->source] ?? $report->source }}{{ $report->contact ? ' · contato: '.$report->contact : '' }}</div>
            <div style="font-size:13px;opacity:.85;margin-top:2px;">{{ $report->user?->name }}{{ $report->user?->email ? ' · '.$report->user->email : '' }}</div>
        </div>
        <div style="padding:22px;">
            <div style="font-size:12px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.08em;">O que aconteceu</div>
            <p style="font-size:15px;line-height:1.55;margin:6px 0 18px;white-space:pre-line;">{{ $report->message }}</p>

            @if ($report->transcript)
                <div style="font-size:12px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.08em;margin-bottom:8px;">Conversa com o Léo</div>
                <div style="background:#f6f3ee;border-radius:12px;padding:12px;">
                    @foreach ($report->transcript as $line)
                        <div style="margin:6px 0;text-align:{{ $line['role'] === 'user' ? 'right' : 'left' }};">
                            <span style="display:inline-block;max-width:85%;text-align:left;padding:8px 12px;border-radius:12px;font-size:13px;line-height:1.45;background:{{ $line['role'] === 'user' ? '#d9fdd3' : '#ffffff' }};{{ ! empty($line['flagged']) ? 'outline:2px solid #f43f5e;' : '' }}">
                                <b style="font-size:11px;color:#475569;">{{ $line['role'] === 'user' ? (['hub' => 'Cliente', 'landing' => 'Visitante'][$report->source] ?? 'Lojista') : 'Léo' }}{{ ! empty($line['flagged']) ? ' · resposta marcada como errada' : '' }}</b><br>{{ $line['text'] }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            <a href="{{ $url }}" style="display:inline-block;margin-top:20px;background:#0d7a5f;color:#fff;text-decoration:none;font-weight:700;font-size:14px;padding:12px 18px;border-radius:12px;">Abrir no painel</a>
        </div>
    </div>
    <p style="text-align:center;font-size:11px;color:#94a3b8;margin-top:14px;">Enviado pelo LSHubs em {{ $report->created_at->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i') }}</p>
</body>
</html>
