<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sessão expirada</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: -apple-system, "Segoe UI", Helvetica, Arial, sans-serif;
            background: radial-gradient(120% 100% at 50% 0%, #1e293b 0%, #0f172a 55%, #020617 100%);
            color: #f1f5f9;
        }
        .card {
            width: 100%;
            max-width: 380px;
            text-align: center;
        }
        .icon {
            margin: 0 auto 20px;
            height: 64px;
            width: 64px;
            border-radius: 999px;
            background: rgba(248, 113, 113, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        h1 {
            font-size: 20px;
            font-weight: 600;
            margin: 0 0 10px;
        }
        p {
            font-size: 15px;
            line-height: 1.5;
            color: #94a3b8;
            margin: 0 0 28px;
        }
        button {
            width: 100%;
            border: 0;
            border-radius: 12px;
            background: #f1f5f9;
            color: #0f172a;
            font-size: 15px;
            font-weight: 600;
            padding: 14px;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button:hover { background: #ffffff; }
        button:active { transform: scale(0.98); }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#f87171" stroke-width="1.6" width="28" height="28">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
            </svg>
        </div>
        <h1>Sua sessão expirou</h1>
        <p>Isso pode acontecer se a página ficou aberta por um tempo, ou se o celular travou. É só tentar de novo.</p>
        <button onclick="window.location.href = document.referrer || '/';">Tentar novamente</button>
    </div>
</body>
</html>
