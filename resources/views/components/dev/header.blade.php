@props(['title', 'subtitle' => null, 'back' => null])
{{-- Cabeçalho das telas do painel interno: voltar (opcional), título, subtítulo e ações à direita. --}}
<div class="mb-6 flex flex-wrap items-center gap-x-4 gap-y-3">
    @if ($back)
        <a href="{{ $back }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white text-neutral-500 ring-1 ring-neutral-200 transition hover:text-neutral-900 hover:ring-neutral-300" aria-label="Voltar">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
        </a>
    @endif
    <div class="min-w-0 flex-1">
        <h1 class="truncate text-[26px] font-extrabold leading-tight tracking-tight text-neutral-900">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-0.5 text-sm text-neutral-500">{{ $subtitle }}</p>
        @endif
    </div>
    @if (trim($slot))
        <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
    @endif
</div>
