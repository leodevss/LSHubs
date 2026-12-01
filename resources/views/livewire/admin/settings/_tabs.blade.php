{{-- Abas das Configurações: fica no topo de cada tela da área pra pular de uma pra outra sem voltar no menu. --}}
@php
    $settingsTenant = \App\Support\TenantContext::current();
    $settingsTabs = array_values(array_filter([
        ['admin.settings.index', 'Visão geral', 'cog'],
        ['admin.whatsapp.edit', 'WhatsApp', 'whatsapp'],
        $settingsTenant?->hasModule('invoicing') ? ['admin.asaas.edit', 'Asaas', 'coin'] : null,
        ['admin.hub-settings.edit', 'Hub Digital', 'link'],
        ['admin.domain.edit', 'Domínio', 'globe'],
        ['admin.modules.edit', 'Módulos', 'toggle'],
        ['admin.referrals.index', 'Indique', 'gift'],
        ['admin.profile.edit', 'Minha conta', 'user-circle'],
    ]));
@endphp
<div class="-mx-4 mb-6 sm:mx-0" x-data x-init="$nextTick(() => $el.querySelector('[aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' }))">
    <nav class="flex gap-1.5 overflow-x-auto px-4 pb-1 sm:px-0 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" aria-label="Configurações">
        @foreach ($settingsTabs as [$tabRoute, $tabLabel, $tabIcon])
            @if (request()->routeIs($tabRoute))
                <a href="{{ route($tabRoute) }}" aria-current="page" class="flex shrink-0 items-center gap-2 rounded-full px-3.5 py-2 text-[13px] font-semibold text-white shadow-sm" style="background-color: #0d7a5f;">
                    @include('livewire.admin.settings._icon', ['name' => $tabIcon, 'class' => 'h-4 w-4'])
                    {{ $tabLabel }}
                </a>
            @else
                <a href="{{ route($tabRoute) }}" class="flex shrink-0 items-center gap-2 rounded-full bg-white px-3.5 py-2 text-[13px] font-semibold text-neutral-600 ring-1 ring-neutral-200 transition hover:text-neutral-900 hover:ring-neutral-300">
                    <span class="text-neutral-400">@include('livewire.admin.settings._icon', ['name' => $tabIcon, 'class' => 'h-4 w-4'])</span>
                    {{ $tabLabel }}
                </a>
            @endif
        @endforeach
    </nav>
</div>
