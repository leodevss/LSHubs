@php
    $onKeys = collect($this->enabled)->filter()->keys()->all();
    $count = count($onKeys);
    $tier = $count === 0 ? 0 : ($count === 1 ? 1 : 2);
    $tiers = [
        ['Hub Simples', config('modules.hub_simple_price'), 'Só a página com seus links'],
        ['Hub Essencial', config('modules.hub_essential_price'), '1 módulo'],
        ['Hub Completo', config('modules.base_price'), '2 ou mais, todos inclusos'],
    ];
    $moduleIcons = [
        'invoicing' => 'M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z',
        'service_orders' => 'M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437 1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008Z',
        'contract' => 'M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z',
        'scheduling' => 'M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5',
        'catalog' => 'M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z',
    ];
@endphp
<div>
    @include('livewire.admin.settings._tabs')

    @include('livewire.admin.settings._header', [
        'icon' => 'toggle',
        'title' => 'Módulos',
        'subtitle' => 'Escolha o que aparece na área do seu cliente. Pode mudar quando quiser.',
        'status' => [\App\Models\Tenant::planNameFor($onKeys), 'info'],
    ])

    <form wire:submit="save" class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px]">
        <div class="min-w-0 space-y-3">
            @foreach ($this->moduleCatalog() as $key => $module)
                @php
                    $on = (bool) ($enabled[$key] ?? false);
                @endphp
                <div @class(['rounded-2xl bg-white ring-1 transition', 'ring-emerald-300 shadow-sm shadow-emerald-100' => $on, 'ring-neutral-200' => ! $on])>
                    <label class="flex cursor-pointer items-center gap-4 p-4 sm:p-5">
                        <span @class(['flex h-11 w-11 shrink-0 items-center justify-center rounded-xl transition', 'text-white' => $on, 'bg-neutral-100 text-neutral-400' => ! $on])
                              @if ($on) style="background-color: #0d7a5f;" @endif>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $moduleIcons[$key] ?? $moduleIcons['contract'] }}" /></svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[15px] font-semibold">{{ $module['label'] }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">{{ $module['description'] }}</span>
                        </span>
                        <input type="checkbox" wire:model.live="enabled.{{ $key }}" class="peer sr-only">
                        @include('livewire.admin.settings._switch')
                    </label>

                    @if ($key === 'catalog' && $on)
                        <div class="grid gap-2 border-t border-neutral-100 p-4 sm:grid-cols-2 sm:p-5">
                            <label @class(['flex cursor-pointer items-start gap-2.5 rounded-xl px-3.5 py-3 ring-1', 'bg-emerald-50/60 ring-emerald-300' => $catalogShowPrices, 'ring-neutral-200' => ! $catalogShowPrices])>
                                <input type="radio" wire:model.live.boolean="catalogShowPrices" value="1" class="mt-0.5 shrink-0">
                                <span>
                                    <span class="block text-sm font-semibold">Com valores e pedidos</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">Cliente vê preço, monta carrinho, escolhe entrega/retirada e paga. Ativa Pedidos e Entrega no menu.</span>
                                </span>
                            </label>
                            <label @class(['flex cursor-pointer items-start gap-2.5 rounded-xl px-3.5 py-3 ring-1', 'bg-emerald-50/60 ring-emerald-300' => ! $catalogShowPrices, 'ring-neutral-200' => $catalogShowPrices])>
                                <input type="radio" wire:model.live.boolean="catalogShowPrices" value="0" class="mt-0.5 shrink-0">
                                <span>
                                    <span class="block text-sm font-semibold">Catálogo simples, sem valores</span>
                                    <span class="mt-0.5 block text-xs text-slate-500">Só mostra fotos e descrição dos produtos; cliente fala com você pelo WhatsApp. Sem carrinho, sem Pedidos, sem Entrega.</span>
                                </span>
                            </label>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        {{-- Resumo do plano --}}
        <aside class="lg:sticky lg:top-6 lg:self-start">
            <div class="overflow-hidden rounded-2xl bg-white ring-1 ring-neutral-200">
                <div class="p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Seu plano</p>
                    <p class="mt-1 text-lg font-semibold">Plano {{ $tiers[$tier][0] }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight">R$ {{ number_format($this->totalPrice(), 2, ',', '.') }}<span class="text-sm font-normal text-slate-500">/mês</span></p>
                    <p class="mt-1 text-xs text-slate-500">{{ $count === 0 ? 'Nenhum módulo ligado' : ($count === 1 ? '1 módulo · ligue mais um pra ter tudo no Completo' : $count.' módulos, todos inclusos') }}</p>
                </div>
                <div class="space-y-1.5 border-t border-neutral-100 bg-neutral-50/60 p-3">
                    @foreach ($tiers as $i => [$tierName, $tierPrice, $tierDesc])
                        <div @class(['flex items-center justify-between gap-2 rounded-xl px-3 py-2', 'bg-white ring-1 ring-emerald-300' => $i === $tier])>
                            <span class="min-w-0">
                                <span @class(['block text-[13px] font-semibold', 'text-neutral-900' => $i === $tier, 'text-neutral-500' => $i !== $tier])>{{ $tierName }}</span>
                                <span class="block truncate text-[11px] text-slate-400">{{ $tierDesc }}</span>
                            </span>
                            <span @class(['shrink-0 text-[13px] font-semibold', 'text-emerald-700' => $i === $tier, 'text-neutral-400' => $i !== $tier])>R$ {{ number_format($tierPrice, 2, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="flex items-center gap-3 border-t border-neutral-100 p-4">
                    <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="flex-1 rounded-xl px-5 py-2.5 text-sm font-semibold text-white transition hover:brightness-110 disabled:opacity-50" style="background-color: #0d7a5f;">
                        <span wire:loading.remove wire:target="save">Salvar</span>
                        <span wire:loading wire:target="save">Salvando...</span>
                    </button>
                    <span x-data="{ shown: false }" x-on:saved.window="shown = true; setTimeout(() => shown = false, 2000)" x-show="shown" x-cloak class="text-sm font-medium text-emerald-700">Salvo!</span>
                </div>
            </div>
            <p class="mt-3 px-1 text-xs text-slate-500">No anual você paga 10 meses e leva 12. Dá pra escolher na hora de pagar, em <a href="{{ route('admin.profile.edit') }}" class="font-semibold text-emerald-700 hover:underline">Minha conta</a>.</p>
        </aside>
    </form>
</div>
