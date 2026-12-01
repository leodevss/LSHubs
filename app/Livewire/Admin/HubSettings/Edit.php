<?php

namespace App\Livewire\Admin\HubSettings;

use App\Models\HubLink;
use App\Models\HubModuleSetting;
use App\Models\Product;
use App\Models\Service;
use App\Support\AssistantQuota;
use App\Support\GeminiClient;
use App\Support\GoogleMapsLink;
use App\Support\PiiRedactor;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\ImageManager;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Tela do Hub Digital: uma página só, em abas (Marca, Capa e história,
 * Contato, Atalhos), cada uma com o próprio "Salvar", e uma prévia ao vivo
 * que imita o Hub de verdade (_hub-luxe com o Léo ligado, clássico sem ele).
 */
#[Layout('layouts.admin')]
class Edit extends Component
{
    use WithFileUploads;

    public string $tenantName = '';

    public string $hubTagline = '';

    public string $instagramHandle = '';

    /** Quando true, o @handle vira o texto grande no lugar do nome da loja (nunca os dois ao mesmo tempo). */
    public bool $instagramAsPrimaryName = false;

    /** Só tem efeito quando instagramAsPrimaryName é true -- soma o nome da loja de vez, mostra só o @. */
    public bool $instagramHideStoreName = false;

    /** Foto de capa do Hub repaginado (upload temporário do Livewire). */
    public $cover = null;

    public ?string $currentCoverUrl = null;

    /** "Nossa história" -- texto curto que aparece no Hub repaginado. */
    public string $hubAbout = '';

    /** Erro do Léo ao escrever um campo (leoWrite). */
    public ?string $leoError = null;

    /** Linha embaixo do nome no Hub repaginado, ex: "Instalação · Manutenção · Higienização". */
    public string $hubSpecialties = '';

    /** Pílula de localização no Hub repaginado, ex: "São João Batista · SC". */
    public string $hubCity = '';

    /** Chat de atendimento (IA) no Hub -- salva na hora, fora do fluxo do wizard. */
    public bool $hubAssistantEnabled = false;

    public string $backgroundColor = '#0a0a0b';

    public string $buttonColor = '#f5f5f5';

    /** Pending upload, not yet saved. */
    public $logo = null;

    public ?string $currentLogoUrl = null;

    public string $googleMapsUrl = '';

    public string $whatsappNumber = '';

    public string $websiteUrl = '';

    /** Set via useDeviceLocation() -- takes priority over googleMapsUrl in saveContact() when present. */
    public ?float $deviceLatitude = null;

    public ?float $deviceLongitude = null;

    public bool $locationPermissionDenied = false;

    /** @var array<int, array{id:int, type:string, label:?string, url:?string, icon:?string, enabled:bool, description:?string}> */
    public array $links = [];

    public string $newLabel = '';

    public string $newUrl = '';

    public string $newDescription = '';

    public string $newIcon = 'link';

    /** What the toggle for each built-in link is called on THIS settings screen (admin-facing, not what the client sees). */
    public array $builtInLabels = [
        'address' => 'Botão de Endereço (GPS)',
        'quick_quote' => 'Botão de Orçamento Rápido',
        'client_area' => 'Área do Cliente',
        'scheduling' => 'Agendamento',
        'catalog' => 'Catálogo',
        'portfolio' => 'Portfólio',
    ];

    /** Admin-facing helper text explaining what each built-in button does. */
    public array $builtInDescriptions = [
        'address' => 'Mostra o mapa da sua loja e abre Google Maps/Waze. Precisa do link do Google Maps preenchido no passo de Contato.',
        'quick_quote' => 'Abre um formulário rápido que manda a mensagem pro seu WhatsApp. Precisa do número de WhatsApp preenchido no passo de Contato.',
        'client_area' => 'Leva o cliente pra área dele: cobranças, ordens de serviço e contrato.',
        'scheduling' => 'Leva o cliente pra tela de marcar horário sozinho, sem precisar falar com você.',
        'catalog' => 'Leva o cliente pro catálogo, onde ele monta um carrinho e paga por PIX ou boleto.',
        'portfolio' => 'Mostra a galeria de trabalhos que você cadastrar em Portfólio, no menu ao lado. Só aparece depois que tiver pelo menos um trabalho ativo.',
    ];

