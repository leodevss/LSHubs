<?php

namespace App\Livewire\Admin\WhatsAppSettings;

use App\Support\EvolutionApiClient;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Edit extends Component
{
    public ?string $state = null;

    public ?string $qrCode = null;

    public function mount(EvolutionApiClient $client): void
    {
        $this->refreshStatus($client);
    }

    /**
     * Polled from the view while a QR is on screen -- Baileys QR codes
     * expire in well under a minute, so this both detects a completed scan
     * and keeps handing out a fresh code until then.
     */
    public function refreshStatus(EvolutionApiClient $client): void
    {
        $tenant = TenantContext::current();
        $status = $client->status($tenant);

        $this->state = $status['state'] ?? null;

        if ($this->state === 'connecting') {
            $this->qrCode = $client->qrCode($tenant);
        } else {
            $this->qrCode = null;
        }
    }

    public function connect(EvolutionApiClient $client): void
    {
        $tenant = TenantContext::current();

        if ($this->state === null) {
            $client->createInstance($tenant);
        }

        $this->qrCode = $client->qrCode($tenant);
        $this->state = 'connecting';
    }

    public function disconnect(EvolutionApiClient $client): void
    {
        $client->disconnect(TenantContext::current());
        $this->refreshStatus($client);
    }

    public function render()
    {
        return view('livewire.admin.whats-app-settings.edit');
    }
}
