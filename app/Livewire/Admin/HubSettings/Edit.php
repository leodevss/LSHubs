<?php

namespace App\Livewire\Admin\HubSettings;

use App\Models\HubLink;
use App\Models\HubModuleSetting;
use App\Support\GoogleMapsLink;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * A guided, step-by-step setup for the Hub Digital -- mirrors the wizard
 * mechanics of Public\Signup (numbered steps, one concern per step, explicit
 * "Continuar" that validates+saves before advancing) so nothing gets lost
 * along the way. Unlike Signup, this is a permanent settings screen the
 * lojista comes back to, so every step's number is also directly clickable
 * (see goToStep()), not just a one-time linear onboarding path.
 */
#[Layout('layouts.admin')]
class Edit extends Component
{
    use WithFileUploads;

    /** 1=identidade, 2=contato, 3=botões, 4=pronto. */
    public int $step = 1;

    public string $tenantName = '';

    public string $backgroundColor = '#0a0a0b';

    public string $buttonColor = '#f5f5f5';

    /** Pending upload, not yet saved. */
    public $logo = null;

    public ?string $currentLogoUrl = null;

    public string $googleMapsUrl = '';

    public string $whatsappNumber = '';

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
    ];

    /** Admin-facing helper text explaining what each built-in button does. */
    public array $builtInDescriptions = [
        'address' => 'Mostra o mapa da sua loja e abre Google Maps/Waze. Precisa do link do Google Maps preenchido no passo de Contato.',
        'quick_quote' => 'Abre um formulário rápido que manda a mensagem pro seu WhatsApp. Precisa do número de WhatsApp preenchido no passo de Contato.',
        'client_area' => 'Leva o cliente pra área dele: cobranças, ordens de serviço e contrato.',
        'scheduling' => 'Leva o cliente pra tela de marcar horário sozinho, sem precisar falar com você.',
        'catalog' => 'Leva o cliente pro catálogo, onde ele monta um carrinho e paga por PIX ou boleto.',
    ];

    /** What the client actually sees as the button title, until the lojista overrides it below. */
    public array $defaultButtonLabels = [
        'address' => 'Endereço',
        'quick_quote' => 'Orçamento Rápido',
        'scheduling' => 'Nossos serviços',
        'client_area' => 'Área do Cliente',
        'catalog' => 'Catálogo',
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
    ];

    public array $iconOptions = [
        'link' => 'Link genérico',
        'instagram' => 'Instagram',
        'phone' => 'Telefone',
        'email' => 'E-mail',
        'whatsapp' => 'WhatsApp',
    ];

    public function mount(): void
    {
        $settings = $this->settings();
        $this->backgroundColor = $settings->background_color;
        $this->buttonColor = $settings->button_color;

        $tenant = TenantContext::current();
        $this->tenantName = $tenant->name;
        $this->currentLogoUrl = $tenant->logoUrl();
        $this->googleMapsUrl = (string) $tenant->google_maps_url;
        $this->whatsappNumber = (string) $tenant->whatsapp_sender_number;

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

    public function goToStep(int $step): void
    {
        $this->step = $step;
    }

    public function saveIdentity(): void
    {
        $this->validate([
            'tenantName' => ['required', 'string', 'max:255'],
            'backgroundColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'buttonColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            // No SVG on purpose: an SVG can carry inline <script>, which
            // would be a stored-XSS risk if served back from our own domain.
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ]);

        $tenant = TenantContext::current();

        $this->settings()->update([
            'background_color' => $this->backgroundColor,
            'button_color' => $this->buttonColor,
        ]);

        $tenant->update(['name' => $this->tenantName]);

        if ($this->logo) {
            if ($tenant->logo_path) {
                Storage::disk('public')->delete($tenant->logo_path);
            }

            $tenant->update(['logo_path' => $this->logo->store('logos', 'public')]);
            $this->currentLogoUrl = $tenant->logoUrl();
            $this->logo = null;
        }

        $this->step = 2;
    }

    public function saveContact(): void
    {
        $this->validate([
            'googleMapsUrl' => ['nullable', 'url', 'max:2048'],
            'whatsappNumber' => ['nullable', 'string', 'max:20'],
        ]);

        $tenant = TenantContext::current();

        // Only re-resolve when the link actually changed -- otherwise every
        // save would re-fetch the link over the network for no reason, and
        // would fail the whole save if that link happens to be temporarily
        // unreachable.
        if ($this->googleMapsUrl === (string) $tenant->google_maps_url) {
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
        ]);

        $this->step = 3;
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
        $this->loadLinks();
    }

    public function deleteLink(int $id): void
    {
        HubLink::query()->where('id', $id)->where('type', 'custom')->delete();

        $this->loadLinks();
    }

    public function moveUp(int $index): void
    {
        if ($index <= 0) {
            return;
        }

        $this->swap($index, $index - 1);
    }

    public function moveDown(int $index): void
    {
        if ($index >= count($this->links) - 1) {
            return;
        }

        $this->swap($index, $index + 1);
    }

    protected function swap(int $a, int $b): void
    {
        [$this->links[$a], $this->links[$b]] = [$this->links[$b], $this->links[$a]];
    }

    public function saveLinks(): void
    {
        foreach ($this->links as $position => $link) {
            $update = [
                'enabled' => (bool) $link['enabled'],
                'position' => $position,
                'label' => $link['label'] !== '' && $link['label'] !== null ? $link['label'] : null,
                'description' => $link['description'] !== '' && $link['description'] !== null ? $link['description'] : null,
            ];

            if ($link['type'] === 'custom') {
                $update['url'] = $link['url'];
                $update['icon'] = $link['icon'];
            }

            HubLink::query()->where('id', $link['id'])->update($update);
        }

        $this->loadLinks();
        $this->step = 4;
        $this->dispatch('saved');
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
