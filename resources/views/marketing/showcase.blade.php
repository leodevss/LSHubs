<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" sizes="32x32" href="/img/brand/favicon-32.png?v=2">
    <link rel="apple-touch-icon" href="/img/brand/apple-touch-icon.png?v=3">
<title>LSHubs — Veja funcionando</title>
<meta name="description" content="Veja o LSHubs rodando de verdade em 3 tipos de negócio diferentes.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,520;0,9..144,600;1,9..144,520&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; }

    :root {
        --bg: #f6efe3;
        --surface: #fffcf6;
        --surface-2: #efe4d2;
        --border: #e1d2b8;
        --ink: #2b1f16;
        --muted: #7c6a54;
        --accent: #be5136;
        --good: #4f7a4a;
        --mono: ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace;
        --display: "Fraunces", ui-serif, Georgia, serif;
        --body-font: "Work Sans", -apple-system, "Segoe UI", ui-sans-serif, system-ui, sans-serif;
        --ease: cubic-bezier(0.16, 1, 0.3, 1);
    }

    html { scroll-behavior: smooth; }

    body {
        margin: 0;
        background: var(--bg);
        color: var(--ink);
        font-family: var(--body-font);
        -webkit-font-smoothing: antialiased;
        line-height: 1.5;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    a { color: inherit; }

    .wrap { max-width: 460px; margin: 0 auto; padding: 28px 20px 24px; width: 100%; flex: 1; }

    .top { text-align: center; margin-bottom: 22px; }
    .mark {
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; margin: 0 auto 12px; padding: 6px 14px;
        background: #1f9e6b; font-family: var(--body-font); font-weight: 700; font-size: 16px; color: #fff;
    }
    .mark .dot { color: #0f172a; }
    .top h1 { font-family: var(--display); font-size: 21px; font-weight: 600; margin: 0 0 6px; letter-spacing: -0.01em; }
    .top p { font-size: 13.5px; color: var(--muted); margin: 0; max-width: 34ch; margin-inline: auto; }

    .demo-card {
        border: 1px solid var(--border); border-radius: 16px; background: var(--surface);
        padding: 16px; margin-bottom: 10px;
        display: flex; align-items: center; gap: 12px;
        text-decoration: none;
        transition: transform 0.2s var(--ease), box-shadow 0.2s ease;
    }
    .demo-card:active { transform: scale(0.98); }
    .demo-card .swatch {
        width: 42px; height: 42px; border-radius: 10px; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        font-family: var(--display); font-style: italic; font-weight: 600; font-size: 16px; color: rgba(255,255,255,0.95);
    }
    .demo-card .body { flex: 1; min-width: 0; }
    .demo-card .kicker { font-family: var(--mono); font-size: 10px; text-transform: uppercase; letter-spacing: 0.06em; color: var(--accent); font-weight: 600; }
    .demo-card .name { font-family: var(--display); font-weight: 500; font-size: 15.5px; margin: 2px 0 1px; }
    .demo-card .desc { font-size: 12px; color: var(--muted); }
    .demo-card .arrow { width: 18px; height: 18px; flex-shrink: 0; color: var(--muted); }

    .cpf-note {
        font-size: 11.5px; color: var(--muted); background: var(--surface-2);
        border-radius: 10px; padding: 8px 12px; margin: -2px 0 12px; font-family: var(--mono);
    }
    .cpf-note strong { color: var(--ink); font-family: var(--body-font); }

    .divider { height: 1px; background: var(--border); margin: 20px 0; }

    .help-btn {
        display: flex; align-items: center; justify-content: center; gap: 9px;
        width: 100%; border-radius: 14px; padding: 15px; text-decoration: none;
        background: #25d366; color: #06341c; font-weight: 600; font-size: 14.5px;
        transition: filter 0.2s ease, transform 0.2s var(--ease);
    }
    .help-btn:active { transform: scale(0.98); }
    .help-btn svg { width: 19px; height: 19px; flex-shrink: 0; }

    .signup-link { display: block; text-align: center; margin-top: 16px; font-size: 12.5px; color: var(--muted); text-decoration: none; }
    .signup-link:hover { color: var(--ink); }
    .signup-link strong { color: var(--accent); font-weight: 600; }

    footer { text-align: center; padding: 18px 0 24px; font-size: 11.5px; color: var(--muted); }
    footer a { text-decoration: none; }
</style>
</head>
<body>

<div class="wrap">
    <div class="top">
        <div class="mark">LSHubs<span class="dot">.</span></div>
        <h1>Veja o LSHubs funcionando</h1>
        <p>3 negócios de exemplo, rodando de verdade. É só clicar.</p>
    </div>

    @if ($demoScheduling)
        <a href="{{ $demoScheduling->publicUrl('portal.hub') }}" target="_blank" rel="noopener" class="demo-card">
            <div class="swatch" style="background: #241521; color: #d98c6b;">A</div>
            <div class="body">
                <div class="kicker">Agendamento</div>
                <div class="name">Salão Bella</div>
                <div class="desc">Salão / barbearia — marca o próprio horário</div>
            </div>
            <svg class="arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
        </a>
    @endif

    @if ($demoCatalog)
        <a href="{{ $demoCatalog->publicUrl('portal.hub') }}" target="_blank" rel="noopener" class="demo-card">
            <div class="swatch" style="background: #4a2e22; color: #be5136;">C</div>
            <div class="body">
                <div class="kicker">Catálogo &amp; pagamento</div>
                <div class="name">Empório Aroma</div>
                <div class="desc">Loja / ateliê — carrinho, PIX e boleto</div>
            </div>
            <svg class="arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
        </a>
    @endif

    @if ($demoRental)
        <a href="{{ $demoRental->publicUrl('portal.hub') }}" target="_blank" rel="noopener" class="demo-card">
            <div class="swatch" style="background: #182430; color: #e8933a;">L</div>
            <div class="body">
                <div class="kicker">Ordens de serviço &amp; cobrança</div>
                <div class="name">Loca Fácil</div>
                <div class="desc">Locação de equipamentos — cobrança recorrente</div>
            </div>
            <svg class="arrow" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
        </a>
        <div class="cpf-note">Área do Cliente da Loca Fácil: use o CPF <strong>529.982.247-25</strong> pra ver uma cobrança de exemplo.</div>
    @endif

    <div class="divider"></div>

    <a href="https://wa.me/5549991899876?text={{ rawurlencode('Olá! Vi o LSHubs no Instagram e queria saber mais.') }}" target="_blank" rel="noopener" class="help-btn">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2c-5.46 0-9.9 4.44-9.9 9.9 0 1.75.46 3.45 1.32 4.95L2 22l5.29-1.39a9.87 9.87 0 0 0 4.75 1.21h.01c5.46 0 9.9-4.44 9.9-9.9 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm5.78 14.13c-.24.68-1.4 1.32-1.93 1.37-.5.05-.98.24-3.34-.7-2.85-1.14-4.62-4.07-4.76-4.26-.14-.19-1.14-1.51-1.14-2.88 0-1.37.72-2.04.97-2.32.25-.28.55-.35.73-.35.19 0 .37 0 .53.01.17.01.4-.06.62.48.24.58.81 2 .88 2.14.07.14.12.31.02.5-.1.19-.15.31-.29.48-.14.17-.3.37-.43.5-.14.14-.29.29-.13.57.17.28.75 1.24 1.61 2.01 1.11 1 2.04 1.31 2.32 1.45.28.14.44.12.6-.07.17-.19.71-.83.9-1.11.19-.29.38-.24.63-.14.26.1 1.65.78 1.93.92.28.14.47.21.53.33.07.12.07.68-.17 1.36Z" /></svg>
        Dúvidas? Fala com a gente no WhatsApp
    </a>

    <a href="https://{{ config('ardesk.base_domain') }}" class="signup-link">Quer criar sua própria conta? <strong>Veja preços e módulos &rarr;</strong></a>
</div>

<footer>
    LSHubs &middot; &copy; {{ now()->year }}
</footer>

</body>
</html>