    /** What the client actually sees as the button title, until the lojista overrides it below. */
    public array $defaultButtonLabels = [
        'address' => 'Endereço',
        'quick_quote' => 'Orçamento Rápido',
        'scheduling' => 'Nossos serviços',
        'client_area' => 'Área do Cliente',
        'catalog' => 'Catálogo',
        'portfolio' => 'Portfólio',
    ];

    /**
     * Same, for the subtitle -- client_area is deliberately absent: its
     * subtitle already adapts to the tenant's active modules (see
     * Portal\Hub::clientAreaDescription()) unless overridden below.
     */
    public array $defaultButtonDescriptions = [
        'address' => 'Visite nossa loja',
        'quick_quote' => 'Fale com a gente no WhatsApp',
        'scheduling' => 'Veja tudo e agende em menos de 1 minuto',
        'catalog' => 'Veja nossos produtos e peça em poucos cliques',
        'portfolio' => 'Veja alguns dos nossos trabalhos',
    ];

    public array $iconOptions = [
        'link' => 'Link genérico',
        'instagram' => 'Instagram',
        'phone' => 'Telefone',
        'email' => 'E-mail',
        'whatsapp' => 'WhatsApp',
        'camera' => 'Câmera',
        'calendar' => 'Calendário',
        'shop' => 'Loja',
        'wrench' => 'Ferramenta',
        'document' => 'Documento',
        'gift' => 'Presente',
        'map-pin' => 'Localização',
        'chat' => 'Balão de conversa',
        'user' => 'Pessoa',
        'star' => 'Estrela',
    ];

    public function mount(): void
    {
        $settings = $this->settings();
        $this->backgroundColor = $settings->background_color;
        $this->buttonColor = $settings->button_color;

        $tenant = TenantContext::current();
        $this->tenantName = $tenant->name;
        $this->hubTagline = (string) $tenant->hub_tagline;
        $this->instagramHandle = (string) $tenant->instagram_handle;
        $this->instagramAsPrimaryName = (bool) $tenant->instagram_as_primary_name;
        $this->instagramHideStoreName = (bool) $tenant->instagram_hide_store_name;
        $this->hubAssistantEnabled = (bool) $tenant->hub_assistant_enabled;
        $this->hubAbout = (string) $tenant->hub_about;
        $this->hubSpecialties = (string) $tenant->hub_specialties;
        $this->hubCity = (string) $tenant->hub_city;
        $this->currentCoverUrl = $tenant->hubCoverUrl();
        $this->currentLogoUrl = $tenant->logoUrl();
        $this->googleMapsUrl = (string) $tenant->google_maps_url;
        $this->whatsappNumber = (string) $tenant->whatsapp_sender_number;
        $this->websiteUrl = (string) $tenant->website_url;

        $this->loadLinks();
    }

    protected function loadLinks(): void
    {
        $this->links = HubLink::query()->orderBy('position')->get()
            ->map(fn (HubLink $link) => [
                'id' => $link->id,
                'type' => $link->type,
                'label' => $link->label ?? ($this->defaultButtonLabels[$link->type] ?? null),
                'url' => $link->url,
                'description' => $link->description ?? $this->defaultButtonDescriptions[$link->type] ?? null,
                'icon' => $link->icon,
                'enabled' => $link->enabled,
            ])->all();
    }

    public function updatedHubAssistantEnabled(bool $value): void
    {
        TenantContext::current()->update(['hub_assistant_enabled' => $value]);
        $this->dispatch('saved');
    }

    /** Sobe (-1) ou desce (+1) um atalho uma posição -- setas na lista. */
    public function moveLink(int $linkId, int $direction): void
    {
        $index = collect($this->links)->search(fn ($link) => $link['id'] === $linkId);

        if ($index === false) {
            return;
        }

        $this->setPosition($linkId, (string) max(1, $index + 1 + $direction));
    }

