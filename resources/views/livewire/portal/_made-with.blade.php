{{-- Selo "Feito com LSHubs" (planos sem marca própria). Leva pro site do LSHubs. --}}
@php($mwFg = $fg ?? ($theme['foreground'] ?? '#ffffff'))
<div class="{{ $class ?? 'mt-10' }} flex justify-center">
    <a href="https://{{ config('ardesk.base_domain') }}" target="_blank" rel="noopener"
       class="group inline-flex items-center gap-2 rounded-full py-1.5 pl-1.5 pr-3.5 transition hover:scale-[1.03]"
       style="background-color: color-mix(in srgb, {{ $mwFg }} 5%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $mwFg }} 10%, transparent);">
        <img src="/img/brand/ls-icon-128.png" alt="" class="h-6 w-6 rounded-[7px]">
        <span class="text-[12px] font-medium" style="color: color-mix(in srgb, {{ $mwFg }} 55%, transparent);">Feito com</span>
        <span class="-ml-1 text-[12.5px] font-extrabold tracking-[-0.02em]" style="color: color-mix(in srgb, {{ $mwFg }} 85%, transparent);">LSHubs<span class="text-emerald-500">.</span></span>
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" class="h-3 w-3 opacity-40 transition group-hover:translate-x-0.5 group-hover:opacity-80" style="color: {{ $mwFg }};"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 3L21 3m0 0h-5.25M21 3v5.25" /></svg>
    </a>
</div>
