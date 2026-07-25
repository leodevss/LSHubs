<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'LSHubs' }}</title>
    @livewireStyles
    <style>
        * { box-sizing: border-box; }
        :root {
            --bg: #0a0d10; --surface: #12161a; --surface-2: #191e23; --border: #262c32;
            --ink: #eef2f4; --muted: #8b939c; --hot: #ff7a3d; --cold: #38c6e8;
            --hot-soft: rgba(255,122,61,0.12); --cold-soft: rgba(56,198,232,0.12); --good: #52c47a;
            --mono: ui-monospace, "SF Mono", "Cascadia Code", Menlo, Consolas, monospace;
        }
        @media (prefers-color-scheme: light) {
            :root {
                --bg: #f4f6f7; --surface: #ffffff; --surface-2: #eef1f2; --border: #dde1e4;
                --ink: #12161a; --muted: #5c646b; --hot: #d9631f; --cold: #0e8fac;
                --hot-soft: rgba(217,99,31,0.1); --cold-soft: rgba(14,143,172,0.1); --good: #2f8f56;
            }
        }
        :root[data-theme="light"] {
            --bg: #f4f6f7; --surface: #ffffff; --surface-2: #eef1f2; --border: #dde1e4;
            --ink: #12161a; --muted: #5c646b; --hot: #d9631f; --cold: #0e8fac;
            --hot-soft: rgba(217,99,31,0.1); --cold-soft: rgba(14,143,172,0.1); --good: #2f8f56;
        }
        :root[data-theme="dark"] {
            --bg: #0a0d10; --surface: #12161a; --surface-2: #191e23; --border: #262c32;
            --ink: #eef2f4; --muted: #8b939c; --hot: #ff7a3d; --cold: #38c6e8;
            --hot-soft: rgba(255,122,61,0.12); --cold-soft: rgba(56,198,232,0.12); --good: #52c47a;
        }
        body {
            margin: 0; min-height: 100vh; background: var(--bg); color: var(--ink);
            font-family: -apple-system, "Segoe UI", ui-sans-serif, system-ui, Roboto, Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>
<body>
    {{ $slot }}
    @livewireScripts
</body>
</html>
