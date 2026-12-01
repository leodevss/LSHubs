{{--
    Prévia ao vivo do Hub, dentro de um "celular". Espelha _hub-luxe.blade.php
    (Léo ligado) ou o Hub clássico (Léo desligado), lendo os campos ainda não
    salvos do componente -- muda enquanto o lojista digita.
--}}
@php
    $bg = preg_match('/^#[0-9a-f]{6}$/i', $backgroundColor) ? $backgroundColor : '#0a0a0b';
    $btn = preg_match('/^#[0-9a-f]{6}$/i', $buttonColor) ? $buttonColor : '#f5f5f5';
    $fg = \App\Support\HubTheme::contrastTextColor($bg);
    $btnText = \App\Support\HubTheme::contrastTextColor($btn);
    $isDark = $fg === '#ffffff';
    $display = "font-family: 'Nunito', ui-rounded, system-ui, sans-serif;";
    $glass = "background-color: color-mix(in srgb, {$fg} 6%, transparent); box-shadow: inset 0 0 0 1px color-mix(in srgb, {$fg} 11%, transparent);";
    $handle = ltrim($instagramHandle, '@');
    $instagramIsPrimary = $handle !== '' && $instagramAsPrimaryName;
    $displayName = $instagramIsPrimary ? '@'.$handle : ($tenantName ?: 'Sua empresa');
    $logoSrc = $logo ? $logo->temporaryUrl() : $currentLogoUrl;
    $coverSrc = $cover ? $cover->temporaryUrl() : $currentCoverUrl;
    $enabled = collect($links)->where('enabled', true);
    $hasMaps = $googleMapsUrl !== '' || $deviceLatitude !== null;
    $previewShortcuts = $enabled->reject(fn ($l) => in_array($l['type'], ['address', 'quick_quote'], true))->values();
    $luxMap = ['client_area' => 'user', 'scheduling' => 'calendar', 'catalog' => 'bag'];
