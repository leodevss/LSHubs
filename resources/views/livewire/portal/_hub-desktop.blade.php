{{--
    Hub no computador: uma landing page da loja (o celular continua com o _hub-luxe).
    Barra de navegação, abertura com o Léo, faixa de informações, produtos, serviços,
    trabalhos, nossa história, avaliações, chamada final e rodapé.
    O Léo e as avaliações são os MESMOS componentes do celular (uma instância só):
    o hub.blade.php move cada um pro slot [data-hub-slot-desktop] daqui quando a tela é larga.
--}}
@php
    $fg = $theme['foreground'];
    $btn = $theme['button'];
    $bg = $theme['background'];
    $btnText = $theme['text'];
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $soft = "color-mix(in srgb, {$fg} 62%, transparent)";
    $card = "background-color: color-mix(in srgb, {$fg} 4%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 9%, transparent);";
    $pill = "background-color: color-mix(in srgb, {$fg} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 11%, transparent);";
    $band = "background-color: color-mix(in srgb, {$btn} 6%, {$bg});";
    $whatsapp = preg_replace('/\D/', '', (string) $tenant->whatsapp_sender_number);
    $instagramIsPrimary = $tenant->usesInstagramAsPrimaryName();
    $displayName = $instagramIsPrimary ? '@'.$tenant->instagram_handle : $tenant->name;
    $mapsUrl = $tenant->mapsUrl();
    $cover = $tenant->hubCoverUrl();
    $money = fn ($v) => 'R$ '.number_format((float) $v, 2, ',', '.');
    $showPrices = (bool) $tenant->catalog_show_prices;
    $hasScheduling = $tenant->hasModule('scheduling');
    $hasCatalog = $tenant->hasModule('catalog');

    // Ação principal da abertura: o que a loja mais vende
    $primary = match (true) {
        $hasScheduling => ['label' => 'Agendar horário', 'url' => $schedulingUrl, 'icon' => 'calendar'],
        $hasCatalog => ['label' => 'Ver produtos', 'url' => $catalogUrl, 'icon' => 'bag'],
        default => null,
    };

    $nav = array_values(array_filter([
        $featuredProducts->isNotEmpty() ? ['#produtos', 'Produtos'] : null,
        $featuredServices->isNotEmpty() ? ['#servicos', 'Serviços'] : null,
        $featuredWork->isNotEmpty() ? ['#trabalhos', 'Trabalhos'] : null,
        ['#sobre', 'Sobre'],
        $tenant->reviews_enabled ? ['#avaliacoes', 'Avaliações'] : null,
    ]));

    $shortcuts = $links->map(fn ($link) => match ($link->type) {
        'client_area' => ['label' => $link->label ?: 'Área do cliente', 'url' => $clientAreaUrl, 'external' => false],
        'scheduling' => ['label' => $link->label ?: 'Agendar', 'url' => $schedulingUrl, 'external' => false],
        'catalog' => ['label' => $link->label ?: 'Catálogo', 'url' => $catalogUrl, 'external' => false],
        'portfolio' => ['label' => $link->label ?: 'Trabalhos', 'url' => $portfolioUrl, 'external' => false],
        'custom' => ['label' => $link->label ?: 'Link', 'url' => $link->url, 'external' => true],
        default => null,
    })->filter()->values();

    $year = now()->year;
@endphp

