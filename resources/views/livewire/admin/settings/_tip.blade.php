{{-- Cartão de ajuda da coluna lateral. $title, $items (lista de textos, aceita HTML seguro escrito por nós). --}}
<div class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
    <div class="flex items-center gap-2">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-50 text-amber-600 ring-1 ring-amber-200">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18v-5.25m0 0a6.01 6.01 0 0 0 1.5-.189m-1.5.189a6.01 6.01 0 0 1-1.5-.189m3.75 7.478a12.06 12.06 0 0 1-4.5 0m3.75 2.383a14.406 14.406 0 0 1-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 1 0-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" /></svg>
        </span>
        <p class="text-sm font-semibold text-neutral-900">{{ $title }}</p>
    </div>
    <ul class="mt-3 space-y-2.5">
        @foreach ($items as $tipItem)
            <li class="flex gap-2.5 text-[13px] leading-relaxed text-slate-600">
                <span class="mt-[7px] h-1.5 w-1.5 shrink-0 rounded-full bg-emerald-500"></span>
                <span>{!! $tipItem !!}</span>
            </li>
        @endforeach
    </ul>
</div>