    public function saveIdentity(): void
    {
        $this->validate([
            'tenantName' => ['required', 'string', 'max:255'],
            'hubTagline' => ['nullable', 'string', 'max:255'],
            'instagramHandle' => ['nullable', 'string', 'max:255'],
            'backgroundColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'buttonColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            // No SVG on purpose: an SVG can carry inline <script>, which
            // would be a stored-XSS risk if served back from our own domain.
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
            'cover' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:12288'],
            'hubAbout' => ['nullable', 'string', 'max:700'],
            'hubSpecialties' => ['nullable', 'string', 'max:160'],
            'hubCity' => ['nullable', 'string', 'max:80'],
        ]);

        $tenant = TenantContext::current();

        $this->settings()->update([
            'background_color' => $this->backgroundColor,
            'button_color' => $this->buttonColor,
        ]);

        $instagramHandle = $this->instagramHandle ? ltrim($this->instagramHandle, '@') : null;
        $instagramAsPrimaryName = $instagramHandle !== null && $this->instagramAsPrimaryName;

        $tenant->update([
            'name' => $this->tenantName,
            'hub_tagline' => $this->hubTagline ?: null,
            'hub_about' => trim($this->hubAbout) ?: null,
            'hub_specialties' => trim($this->hubSpecialties) ?: null,
            'hub_city' => trim($this->hubCity) ?: null,
            // Accepts "@handle" or "handle" typed either way -- always stored bare.
            'instagram_handle' => $instagramHandle,
            'instagram_as_primary_name' => $instagramAsPrimaryName,
            'instagram_hide_store_name' => $instagramAsPrimaryName && $this->instagramHideStoreName,
        ]);

        if ($this->logo) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }

