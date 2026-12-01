{{-- Cabeçalho das telas de configuração: ícone, título, subtítulo e um status opcional ([texto, ok|warn|info|muted]). --}}
@php
    $headerTones = [
        'ok' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'warn' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'muted' => 'bg-neutral-100 text-neutral-600 ring-neutral-200',
    ];
    $headerDots = ['ok' => 'bg-emerald-500', 'warn' => 'bg-amber-500', 'info' => 'bg-sky-500', 'muted' => 'bg-neutral-400'];
@endphp
<div class="mb-6 flex flex-wrap items-center gap-4">
    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl text-white shadow-sm" style="background: linear-gradient(135deg, #0d7a5f, #10b981);">
        @include('livewire.admin.settings._icon', ['name' => $icon, 'class' => 'h-6 w-6'])
    </span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2.5">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
            @if (! empty($status))
                <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11.5px] font-semibold ring-1 {{ $headerTones[$status[1]] }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $headerDots[$status[1]] }}"></span>{{ $status[0] }}
                </span>
            @endif
        </div>
        <p class="mt-0.5 text-sm text-slate-500">{{ $subtitle }}</p>
    </div>
</div>
