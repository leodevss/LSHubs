@php
    $input = 'w-full rounded-xl bg-neutral-50 ring-1 ring-neutral-200 border-0 focus:bg-white focus:ring-2 focus:ring-emerald-400/40 focus:outline-none px-3.5 py-2.5 text-[16px] sm:text-sm transition';
    $card = 'rounded-2xl bg-white ring-1 ring-neutral-200';
    $current = $tenant->subdomain.'.'.config('ardesk.base_domain');
    $verified = $tenant->hasVerifiedCustomDomain();
    $hasDomain = filled($tenant->custom_domain);
    $stage = $verified ? 3 : ($hasDomain ? 2 : 1);
    $stepsList = [1 => 'Escolha o domínio', 2 => 'Aponte o DNS', 3 => 'Ativação'];
@endphp
<div x-data="{ shown: false }" x-on:domain-saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-on:domain-verified.window="shown = true; setTimeout(() => shown = false, 2000)">
    @include('livewire.admin.settings._tabs')

    @include('livewire.admin.settings._header', [
        'icon' => 'globe',
        'title' => 'Domínio próprio',
        'subtitle' => 'Use o endereço da sua marca, tipo suaempresa.com.br, no lugar do link do LSHubs.',
        'status' => ! $tenant->canUseCustomDomain() ? ['Premium', 'muted'] : ($verified ? ['Verificado', 'ok'] : ($hasDomain ? ['Aguardando DNS', 'info'] : ['Não usado', 'muted'])),
    ])

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-4">
            {{-- Endereço atual --}}
            <div class="{{ $card }} flex flex-wrap items-center gap-3 p-5">
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Seu endereço hoje</p>
                    <p class="mt-1 truncate font-mono text-sm text-neutral-900">{{ $verified ? $tenant->custom_domain : $current }}</p>
                </div>
                <a href="https://{{ $verified ? $tenant->custom_domain : $current }}" target="_blank" rel="noopener" class="shrink-0 rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-neutral-700 ring-1 ring-neutral-200 hover:ring-neutral-300">Abrir</a>
            </div>

            @if (! $tenant->canUseCustomDomain())
                <div class="overflow-hidden {{ $card }}">
                    <div class="p-6 text-center" style="background: linear-gradient(160deg, #fffbeb, #ffffff 60%);">
                        <span class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-amber-600">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-6 w-6"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" /></svg>
                        </span>
                        <p class="mt-3 text-base font-semibold">Recurso do plano Premium</p>
                        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">Com o Premium, seu Hub e a área do cliente abrem no endereço da sua marca, e o selo "Feito com LSHubs" sai.</p>
                        <div class="mx-auto mt-5 max-w-sm space-y-2 text-left">
                            <div class="flex items-center gap-2 rounded-xl bg-white px-3.5 py-2.5 text-sm ring-1 ring-neutral-200"><span class="text-xs font-semibold text-slate-400">Hoje</span><span class="truncate font-mono text-slate-500 line-through">{{ $current }}</span></div>
                            <div class="flex items-center gap-2 rounded-xl bg-white px-3.5 py-2.5 text-sm ring-2 ring-emerald-300"><span class="text-xs font-semibold text-emerald-600">Premium</span><span class="truncate font-mono text-neutral-900">www.suaempresa.com.br</span></div>
                        </div>
                        <p class="mt-5 text-xs text-slate-500">Fale com a gente pra fazer o upgrade.</p>
                    </div>
                </div>
            @else
                {{-- Passos --}}
                <ol class="{{ $card }} grid grid-cols-3 gap-1 p-2">
                    @foreach ($stepsList as $n => $stepLabel)
                        <li @class(['flex items-center gap-2 rounded-xl px-3 py-2.5', 'bg-emerald-50' => $n === $stage])>
                            <span @class(['flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                                'bg-emerald-600 text-white' => $n < $stage || ($n === 3 && $verified),
                                'text-white' => $n === $stage && ! ($n === 3 && $verified),
                                'bg-neutral-100 text-neutral-400' => $n > $stage])
                                  @if ($n === $stage && ! ($n === 3 && $verified)) style="background-color: #0d7a5f;" @endif>
                                @if ($n < $stage || ($n === 3 && $verified)) ✓ @else {{ $n }} @endif
                            </span>
                            <span @class(['truncate text-xs font-semibold sm:text-[13px]', 'text-neutral-900' => $n <= $stage, 'text-neutral-400' => $n > $stage])>{{ $stepLabel }}</span>
                        </li>
                    @endforeach
                </ol>

                {{-- 1. Domínio --}}
                <section class="{{ $card }}">
                    <div class="border-b border-neutral-100 px-5 py-4">
                        <h2 class="text-[15px] font-semibold">1. Seu domínio</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Digite só o endereço, sem https:// (ex: minhaloja.com.br).</p>
                    </div>
                    <form wire:submit="save" class="flex flex-col gap-3 p-5 sm:flex-row sm:items-start">
                        <div class="min-w-0 flex-1">
                            <input type="text" wire:model="customDomain" placeholder="minhaloja.com.br" autocapitalize="off" spellcheck="false" class="{{ $input }} font-mono">
                            @error('customDomain') <p class="text-xs text-red-600 mt-1.5">{{ $message }}</p> @enderror
                        </div>
                        <button type="submit" class="shrink-0 rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110" style="background-color: #0d7a5f;">
                            {{ $hasDomain ? 'Trocar domínio' : 'Salvar domínio' }}
                        </button>
                    </form>
                    <p x-show="shown" x-cloak x-transition class="-mt-2 px-5 pb-4 text-sm font-medium text-emerald-700">Salvo!</p>
                </section>

                @if ($hasDomain)
                    @if ($verified)
                        <section class="{{ $card }} p-5">
                            <div class="flex items-start gap-3">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-emerald-600 ring-1 ring-emerald-200">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>
                                </span>
                                <div>
                                    <p class="text-[15px] font-semibold text-emerald-800">DNS verificado</p>
                                    <p class="text-xs text-slate-500">Desde {{ $verifiedAt }}.</p>
                                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Agora é com a gente: liberamos o domínio no servidor e emitimos o certificado de segurança (o cadeado). Avisamos quando <b>{{ $tenant->custom_domain }}</b> estiver 100% no ar.</p>
                                </div>
                            </div>
                        </section>
                    @else
                        <section class="{{ $card }}" x-data="{ copied: false }">
                            <div class="border-b border-neutral-100 px-5 py-4">
                                <h2 class="text-[15px] font-semibold">2. Aponte o DNS</h2>
                                <p class="text-xs text-slate-500 mt-0.5">No site onde você comprou <b>{{ $tenant->custom_domain }}</b> (Registro.br, Hostinger, GoDaddy...), crie este registro:</p>
                            </div>
                            <div class="p-5">
                                <div class="overflow-hidden rounded-xl ring-1 ring-neutral-200">
                                    <div class="grid grid-cols-[70px_80px_1fr] bg-neutral-50 px-4 py-2 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                        <span>Tipo</span><span>Nome</span><span>Valor</span>
                                    </div>
                                    <div class="grid grid-cols-[70px_80px_1fr] items-center px-4 py-3 font-mono text-sm">
                                        <span class="font-semibold">A</span>
                                        <span>@</span>
                                        <span class="flex items-center justify-between gap-2">
                                            <span>{{ $serverIp }}</span>
                                            <button type="button" @click="navigator.clipboard.writeText(@js($serverIp)); copied = true; setTimeout(() => copied = false, 1500)" class="rounded-lg px-2.5 py-1 font-sans text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-50" x-text="copied ? 'Copiado!' : 'Copiar'"></button>
                                        </span>
                                    </div>
                                </div>
                                <p class="mt-3 text-xs text-slate-500">Depois de criado, o DNS pode levar de alguns minutos a algumas horas pra valer.</p>

                                @if ($verificationError)
                                    <p class="mt-4 rounded-xl bg-amber-50 px-3.5 py-2.5 text-xs text-amber-800 ring-1 ring-amber-200">{{ $verificationError }}</p>
                                @endif

                                <button type="button" wire:click="verificar" wire:loading.attr="disabled" wire:target="verificar"
                                        class="mt-4 w-full rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-60 sm:w-auto" style="background-color: #0d7a5f;">
                                    <span wire:loading.remove wire:target="verificar">Verificar agora</span>
                                    <span wire:loading wire:target="verificar">Verificando...</span>
                                </button>
                            </div>
                        </section>
                    @endif

                    <button type="button" wire:click="remover" wire:confirm="Remover esse domínio? Você volta a usar {{ $current }}."
                            class="px-1 text-xs font-semibold text-red-600 hover:text-red-700">Remover domínio</button>
                @endif
            @endif
        </div>

        <aside class="space-y-4">
            @include('livewire.admin.settings._tip', ['title' => 'Dúvidas comuns', 'items' => [
                'Ainda não tem domínio? Dá pra comprar um <b>.com.br</b> no <b>Registro.br</b> por cerca de R$ 40 por ano.',
                'No campo <b>Nome</b> use <b>@</b> pro endereço sem www. Se quiser o www também, crie outro registro A com nome <b>www</b>.',
                'O link antigo continua funcionando: quem já tem salvo não se perde.',
            ]])
        </aside>
    </div>
</div>