            $tenant->update(['logo_path' => $this->logo->store('logos', 'public')]);
            $this->currentLogoUrl = $tenant->logoUrl();
            $this->logo = null;
        }

        if ($this->cover) {
            // Capa vira um JPEG leve (até 1800px) -- é a primeira coisa que
            // carrega no Hub, no 4G do cliente.
            $image = (new ImageManager(new Driver))
                ->decodePath($this->cover->getRealPath())
                ->scaleDown(width: 1800, height: 1800)
                ->encode(new JpegEncoder(quality: 80));
            $path = 'covers/'.$tenant->id.'-'.now()->timestamp.'.jpg';
            Storage::disk('public')->put($path, (string) $image);

            if ($tenant->hub_cover_path) {
                Storage::disk('public')->delete($tenant->hub_cover_path);
            }

            $tenant->update(['hub_cover_path' => $path]);
            $this->currentCoverUrl = $tenant->hubCoverUrl();
            $this->cover = null;
        }

        $this->dispatch('saved');
    }

    public function removeCover(): void
    {
        $tenant = TenantContext::current();

        if ($tenant->hub_cover_path) {
            Storage::disk('public')->delete($tenant->hub_cover_path);
            $tenant->update(['hub_cover_path' => null]);
        }

        $this->currentCoverUrl = null;
        $this->cover = null;
        $this->dispatch('saved');
    }

    /**
     * Só dado público do negócio (nome, ramo, frase, o que oferece) -- base
     * dos rascunhos do Léo nesta tela. Nada de cliente vai pro Gemini.
     */
    private function businessFacts(): string
    {
        $tenant = TenantContext::current();

        return collect([
            'Nome: '.($this->tenantName ?: $tenant->name),
            $tenant->business_type ? 'Ramo: '.$tenant->business_type : null,
            $this->hubTagline ? 'Frase de boas-vindas: '.$this->hubTagline : null,
            $this->hubAbout ? 'Rascunho/ideias do dono: '.$this->hubAbout : null,
            // O que a empresa realmente oferece -- ancora o texto (o "ramo" do
            // cadastro às vezes está errado; isto aqui não).
            ($items = Product::query()->where('active', true)->limit(8)->pluck('name')
                ->merge(Service::query()->where('active', true)->limit(8)->pluck('name'))
                ->merge(HubLink::query()->where('enabled', true)->whereNotNull('label')->limit(8)->pluck('label'))
                ->filter()->implode('; ')) ? 'O que oferecem / botões da página: '.$items : null,
        ])->filter()->implode("\n");
    }

    /**
     * O Léo escreve/melhora qualquer campo de texto da tela -- o lojista toca
     * no campo e escolhe na barra de baixo. Só dado público do negócio vai
     * pro Gemini (businessFacts), e o texto atual/instrução passam pelo PiiRedactor.
     *
     * @param  string  $mode  write | improve | shorter | custom
     */
    public function leoWrite(string $field, string $mode, string $instruction = ''): void
    {
        $this->leoError = null;
        $spec = $this->leoFieldSpec($field);

        if ($spec === null || ! in_array($mode, ['write', 'improve', 'shorter', 'custom'], true)) {
            return;
        }

        $current = trim((string) data_get($this, $field));
        $instruction = trim(mb_substr($instruction, 0, 200));

        if ($mode === 'custom' && $instruction === '') {
            return;
        }

        $tenant = TenantContext::current();

        if (! GeminiClient::isConfigured() || ! AssistantQuota::attempt('hub-about-'.$tenant->id, 20, 20)) {
            $this->leoError = 'O Léo não está disponível agora. Tenta de novo mais tarde.';

            return;
        }

        $task = match ($mode) {
            'write' => 'Escreva do zero.',
            'improve' => 'Melhore o texto atual: mais elegante e claro, mantendo o sentido.',
            'shorter' => 'Deixe o texto atual mais curto e direto, mantendo o sentido.',
            'custom' => 'Pedido do dono: '.PiiRedactor::redact($instruction),
        };

        try {
            $text = GeminiClient::generate(
                'Você ajuda o dono de uma pequena empresa brasileira a escrever a página dela (o Hub). '
                ."Agora você escreve: {$spec['what']} Formato: {$spec['format']} No máximo {$spec['max']} caracteres. "
                .'Português do Brasil, tom elegante e acolhedor. Responda SÓ com o texto final, sem aspas, sem emojis, sem título, sem comentários. '
                .'NÃO invente fatos específicos (ano, números, prêmios, nomes de pessoas, cidade) que não estejam nos dados. '
                .'Se o ramo informado contradisser o nome da empresa ou o que ela oferece, confie no nome e no que ela oferece.',
                [['role' => 'user', 'text' => "Dados da empresa:\n".$this->businessFacts()
                    .($current !== '' ? "\n\nTexto atual do campo: ".PiiRedactor::redact($current) : '')
                    ."\n\nTarefa: {$task}"]],
                $spec['max'] > 200 ? 400 : 120,
            );

            $text = trim($text);
            if (! $spec['multiline']) {
                $text = (string) strtok($text, "\n");
            }
            $text = trim(preg_replace('/[ \t]+/', ' ', $text), " \t\n\"'“”");

            if ($text === '') {
                throw new \RuntimeException('resposta vazia');
            }

            data_set($this, $field, mb_substr($text, 0, $spec['limit']));
            $this->dispatch('leo-wrote', field: $field);
        } catch (\Throwable $e) {
            Log::warning('leoWrite: '.$e->getMessage());
            $this->leoError = 'Não consegui escrever agora. Tenta de novo em instantes.';
        }
    }

    /** Campos em que o Léo pode escrever -- whitelist (o nome vem do navegador). */
    private function leoFieldSpec(string $field): ?array
    {
        if (preg_match('/^links\.(\d+)\.(label|description)$/', $field, $m)) {
            $link = $this->links[(int) $m[1]] ?? null;

            if ($link === null) {
                return null;
            }

            $kind = $link['type'] === 'custom' ? 'um link personalizado' : 'o botão "'.($this->builtInLabels[$link['type']] ?? $link['type']).'"';

            return $m[2] === 'label'
                ? ['what' => "o nome de {$kind} na página.", 'format' => '1 a 3 palavras, inicial maiúscula, sem ponto final.', 'max' => 24, 'limit' => 255, 'multiline' => false]
                : ['what' => "a descrição curta que aparece embaixo do nome de {$kind}.", 'format' => 'uma frase curta, sem ponto final.', 'max' => 60, 'limit' => 1000, 'multiline' => false];
        }

        return match ($field) {
            'hubTagline' => ['what' => 'a frase de destaque que aparece em letras pequenas ao lado do logo.', 'format' => 'uma frase curta de impacto, sem ponto final.', 'max' => 50, 'limit' => 255, 'multiline' => false],
            'hubSpecialties' => ['what' => 'a linha de especialidades embaixo do nome.', 'format' => '3 ou 4 especialidades de 1 a 3 palavras, inicial maiúscula, separadas por " · ", sem ponto final.', 'max' => 90, 'limit' => 160, 'multiline' => false],
            'hubAbout' => ['what' => 'a seção "Nossa história".', 'format' => '2 ou 3 frases em primeira pessoa do plural ("nós").', 'max' => 420, 'limit' => 700, 'multiline' => true],
            default => null,
        };
    }

    public function saveContact(): void
    {
        // "meusite.com.br" sem https:// também vale -- completa antes de validar.
        $this->websiteUrl = trim($this->websiteUrl);
        if ($this->websiteUrl !== '' && ! preg_match('#^https?://#i', $this->websiteUrl)) {
            $this->websiteUrl = 'https://'.$this->websiteUrl;
        }

        $this->validate([
            'websiteUrl' => ['nullable', 'url', 'max:255'],
            'googleMapsUrl' => ['nullable', 'url', 'max:2048'],
            'whatsappNumber' => ['nullable', 'string', 'max:20'],
        ]);

        $tenant = TenantContext::current();

        if ($this->deviceLatitude !== null && $this->deviceLongitude !== null) {
            // The lojista used "usar minha localização atual" -- the device's
            // coordinates are exact, no need to touch GoogleMapsLink at all.
            $coordinates = ['latitude' => $this->deviceLatitude, 'longitude' => $this->deviceLongitude];
        } elseif ($this->googleMapsUrl === (string) $tenant->google_maps_url) {
            // Only re-resolve when the link actually changed -- otherwise
            // every save would re-fetch the link over the network for no
            // reason, and would fail the whole save if that link happens to
            // be temporarily unreachable.
            $coordinates = ['latitude' => $tenant->latitude, 'longitude' => $tenant->longitude];
        } elseif ($this->googleMapsUrl === '') {
            $coordinates = ['latitude' => null, 'longitude' => null];
        } else {
            $coordinates = GoogleMapsLink::resolve($this->googleMapsUrl);

            if ($coordinates['latitude'] === null) {
                $this->addError('googleMapsUrl', 'Não conseguimos identificar a localização desse link. Copie o link de compartilhamento direto do local no Google Maps.');

                return;
            }
        }

        $tenant->update([
            'google_maps_url' => $this->googleMapsUrl ?: null,
            'latitude' => $coordinates['latitude'],
            'longitude' => $coordinates['longitude'],
            'whatsapp_sender_number' => preg_replace('/\D/', '', $this->whatsappNumber) ?: null,
            'website_url' => $this->websiteUrl ?: null,
        ]);

        $this->dispatch('saved');
    }

    /**
     * Called from Alpine ($wire.useDeviceLocation(...)) once the browser's
     * Geolocation prompt resolves -- lets the lojista set their own store's
     * exact position without needing to find/paste a Google Maps link at all.
     */
    public function useDeviceLocation(float $latitude, float $longitude): void
    {
        $this->locationPermissionDenied = false;
        $this->deviceLatitude = $latitude;
        $this->deviceLongitude = $longitude;
        $this->resetErrorBag('googleMapsUrl');
    }

    public function locationPermissionWasDenied(): void
    {
        $this->locationPermissionDenied = true;
    }

    public function resetDeviceLocation(): void
    {
        $this->deviceLatitude = null;
        $this->deviceLongitude = null;
    }

    public function addLink(): void
    {
        $this->validate([
            'newLabel' => ['required', 'string', 'max:255'],
            'newUrl' => ['required', 'url', 'max:2048'],
            'newDescription' => ['nullable', 'string', 'max:1000'],
            'newIcon' => ['required', 'in:'.implode(',', array_keys($this->iconOptions))],
        ]);

        HubLink::query()->create([
            'type' => 'custom',
            'label' => $this->newLabel,
            'url' => $this->newUrl,
            'description' => $this->newDescription ?: null,
            'icon' => $this->newIcon,
            'enabled' => true,
            'position' => count($this->links),
        ]);

        $this->reset('newLabel', 'newUrl', 'newDescription', 'newIcon');
        $this->newIcon = 'link';
        $this->persistLinks();
        $this->loadLinks();
        $this->dispatch('link-added');
        $this->dispatch('saved');
    }

    public function deleteLink(int $id): void
    {
        HubLink::query()->where('id', $id)->where('type', 'custom')->delete();

        $this->loadLinks();
    }

    /**
     * Reordena digitando a posição (1 = primeiro) em vez de arrastar --
     * depois de testar o arraste (SortableJS) e ele se mostrar pouco
     * confiável em toque/clique perto dos campos da linha, um campo de
     * número é bem mais simples e não depende de gesto nenhum.
     *
     * Trabalha direto contra os ids no banco, não contra o índice do array
     * $this->links em memória: mexer só no array e deixar o Livewire
     * remorfar o DOM abriu espaço pra um campo de texto editado num instante
     * antes acabar "grudando" na linha errada depois do reordenar. Salvar
     * tudo antes, reordenar pelos ids, e recarregar do zero elimina essa
     * classe de bug -- o preço é auto-salvar os campos ao reordenar, o que é
     * aceitável (evita perder edição feita antes de mudar a ordem).
     */
    public function setPosition(int $linkId, string $rawPosition): void
    {
        $position = (int) $rawPosition;

        if ($position < 1) {
            return;
        }

        $this->persistLinks();

        $ids = HubLink::query()->orderBy('position')->pluck('id')->all();
        $fromIndex = array_search($linkId, $ids, true);

        if ($fromIndex === false) {
            return;
        }

        $toIndex = min($position - 1, count($ids) - 1);

        if ($fromIndex !== $toIndex) {
            $moving = $ids[$fromIndex];
            array_splice($ids, $fromIndex, 1);
            array_splice($ids, $toIndex, 0, [$moving]);

            foreach ($ids as $newPosition => $id) {
                HubLink::query()->where('id', $id)->update(['position' => $newPosition]);
            }
        }

        $this->loadLinks();
    }

    public function saveLinks(): void
    {
        $this->persistLinks();
        $this->loadLinks();
        $this->dispatch('saved');
    }

    /**
     * Grava no banco o estado atual de $this->links (habilitado, ordem,
     * título, descrição, ícone, url) -- compartilhado por saveLinks() e por
     * setPosition() (que precisa persistir antes de reordenar, ver acima).
     */
    private function persistLinks(): void
    {
        foreach ($this->links as $position => $link) {
            $update = [
                'enabled' => (bool) $link['enabled'],
                'position' => $position,
                'label' => $link['label'] !== '' && $link['label'] !== null ? $link['label'] : null,
                'description' => $link['description'] !== '' && $link['description'] !== null ? $link['description'] : null,
                // Every type gets to pick its own icon now, not just custom
                // links -- Portal\Hub falls back to a sensible per-type
                // default when this is empty, so leaving it alone is safe.
                'icon' => $link['icon'] ?: null,
            ];

            if ($link['type'] === 'custom') {
                $update['url'] = $link['url'];
            }

            HubLink::query()->where('id', $link['id'])->update($update);
        }
    }

    protected function settings(): HubModuleSetting
    {
        // Explicit values, not just the DB column defaults: firstOrCreate()
        // only fills attributes actually passed here, so on a brand-new row
        // background_color/button_color would stay unset in memory (SQLite
        // doesn't return the just-applied defaults), and assigning that null
        // to the typed $backgroundColor/$buttonColor properties below throws.
        return HubModuleSetting::query()->firstOrCreate([
            'tenant_id' => TenantContext::current()->id,
        ], [
            'background_color' => '#0a0a0b',
            'button_color' => '#f5f5f5',
        ]);
    }

    public function render()
    {
        return view('livewire.admin.hub-settings.edit');
    }
}
