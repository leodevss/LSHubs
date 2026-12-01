@php
    $input = 'w-full rounded-xl border-0 bg-neutral-50 px-3.5 py-2.5 text-[16px] ring-1 ring-neutral-200 transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-400/40 sm:text-sm';
    $aberto = $report->status === 'aberto';
@endphp
<div>
    <x-dev.header :title="'Problema #'.$report->id" :subtitle="($report->tenant?->name ?? ($report->source === 'landing' ? 'Visitante do lshubs.com' : 'Loja removida')).' · '.$report->created_at->setTimezone('America/Sao_Paulo')->format('d/m/Y \à\s H:i')" :back="route('dev.problemas.index')">
        <x-dev.pill :tone="$aberto ? 'bad' : 'ok'">{{ $aberto ? 'Aberto' : 'Resolvido em '.$report->resolved_at?->setTimezone('America/Sao_Paulo')->format('d/m H:i') }}</x-dev.pill>
    </x-dev.header>

    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
        <div class="min-w-0 space-y-4">
            <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <p class="text-[11px] font-extrabold uppercase tracking-[0.14em] text-neutral-400">O que o lojista disse</p>
                <p class="mt-2 whitespace-pre-line text-[15px] leading-relaxed text-neutral-900">{{ $report->message }}</p>
            </section>

            @if ($report->transcript)
                <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                    <div class="border-b border-neutral-100 px-5 py-4">
                        <h2 class="text-[15px] font-bold">Conversa com o Léo</h2>
                        <p class="text-xs text-neutral-400">As últimas mensagens antes do aviso. A resposta marcada como errada fica em vermelho.</p>
                    </div>
                    <div class="max-h-[32rem] space-y-2.5 overflow-y-auto p-4" style="background-color: #f6f3ee;">
                        @foreach ($report->transcript as $line)
                            <div @class(['flex', 'justify-end' => $line['role'] === 'user'])>
                                <div @class(['max-w-[85%] whitespace-pre-line rounded-2xl px-3.5 py-2 text-sm shadow-sm',
                                             'rounded-br-md bg-[#d9fdd3]' => $line['role'] === 'user',
                                             'rounded-bl-md bg-white' => $line['role'] !== 'user',
                                             'ring-2 ring-red-400' => ! empty($line['flagged'])])>
                                    <p class="text-[11px] font-bold {{ $line['role'] === 'user' ? 'text-emerald-800' : 'text-sky-700' }}">
                                        {{ $line['role'] === 'user' ? ['hub' => 'Cliente', 'landing' => 'Visitante'][$report->source] ?? 'Lojista' : 'Léo' }}
                                        @if (! empty($line['flagged'])) <span class="text-red-600">· marcada como errada</span> @endif
                                    </p>
                                    {{ $line['text'] }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="space-y-4">
            <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <h2 class="text-[15px] font-bold">Quem relatou</h2>
                <dl class="mt-3 space-y-2 text-[13px]">
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Loja</dt>
                        <dd class="truncate font-semibold">
                            @if ($report->tenant)
                                <a href="{{ route('dev.tenants.edit', $report->tenant) }}" class="text-emerald-700 hover:underline">{{ $report->tenant->name }}</a>
                            @else — @endif
                        </dd>
                    </div>
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Onde</dt><dd class="text-right font-medium">{{ \App\Models\SupportReport::sources()[$report->source] ?? $report->source }}</dd></div>
                    @if ($report->contact)
                        <div class="flex justify-between gap-3"><dt class="text-neutral-500">Contato</dt><dd class="truncate font-semibold text-emerald-700">{{ $report->contact }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-neutral-500">Pessoa</dt><dd class="truncate font-medium">{{ $report->user?->name ?? '—' }}</dd></div>
                    @if ($report->user?->email)
                        <div class="flex justify-between gap-3"><dt class="text-neutral-500">E-mail</dt><dd class="truncate"><a href="mailto:{{ $report->user->email }}" class="font-medium text-emerald-700 hover:underline">{{ $report->user->email }}</a></dd></div>
                    @endif
                    @if ($report->tenant?->whatsapp_sender_number)
                        <div class="flex justify-between gap-3"><dt class="text-neutral-500">WhatsApp</dt><dd><a href="https://wa.me/55{{ ltrim(preg_replace('/\D/', '', $report->tenant->whatsapp_sender_number), '0') }}" target="_blank" rel="noopener" class="font-medium text-emerald-700 hover:underline">{{ $report->tenant->whatsapp_sender_number }}</a></dd></div>
                    @endif
                </dl>
            </section>

            <section class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200" x-data="{ saved: false }" x-on:report-saved.window="saved = true; setTimeout(() => saved = false, 2000)">
                <h2 class="text-[15px] font-bold">{{ $aberto ? 'Resolver' : 'Resolução' }}</h2>
                <textarea wire:model="note" rows="4" placeholder="O que foi feito? (se avisar a loja, ela vê esse texto)" class="{{ $input }} mt-3"></textarea>
                @error('note') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                @if ($aberto)
                    <label class="mt-3 flex items-start gap-2.5 text-[13px] text-neutral-600">
                        <input type="checkbox" wire:model="notifyStore" class="mt-0.5 rounded">
                        <span>Avisar a loja no sininho do painel dela</span>
                    </label>
                    <button type="button" wire:click="resolve" class="mt-4 w-full rounded-xl bg-[#0d7a5f] py-3 text-sm font-semibold text-white transition hover:brightness-110">Marcar como resolvido</button>
                    <button type="button" wire:click="saveNote" class="mt-2 w-full rounded-xl py-2 text-sm font-semibold text-neutral-500 hover:text-neutral-900">Só salvar anotação <span x-show="saved" x-cloak class="text-emerald-700">· salvo!</span></button>
                @else
                    <button type="button" wire:click="saveNote" class="mt-3 w-full rounded-xl bg-white py-2.5 text-sm font-semibold text-neutral-700 ring-1 ring-neutral-200 hover:ring-neutral-300">Salvar anotação <span x-show="saved" x-cloak class="text-emerald-700">· salvo!</span></button>
                    <button type="button" wire:click="reopen" class="mt-2 w-full rounded-xl py-2 text-sm font-semibold text-amber-700 hover:text-amber-900">Reabrir</button>
                @endif
            </section>
        </aside>
    </div>
</div>
