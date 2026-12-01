@php
    $link = $tenant->referralLink();
    $shareText = 'Conheci um sistema muito bom pra organizar agendamento, catálogo e cobrança do meu negócio -- o LSHubs. Cria sua conta grátis por 14 dias com meu link e a gente ainda ganha 1 mês de bônus cada um: '.$link;
    $onTrial = $referrals->filter(fn ($r) => ! $r->referral_reward_granted_at && $r->isOnTrial())->count();
@endphp
<div>
    @include('livewire.admin.settings._tabs')

    @include('livewire.admin.settings._header', [
        'icon' => 'gift',
        'title' => 'Indique e ganhe',
        'subtitle' => 'Indique outro negócio pro LSHubs. Quando ele virar assinante, vocês dois ganham 1 mês grátis.',
        'status' => $rewardedCount ? [$rewardedCount.' '.($rewardedCount === 1 ? 'mês ganho' : 'meses ganhos'), 'ok'] : null,
    ])

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-4">
            {{-- Compartilhar --}}
            <section class="overflow-hidden rounded-2xl text-white" style="background: linear-gradient(130deg, #0d7a5f, #10b981 60%, #0ea5e9);"
                     x-data="{ copied: null, copy(v, k) { navigator.clipboard.writeText(v); this.copied = k; setTimeout(() => this.copied = null, 1500); } }">
                <div class="p-5 sm:p-6">
                    <p class="text-lg font-semibold">1 mês grátis pra você, 1 mês grátis pra quem você indicar.</p>
                    <p class="mt-1 text-sm text-white/85">Sem limite: cada indicação que vira assinante soma mais um mês.</p>

                    <div class="mt-5 grid gap-3 sm:grid-cols-[180px_minmax(0,1fr)]">
                        <div>
                            <span class="mb-1.5 block text-xs font-semibold text-white/80">Seu código</span>
                            <button type="button" @click="copy(@js($tenant->referral_code), 'code')" class="flex w-full items-center justify-between gap-2 rounded-xl bg-white/15 px-3.5 py-2.5 ring-1 ring-white/25 backdrop-blur transition hover:bg-white/20">
                                <span class="text-base font-bold tracking-[0.18em]">{{ $tenant->referral_code }}</span>
                                <span class="text-xs font-semibold text-white/85" x-text="copied === 'code' ? 'Copiado!' : 'Copiar'"></span>
                            </button>
                        </div>
                        <div class="min-w-0">
                            <span class="mb-1.5 block text-xs font-semibold text-white/80">Seu link</span>
                            <button type="button" @click="copy(@js($link), 'link')" class="flex w-full min-w-0 items-center justify-between gap-2 rounded-xl bg-white/15 px-3.5 py-2.5 ring-1 ring-white/25 backdrop-blur transition hover:bg-white/20">
                                <span class="truncate text-sm">{{ $link }}</span>
                                <span class="shrink-0 text-xs font-semibold text-white/85" x-text="copied === 'link' ? 'Copiado!' : 'Copiar'"></span>
                            </button>
                        </div>
                    </div>

                    <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
                       class="mt-4 flex items-center justify-center gap-2 rounded-xl bg-white px-4 py-3 text-sm font-semibold text-emerald-800 shadow-sm transition hover:bg-emerald-50">
                        @include('livewire.admin.settings._icon', ['name' => 'whatsapp', 'class' => 'h-4 w-4 text-[#25D366]'])
                        Compartilhar no WhatsApp
                    </a>
                </div>
            </section>

            {{-- Números --}}
            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-2xl bg-white p-4 ring-1 ring-neutral-200 sm:p-5">
                    <div class="text-2xl font-bold text-neutral-900">{{ $referrals->count() }}</div>
                    <div class="mt-0.5 text-xs text-slate-500">Indicados</div>
                </div>
                <div class="rounded-2xl bg-white p-4 ring-1 ring-neutral-200 sm:p-5">
                    <div class="text-2xl font-bold text-amber-600">{{ $onTrial }}</div>
                    <div class="mt-0.5 text-xs text-slate-500">Testando agora</div>
                </div>
                <div class="rounded-2xl bg-white p-4 ring-1 ring-neutral-200 sm:p-5">
                    <div class="text-2xl font-bold" style="color: #0d7a5f;">{{ $rewardedCount }}</div>
                    <div class="mt-0.5 text-xs text-slate-500">Meses grátis ganhos</div>
                </div>
            </div>

            {{-- Lista --}}
            <section class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="border-b border-neutral-100 px-5 py-4">
                    <h2 class="text-[15px] font-semibold">Suas indicações</h2>
                </div>
                @forelse ($referrals as $referral)
                    <div class="flex items-center gap-3 px-5 py-3.5 {{ ! $loop->last ? 'border-b border-neutral-100' : '' }}">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-neutral-100 text-sm font-semibold text-neutral-600">{{ mb_strtoupper(mb_substr($referral->name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-medium">{{ $referral->name }}</div>
                            <div class="text-xs text-slate-500">Indicado em {{ $referral->created_at->format('d/m/Y') }}</div>
                        </div>
                        @if ($referral->referral_reward_granted_at)
                            <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">Virou cliente &middot; recompensa aplicada</span>
                        @elseif ($referral->isOnTrial())
                            <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-amber-200">Em teste grátis</span>
                        @else
                            <span class="shrink-0 rounded-full bg-neutral-100 px-2.5 py-1 text-xs font-semibold text-neutral-500 ring-1 ring-neutral-200">Teste encerrado</span>
                        @endif
                    </div>
                @empty
                    <div class="px-5 py-10 text-center">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">
                            @include('livewire.admin.settings._icon', ['name' => 'gift', 'class' => 'h-6 w-6'])
                        </span>
                        <p class="mt-3 text-sm font-semibold">Nenhuma indicação ainda</p>
                        <p class="mt-1 text-sm text-slate-500">Você ainda não indicou ninguém. Compartilhe seu link e comece a ganhar meses grátis.</p>
                    </div>
                @endforelse
            </section>
        </div>

        <aside class="space-y-4">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-neutral-200">
                <p class="text-sm font-semibold">Como funciona</p>
                <ol class="mt-4 space-y-4">
                    @foreach ([['Compartilhe', 'Mande seu link pra outros donos de negócio.'], ['Ele testa grátis', 'A pessoa cria a conta e tem 14 dias pra testar.'], ['Vocês ganham', 'Quando ela assina, os dois ganham 1 mês grátis.']] as $i => [$stepTitle, $stepText])
                        <li class="flex gap-3">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold text-white" style="background-color: #0d7a5f;">{{ $i + 1 }}</span>
                            <span>
                                <span class="block text-[13px] font-semibold">{{ $stepTitle }}</span>
                                <span class="block text-[13px] text-slate-500">{{ $stepText }}</span>
                            </span>
                        </li>
                    @endforeach
                </ol>
            </div>
        </aside>
    </div>
</div>
