{{-- Topo das telas internas da área do cliente: voltar + título + linha de apoio. --}}
@php
    $phFg = $theme['foreground'];
@endphp
<div class="ardesk-fade-up -mt-4 mb-5">
    <a href="{{ $back ?? route('portal.dashboard') }}" aria-label="Voltar"
       class="inline-flex h-10 w-10 items-center justify-center rounded-full transition hover:scale-105"
       style="background-color: color-mix(in srgb, {{ $phFg }} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $phFg }} 12%, transparent);">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
    </a>
    <h1 class="mt-4 text-[28px] font-extrabold leading-[1.1] tracking-tight" style="font-family: 'Nunito', ui-rounded, system-ui, sans-serif;">{{ $title }}</h1>
    @if (! empty($subtitle))
        <p class="mt-1 text-[14.5px] font-medium" style="color: color-mix(in srgb, {{ $phFg }} 62%, transparent);">{{ $subtitle }}</p>
    @endif
</div>