@endphp
<div class="mx-auto w-full max-w-[320px] rounded-[2.75rem] bg-neutral-900 p-2.5 shadow-[0_40px_80px_-30px_rgba(15,23,42,0.55)] ring-1 ring-neutral-800">
    <div class="relative h-[600px] overflow-y-auto overflow-x-hidden rounded-[2.2rem]" style="background-color: {{ $bg }}; color: {{ $fg }}; scrollbar-width: none;">
        <div class="pointer-events-none absolute left-1/2 top-2 z-20 h-5 w-20 -translate-x-1/2 rounded-full bg-neutral-900"></div>

        @if ($hubAssistantEnabled)
            {{-- Capa --}}
            <div class="relative h-40 overflow-hidden">
                @if ($coverSrc)
                    <img src="{{ $coverSrc }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                    <div class="absolute inset-0" style="background: linear-gradient(to bottom, rgba(0,0,0,0.30) 0%, transparent 30%, transparent 50%, {{ $bg }} 100%);"></div>
                @else
                    <div class="absolute inset-0" style="background:
                        radial-gradient(65% 70% at 85% 0%, rgba(255,255,255,{{ $isDark ? '0.08' : '0.45' }}) 0%, transparent 60%),
                        radial-gradient(90% 90% at 0% 0%, color-mix(in srgb, {{ $btn }} 45%, transparent) 0%, transparent 65%),
                        linear-gradient(to bottom, color-mix(in srgb, {{ $btn }} 22%, {{ $bg }}) 0%, {{ $bg }} 100%);"></div>
                @endif
            </div>

            <div class="relative -mt-10 px-4">
                <div class="flex items-end gap-2.5">
                    @if ($logoSrc)
                        <img src="{{ $logoSrc }}" alt="" class="h-16 w-16 shrink-0 rounded-full bg-white object-cover"
                             style="box-shadow: 0 0 0 3px {{ $bg }}, 0 0 0 4px color-mix(in srgb, {{ $btn }} 45%, transparent), 0 14px 28px -10px rgba(0,0,0,0.45);">
                    @else
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full text-2xl font-black"
                             style="{{ $display }} background-color: {{ $btn }}; color: {{ $btnText }}; box-shadow: 0 0 0 3px {{ $bg }};">{{ mb_substr($tenantName ?: 'S', 0, 1) }}</div>
                    @endif
                    @if ($hubTagline)
                        <p class="pb-1.5 text-[8.5px] font-extrabold uppercase leading-[1.4] tracking-[0.08em] line-clamp-2" style="color: {{ $btn }};">{{ $hubTagline }}</p>
                    @endif
                </div>

                <h3 class="mt-3 text-[23px] font-extrabold leading-[1.1] tracking-tight" style="{{ $display }}">{{ $displayName }}</h3>
                @if ($instagramIsPrimary && ! $instagramHideStoreName)
                    <p class="mt-0.5 text-[11px] font-medium opacity-60">{{ $tenantName }}</p>
                @endif

                <div class="mt-2 flex items-center gap-2" aria-hidden="true">
                    <span class="h-[1.5px] w-6 rounded-full opacity-30" style="background-color: {{ $fg }};"></span>
                    <span class="h-1 w-1 rotate-45" style="background-color: {{ $btn }};"></span>
                    <span class="h-[1.5px] w-6 rounded-full opacity-30" style="background-color: {{ $fg }};"></span>
                </div>

                @if ($hubSpecialties)
                    <p class="mt-2 text-[11.5px] font-medium opacity-75">{{ $hubSpecialties }}</p>
                @endif

                <div class="mt-3 flex flex-wrap gap-1.5">
                    @if (preg_replace('/\D/', '', $whatsappNumber))
                        <span class="inline-flex items-center gap-1.5 rounded-full py-1 pl-1 pr-2.5 text-[10px] font-bold" style="{{ $glass }}">
                            <span class="flex h-4.5 w-4.5 h-[18px] w-[18px] items-center justify-center rounded-full bg-[#25D366] text-white">@include('livewire.portal._lux-icon', ['i' => 'whatsapp', 'c' => 'h-2.5 w-2.5'])</span>
                            WhatsApp
                        </span>
                    @endif
                    @if ($hubCity || $hasMaps)
                        <span class="inline-flex items-center gap-1.5 rounded-full py-1 pl-1 pr-2.5 text-[10px] font-bold" style="{{ $glass }}">
                            <span class="flex h-[18px] w-[18px] items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">@include('livewire.portal._lux-icon', ['i' => 'pin', 'c' => 'h-2.5 w-2.5'])</span>
                            {{ $hubCity ?: 'Como chegar' }}
                        </span>
                    @endif
                    @if (! $instagramIsPrimary && $handle !== '')
                        <span class="inline-flex items-center gap-1.5 rounded-full py-1 pl-1 pr-2.5 text-[10px] font-bold" style="{{ $glass }}">
                            <span class="flex h-[18px] w-[18px] items-center justify-center rounded-full" style="background-color: color-mix(in srgb, {{ $btn }} 14%, transparent); color: {{ $btn }};">@include('livewire.portal._lux-icon', ['i' => 'instagram', 'c' => 'h-2.5 w-2.5'])</span>
                            Instagram
                        </span>
                    @endif
                </div>
            </div>

            {{-- Barra do Léo --}}
            <div class="mx-3.5 mt-5 flex items-center gap-2 rounded-full p-1.5 pr-2" style="{{ $glass }}">
                <img src="/img/leo/avatar-leo.webp?v=4" alt="" class="h-8 w-8 shrink-0 rounded-full">
                <span class="min-w-0 flex-1 truncate text-[11.5px] font-semibold opacity-60">Como posso ajudar hoje?</span>
                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full" style="background-color: {{ $btn }}; color: {{ $btnText }};">@include('livewire.portal._lux-icon', ['i' => 'arrow', 'c' => 'h-3.5 w-3.5'])</span>
            </div>

            {{-- Atalhos redondos --}}
            <div class="mt-6 flex overflow-hidden">
                @foreach ($previewShortcuts->take(2) as $shortcut)
                    <div class="flex w-1/3 shrink-0 flex-col items-center gap-1.5 px-1 text-center">
                        <span class="flex h-11 w-11 items-center justify-center rounded-full [&_svg]:h-[18px] [&_svg]:w-[18px]" style="{{ $glass }} color: {{ $btn }};">
                            @if (isset($luxMap[$shortcut['type']]))
                                @include('livewire.portal._lux-icon', ['i' => $luxMap[$shortcut['type']]])
                            @else
                                @include('livewire.portal._hub-icon', ['hubIcon' => $shortcut['icon'] ?: ($shortcut['type'] === 'portfolio' ? 'camera' : 'star')])
                            @endif
                        </span>
                        <span class="text-[9.5px] font-bold leading-tight opacity-80 line-clamp-2">{{ $shortcut['label'] ?: 'Link' }}</span>
                    </div>
                @endforeach
                <div class="flex w-1/3 shrink-0 flex-col items-center gap-1.5 px-1 text-center">
                    <span class="flex h-11 w-11 items-center justify-center rounded-full" style="{{ $glass }} color: {{ $btn }};">@include('livewire.portal._lux-icon', ['i' => 'share', 'c' => 'h-[18px] w-[18px]'])</span>
                    <span class="text-[9.5px] font-bold leading-tight opacity-80">Compartilhar</span>
                </div>
            </div>
            @if ($previewShortcuts->count() > 2)
                <div class="mt-2 flex justify-center gap-1">
                    <span class="h-1 w-3.5 rounded-full" style="background-color: {{ $btn }};"></span>
                    @for ($p = 1; $p < (int) ceil(($previewShortcuts->count() + 1) / 3); $p++)
                        <span class="h-1 w-1 rounded-full opacity-30" style="background-color: {{ $btn }};"></span>
                    @endfor
                </div>
            @endif

            @if (trim($hubAbout) !== '')
                <div class="px-5 pb-8 pt-7">
                    <p class="text-[8.5px] font-extrabold uppercase tracking-[0.14em]" style="color: {{ $btn }};">Nossa história</p>
                    <p class="mt-2 whitespace-pre-line text-[12px] font-medium leading-[1.6] opacity-85">{{ trim($hubAbout) }}</p>
                </div>
            @else
                <div class="h-8"></div>
            @endif
        @else
            {{-- Hub clássico --}}
            <div class="px-5 pb-8 pt-12 text-center">
                @if ($logoSrc)
                    <img src="{{ $logoSrc }}" alt="" class="mx-auto h-20 w-20 rounded-full object-cover">
                @else
                    <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full text-3xl font-black" style="background-color: {{ $btn }}; color: {{ $btnText }};">{{ mb_substr($tenantName ?: 'S', 0, 1) }}</div>
                @endif
                <h3 class="mt-4 text-xl font-bold">{{ $displayName }}</h3>
                <p class="mt-1 text-[12px] opacity-60">{{ $hubTagline ?: 'Como podemos te ajudar hoje?' }}</p>
                <div class="mt-6 space-y-2.5">
                    @forelse ($enabled as $link)
                        <div class="rounded-2xl px-4 py-3 text-left" style="background-color: {{ $btn }}; color: {{ $btnText }};">
                            <p class="text-[13px] font-bold">{{ $link['label'] ?: 'Link' }}</p>
                            @if ($link['description'])
                                <p class="mt-0.5 truncate text-[10.5px] opacity-70">{{ $link['description'] }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="text-xs opacity-50">Nenhum botão ligado.</p>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