<div class="pb-6" x-data="{ copied: false, share() {
        const data = { title: @js($tenant->name), url: window.location.href };
        if (navigator.share) { navigator.share(data).catch(() => {}); return; }
        navigator.clipboard?.writeText(data.url); this.copied = true; setTimeout(() => this.copied = false, 2000);
     } }">

    {{-- ===== Barra de navegação ===== --}}
    <header class="sticky top-3 z-30 mb-8 flex items-center gap-6 rounded-full px-3 py-2.5 backdrop-blur-xl"
            style="background-color: color-mix(in srgb, {{ $bg }} 82%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {{ $fg }} 10%, transparent), 0 10px 30px -18px rgba(0,0,0,.35);">
        <a href="#topo" class="flex min-w-0 items-center gap-3 pl-1">
            @if ($tenant->logoUrl())
                <img src="{{ $tenant->logoUrl() }}" alt="" class="h-10 w-10 shrink-0 rounded-full bg-white object-cover">
            @else
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-lg font-black" style="{{ $display }} background-color: {{ $btn }}; color: {{ $btnText }};">{{ mb_substr($tenant->name, 0, 1) }}</span>
            @endif
            <span class="truncate text-[16px] font-extrabold" style="{{ $display }}">{{ $displayName }}</span>
        </a>
        <nav class="ml-auto flex items-center gap-1" aria-label="Seções">
            @foreach ($nav as [$href, $label])
                <a href="{{ $href }}" class="rounded-full px-3.5 py-2 text-[14px] font-semibold transition hover:[background-color:color-mix(in_srgb,currentColor_8%,transparent)]" style="color: {{ $soft }};">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="flex shrink-0 items-center gap-2">
            <a href="{{ $clientAreaUrl }}" class="rounded-full px-4 py-2.5 text-[14px] font-bold transition hover:brightness-105" style="{{ $pill }}">Área do cliente</a>
            @if ($whatsapp)
                <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-[#25D366] px-4 py-2.5 text-[14px] font-bold text-white transition hover:brightness-105">
                    @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-4 w-4'])
                    WhatsApp
                </a>
            @endif
        </div>
    </header>

    {{-- ===== Abertura: a capa vira o fundo, texto branco por cima, Léo num cartão flutuante ===== --}}
    <section id="topo" class="relative scroll-mt-28 overflow-hidden rounded-[40px]" style="min-height: 560px;">
        @if ($cover)
            <img src="{{ $cover }}" alt="" class="absolute inset-0 h-full w-full object-cover">
            <div class="absolute inset-0" style="background: linear-gradient(100deg, rgba(5,10,20,.86) 0%, rgba(5,10,20,.68) 42%, rgba(5,10,20,.30) 75%, rgba(5,10,20,.15) 100%);"></div>
        @else
            <div class="absolute inset-0" style="background:
                radial-gradient(70% 90% at 85% 10%, color-mix(in srgb, {{ $btn }} 55%, transparent) 0%, transparent 60%),
                linear-gradient(120deg, color-mix(in srgb, {{ $btn }} 55%, #050a14) 0%, color-mix(in srgb, {{ $btn }} 25%, #050a14) 100%);"></div>
        @endif

        <div class="relative grid min-h-[560px] grid-cols-[minmax(0,1.15fr)_minmax(360px,0.85fr)] items-center gap-10 px-12 py-14 xl:gap-16 xl:px-16">
            <div class="min-w-0 text-white">
                <div class="flex items-center gap-3">
                    @if ($tenant->logoUrl())
                        <img src="{{ $tenant->logoUrl() }}" alt="" class="h-14 w-14 rounded-2xl bg-white object-cover shadow-lg">
                    @endif
                    @if ($tenant->hub_tagline)
                        <span class="rounded-full bg-white/12 px-3.5 py-1.5 text-[12px] font-bold uppercase tracking-[0.12em] text-white/90 ring-1 ring-white/20 backdrop-blur">{{ $tenant->hub_tagline }}</span>
                    @endif
                </div>
                <h1 class="mt-6 text-[54px] font-extrabold leading-[1.03] tracking-tight text-balance drop-shadow-sm xl:text-[64px]" style="{{ $display }}">{{ $displayName }}</h1>
                @if ($instagramIsPrimary && ! $tenant->hidesStoreNameForInstagram())
                    <p class="mt-2 text-[16px] font-semibold text-white/70">{{ $tenant->name }}</p>
                @endif
                @if ($tenant->hub_specialties)
                    <p class="mt-5 max-w-xl text-[19px] font-medium leading-relaxed text-white/80">{{ $tenant->hub_specialties }}</p>
                @endif

                <div class="mt-9 flex flex-wrap items-center gap-3">
                    @if ($primary)
                        <a href="{{ $primary['url'] }}" class="inline-flex items-center gap-2.5 rounded-full bg-white px-7 py-4 text-[16px] font-extrabold shadow-xl shadow-black/20 transition hover:-translate-y-0.5" style="color: #0b1220;">
                            @include('livewire.portal._lux-icon', ['i' => $primary['icon'], 'c' => 'h-5 w-5'])
                            {{ $primary['label'] }}
                        </a>
                    @endif
                    @if ($whatsapp)
                        <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2.5 rounded-full bg-[#25D366] px-7 py-4 text-[16px] font-extrabold text-white shadow-xl shadow-black/20 transition hover:-translate-y-0.5">
                            @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-5 w-5'])
                            Chamar no WhatsApp
                        </a>
                    @endif
                    @if ($tenant->websiteHost())
                        <a href="{{ $tenant->website_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2.5 rounded-full bg-white/10 px-7 py-4 text-[16px] font-extrabold text-white ring-1 ring-white/25 backdrop-blur transition hover:-translate-y-0.5 hover:bg-white/15">
                            @include('livewire.portal._lux-icon', ['i' => 'globe', 'c' => 'h-5 w-5'])
                            {{ $tenant->websiteHost() }}
                        </a>
                    @endif
                </div>

                <div class="mt-9 flex flex-wrap items-center gap-x-6 gap-y-2 text-[14px] font-semibold text-white/80">
                    @if ($openNow !== null)
                        <span class="inline-flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full {{ $openNow ? 'bg-emerald-400 animate-pulse' : 'bg-red-400' }}"></span>
                            {{ $openNow ? 'Aberto agora' : 'Fechado agora' }}
                        </span>
                    @endif
                    @if ($tenant->hub_city)
                        <span class="inline-flex items-center gap-2">@include('livewire.portal._lux-icon', ['i' => 'pin', 'c' => 'h-4 w-4']) {{ $tenant->hub_city }}</span>
                    @endif
                    @if ($rating)
                        <a href="#avaliacoes" class="inline-flex items-center gap-2 hover:text-white">
                            <span class="text-[#f5b301]">★</span> {{ number_format($rating['avg'], 1, ',', '') }} · {{ $rating['count'] }} {{ $rating['count'] === 1 ? 'avaliação' : 'avaliações' }}
                        </a>
                    @endif
                </div>
            </div>

            {{-- Léo: cartão flutuante (o componente vem do slot) --}}
            <div class="min-w-0 rounded-[30px] p-6 shadow-2xl shadow-black/30" style="background-color: {{ $bg }}; color: {{ $fg }};">
                <div class="mb-4 flex items-center gap-3">
                    <span class="relative shrink-0">
                        <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-12 w-12 rounded-full">
                        <span class="absolute bottom-0 right-0 h-3 w-3 rounded-full bg-emerald-500" style="box-shadow: 0 0 0 2px {{ $bg }};"></span>
                    </span>
                    <div class="min-w-0">
                        <p class="text-[17px] font-extrabold leading-tight" style="{{ $display }}">Fale com o Léo</p>
                        <p class="text-[13px] font-medium" style="color: {{ $soft }};">Nosso assistente responde na hora, a qualquer momento.</p>
                    </div>
                </div>
                <div data-hub-slot-desktop="leo"></div>
            </div>
        </div>
    </section>

    {{-- ===== Faixa de informações (até 4 cartões, colunas conforme quantos a loja tem) ===== --}}
    @php
        $infos = array_slice(array_values(array_filter([
            $openingHours ? ['clock', 'Horário', $openNow === null ? $openingHours : ($openNow ? 'Aberto agora' : 'Fechado agora'), $openingHours] : null,
            ($tenant->hub_city || $mapsUrl) ? ['pin', 'Onde estamos', $tenant->hub_city ?: 'Ver no mapa', $mapsUrl ? 'Abrir no mapa' : null, $mapsUrl] : null,
            $whatsapp ? ['whatsapp', 'Atendimento', 'Pelo WhatsApp', 'Resposta rápida', 'https://wa.me/'.$whatsapp] : null,
            $tenant->websiteHost() ? ['globe', 'Nosso site', $tenant->websiteHost(), 'Acesse e conheça', $tenant->website_url] : null,
            $tenant->instagram_handle ? ['instagram', 'Instagram', '@'.$tenant->instagram_handle, 'Siga a gente', 'https://instagram.com/'.$tenant->instagram_handle] : null,
            $rating ? ['star', 'Avaliações', number_format($rating['avg'], 1, ',', '').' de 5', $rating['count'].' '.($rating['count'] === 1 ? 'cliente avaliou' : 'clientes avaliaram'), '#avaliacoes'] : null,
        ])), 0, 4);
        $infoCols = [1 => 'grid-cols-1', 2 => 'grid-cols-2', 3 => 'grid-cols-3', 4 => 'grid-cols-4'][max(1, count($infos))];
    @endphp
    @if ($infos)
    <section class="mt-8 grid {{ $infoCols }} gap-4">
        @foreach ($infos as $info)
                <a @if (! empty($info[4])) href="{{ $info[4] }}" @if (str_starts_with($info[4], 'http')) target="_blank" rel="noopener" @endif @endif
                   class="flex items-center gap-4 rounded-[24px] p-5 transition {{ ! empty($info[4]) ? 'hover:-translate-y-0.5' : '' }}" style="{{ $card }}">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl" style="background-color: color-mix(in srgb, {{ $btn }} 13%, transparent); color: {{ $btn }};">
                        @include('livewire.portal._lux-icon', ['i' => $info[0], 'c' => 'h-5 w-5'])
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[12px] font-bold uppercase tracking-[0.1em]" style="color: {{ $soft }};">{{ $info[1] }}</span>
                        <span class="mt-0.5 block truncate text-[15px] font-extrabold">{{ $info[2] }}</span>
                        @if (! empty($info[3]) && $info[3] !== $info[2])
                            <span class="block truncate text-[12.5px] font-medium" style="color: {{ $soft }};">{{ $info[3] }}</span>
                        @endif
                    </span>
                </a>
        @endforeach
    </section>
    @endif

    {{-- ===== Produtos ===== --}}
    @if ($featuredProducts->isNotEmpty())
        <section id="produtos" class="mt-24 scroll-mt-28">
            <div class="mb-8 flex items-end justify-between gap-6">
                <div>
                    <p class="text-[12.5px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Catálogo</p>
                    <h2 class="mt-2 text-[38px] font-extrabold leading-tight" style="{{ $display }}">Nossos produtos</h2>
                </div>
                <a href="{{ $catalogUrl }}" class="inline-flex shrink-0 items-center gap-2 rounded-full px-5 py-3 text-[14px] font-bold transition hover:brightness-105" style="{{ $pill }}">Ver catálogo completo →</a>
            </div>
            <div class="grid grid-cols-4 gap-5">
                @foreach ($featuredProducts as $product)
                    <a href="{{ $catalogUrl }}?produto={{ $product->id }}" class="group overflow-hidden rounded-[26px] transition hover:-translate-y-1" style="{{ $card }}">
                        <div class="aspect-square overflow-hidden" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                            @if ($product->photoThumbUrl())
                                <img src="{{ $product->photoThumbUrl() }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full items-center justify-center opacity-30">@include('livewire.portal._lux-icon', ['i' => 'bag', 'c' => 'h-12 w-12'])</div>
                            @endif
                        </div>
                        <div class="p-4">
                            <p class="line-clamp-2 min-h-[2.6em] text-[15px] font-bold leading-snug">{{ $product->name }}</p>
                            <div class="mt-2 flex items-center justify-between gap-2">
                                @if ($showPrices && ! $product->hide_price && $product->price !== null)
                                    <span class="text-[17px] font-extrabold" style="color: {{ $btn }};">{{ $money($product->price) }}</span>
                                @else
                                    <span class="text-[13px] font-semibold" style="color: {{ $soft }};">Consulte o valor</span>
                                @endif
                                <span class="text-[13px] font-bold opacity-0 transition group-hover:opacity-100" style="color: {{ $btn }};">Ver →</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Serviços ===== --}}
    @if ($featuredServices->isNotEmpty())
        <section id="servicos" class="mt-24 scroll-mt-28 rounded-[40px] px-12 py-14" style="{{ $band }}">
            <div class="mb-8 flex items-end justify-between gap-6">
                <div>
                    <p class="text-[12.5px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Agenda online</p>
                    <h2 class="mt-2 text-[38px] font-extrabold leading-tight" style="{{ $display }}">Serviços</h2>
                    <p class="mt-2 text-[16px] font-medium" style="color: {{ $soft }};">Escolha o serviço e marque o horário em menos de 1 minuto.</p>
                </div>
                <a href="{{ $schedulingUrl }}" class="inline-flex shrink-0 items-center gap-2 rounded-full px-6 py-3.5 text-[15px] font-extrabold transition hover:brightness-110" style="background-color: {{ $btn }}; color: {{ $btnText }};">Ver horários livres →</a>
            </div>
            <div class="grid gap-4 {{ $featuredServices->count() > 1 ? 'grid-cols-2' : 'grid-cols-1' }} {{ $featuredServices->count() > 2 ? 'xl:grid-cols-3' : '' }}">
                @foreach ($featuredServices as $service)
                    <div class="flex flex-col rounded-[26px] p-6" style="background-color: {{ $bg }}; box-shadow: 0 16px 40px -28px rgba(0,0,0,.35), inset 0 0 0 1px color-mix(in srgb, {{ $fg }} 8%, transparent);">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl" style="background-color: color-mix(in srgb, {{ $btn }} 13%, transparent); color: {{ $btn }};">
                            @include('livewire.portal._lux-icon', ['i' => 'calendar', 'c' => 'h-5 w-5'])
                        </span>
                        <p class="mt-4 text-[18px] font-extrabold leading-snug">{{ $service->name }}</p>
                        @if ($service->description)
                            <p class="mt-1.5 line-clamp-2 text-[14px] font-medium" style="color: {{ $soft }};">{{ $service->description }}</p>
                        @endif
                        <div class="mt-auto flex items-center justify-between gap-3 pt-5">
                            <span class="text-[14px] font-semibold" style="color: {{ $soft }};">
                                {{ $service->duration_minutes }} min
                                @if ($service->price !== null && (float) $service->price > 0)
                                    · <span class="font-extrabold" style="color: {{ $fg }};">{{ $money($service->price) }}</span>
                                @endif
                            </span>
                            <a href="{{ $schedulingUrl }}?service={{ $service->id }}" class="rounded-full px-5 py-2.5 text-[14px] font-extrabold transition hover:brightness-110" style="background-color: {{ $btn }}; color: {{ $btnText }};">Agendar</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Trabalhos ===== --}}
    @if ($featuredWork->isNotEmpty())
        <section id="trabalhos" class="mt-24 scroll-mt-28">
            <div class="mb-8 flex items-end justify-between gap-6">
                <div>
                    <p class="text-[12.5px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Portfólio</p>
                    <h2 class="mt-2 text-[38px] font-extrabold leading-tight" style="{{ $display }}">Trabalhos que fizemos</h2>
                </div>
                <a href="{{ $portfolioUrl }}" class="inline-flex shrink-0 items-center gap-2 rounded-full px-5 py-3 text-[14px] font-bold transition hover:brightness-105" style="{{ $pill }}">Ver todos →</a>
            </div>
            <div class="grid grid-cols-3 gap-5">
                @foreach ($featuredWork as $work)
                    <a href="{{ $portfolioUrl }}?ver={{ $work->id }}" class="group overflow-hidden rounded-[26px] transition hover:-translate-y-1" style="{{ $card }}">
                        <div class="aspect-[4/3] overflow-hidden" style="background-color: color-mix(in srgb, {{ $fg }} 6%, transparent);">
                            <img src="{{ $work->photoThumbUrl() ?? $work->photoUrl() }}" alt="{{ $work->title }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        </div>
                        <p class="line-clamp-2 p-5 text-[16px] font-bold leading-snug">{{ $work->title }}</p>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ===== Sobre ===== --}}
    <section id="sobre" class="mt-24 grid scroll-mt-28 grid-cols-[minmax(0,1.3fr)_minmax(0,1fr)] gap-10">
        <div>
            <p class="text-[12.5px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Sobre nós</p>
            <h2 class="mt-2 text-[38px] font-extrabold leading-tight" style="{{ $display }}">Nossa história</h2>
            @if ($tenant->hub_about)
                <p class="mt-6 whitespace-pre-line text-[18px] font-medium leading-[1.75]" style="color: {{ $soft }};">{{ trim($tenant->hub_about) }}</p>
            @else
                <p class="mt-6 text-[18px] font-medium leading-[1.75]" style="color: {{ $soft }};">{{ $tenant->hub_specialties ?: 'Fale com a gente: vai ser um prazer te atender.' }}</p>
            @endif
        </div>
        <div class="space-y-3 self-start rounded-[30px] p-7" style="{{ $card }}">
            <p class="text-[13px] font-extrabold uppercase tracking-[0.14em]" style="color: {{ $btn }};">Fale com a gente</p>
            @if ($openingHours)
                <div class="flex gap-3 pt-2">
                    <span class="mt-0.5" style="color: {{ $btn }};">@include('livewire.portal._lux-icon', ['i' => 'clock', 'c' => 'h-5 w-5'])</span>
                    <span><span class="block text-[14px] font-extrabold">Horário</span><span class="block text-[14px] font-medium" style="color: {{ $soft }};">{{ str_replace('; ', ' · ', $openingHours) }}</span></span>
                </div>
            @endif
            @if ($tenant->hub_city || $mapsUrl)
                <div class="flex gap-3 pt-2">
                    <span class="mt-0.5" style="color: {{ $btn }};">@include('livewire.portal._lux-icon', ['i' => 'pin', 'c' => 'h-5 w-5'])</span>
                    <span>
                        <span class="block text-[14px] font-extrabold">{{ $tenant->hub_city ?: 'Endereço' }}</span>
                        @if ($mapsUrl)
                            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="text-[14px] font-bold" style="color: {{ $btn }};">Ver no mapa</a>
                        @endif
                    </span>
                </div>
            @endif
            <div class="flex flex-wrap gap-2 pt-4">
                @if ($whatsapp)
                    <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-[#25D366] px-4 py-2.5 text-[14px] font-bold text-white transition hover:brightness-105">
                        @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-4 w-4'])
                        WhatsApp
                    </a>
                @endif
                @if ($tenant->websiteHost())
                    <a href="{{ $tenant->website_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full px-4 py-2.5 text-[14px] font-bold transition hover:brightness-105" style="{{ $pill }}">
                        @include('livewire.portal._lux-icon', ['i' => 'globe', 'c' => 'h-4 w-4'])
                        {{ $tenant->websiteHost() }}
                    </a>
                @endif
                @if ($tenant->instagram_handle)
                    <a href="https://instagram.com/{{ $tenant->instagram_handle }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full px-4 py-2.5 text-[14px] font-bold transition hover:brightness-105" style="{{ $pill }}">
                        @include('livewire.portal._lux-icon', ['i' => 'instagram', 'c' => 'h-4 w-4'])
                        Instagram
                    </a>
                @endif
                <button type="button" @click="share()" class="inline-flex items-center gap-2 rounded-full px-4 py-2.5 text-[14px] font-bold transition hover:brightness-105" style="{{ $pill }}">
                    @include('livewire.portal._lux-icon', ['i' => 'share', 'c' => 'h-4 w-4'])
                    <span x-text="copied ? 'Link copiado!' : 'Compartilhar'">Compartilhar</span>
                </button>
            </div>
        </div>
    </section>

    {{-- ===== Avaliações (o componente vem do slot) ===== --}}
    @if ($tenant->reviews_enabled)
        <section id="avaliacoes" class="mt-24 scroll-mt-28">
            <p class="text-[12.5px] font-extrabold uppercase tracking-[0.16em]" style="color: {{ $btn }};">Avaliações</p>
            <h2 class="mt-2 text-[38px] font-extrabold leading-tight" style="{{ $display }}">O que dizem da gente</h2>
            <div class="mt-6 max-w-3xl" data-hub-slot-desktop="reviews"></div>
        </section>
    @endif

    {{-- ===== Chamada final ===== --}}
    @if ($primary || $whatsapp)
        <section class="mt-24 flex items-center justify-between gap-8 rounded-[40px] px-12 py-12" style="background: linear-gradient(120deg, {{ $btn }}, color-mix(in srgb, {{ $btn }} 70%, #000)); color: {{ $btnText }};">
            <div>
                <h2 class="text-[34px] font-extrabold leading-tight" style="{{ $display }}">Vamos conversar?</h2>
                <p class="mt-2 text-[17px] font-medium opacity-85">{{ $hasScheduling ? 'Marque seu horário agora ou chame a gente no WhatsApp.' : 'Chame a gente no WhatsApp: a gente responde rapidinho.' }}</p>
            </div>
            <div class="flex shrink-0 flex-wrap gap-3">
                @if ($primary)
                    <a href="{{ $primary['url'] }}" class="rounded-full px-7 py-4 text-[16px] font-extrabold transition hover:brightness-95" style="background-color: {{ $btnText }}; color: {{ $btn }};">{{ $primary['label'] }}</a>
                @endif
                @if ($whatsapp)
                    <a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full bg-[#25D366] px-7 py-4 text-[16px] font-extrabold text-white transition hover:brightness-105">
                        @include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-5 w-5'])
                        WhatsApp
                    </a>
                @endif
            </div>
        </section>
    @endif

    {{-- ===== Rodapé ===== --}}
    <footer class="mt-16 flex items-start justify-between gap-8 border-t pt-10" style="border-color: color-mix(in srgb, {{ $fg }} 10%, transparent);">
        <div class="flex items-center gap-3">
            @if ($tenant->logoUrl())
                <img src="{{ $tenant->logoUrl() }}" alt="" class="h-12 w-12 rounded-full bg-white object-cover">
            @endif
            <div>
                <p class="text-[16px] font-extrabold" style="{{ $display }}">{{ $tenant->name }}</p>
                <p class="text-[13px] font-medium" style="color: {{ $soft }};">© {{ $year }} · Todos os direitos reservados</p>
            </div>
        </div>
        @if ($shortcuts->isNotEmpty())
            <nav class="flex flex-wrap justify-end gap-x-6 gap-y-2" aria-label="Links">
                @foreach ($shortcuts as $shortcut)
                    <a href="{{ $shortcut['url'] }}" @if ($shortcut['external']) target="_blank" rel="noopener" @endif class="text-[14px] font-semibold transition hover:opacity-100" style="color: {{ $soft }};">{{ $shortcut['label'] }}</a>
                @endforeach
            </nav>
        @endif
    </footer>
    @if ($tenant->plan_tier !== 'premium')
        @include('livewire.portal._made-with', ['fg' => $fg, 'class' => 'mt-8'])
    @endif
</div>
