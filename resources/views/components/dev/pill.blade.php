@props(['tone' => 'muted'])
@php
    $tones = [
        'ok' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'warn' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'info' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'bad' => 'bg-red-50 text-red-600 ring-red-200',
        'violet' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'muted' => 'bg-neutral-100 text-neutral-600 ring-neutral-200',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11.5px] font-semibold ring-1 '.($tones[$tone] ?? $tones['muted'])]) }}>{{ $slot }}</span>
