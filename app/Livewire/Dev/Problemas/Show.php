<?php

namespace App\Livewire\Dev\Problemas;

use App\Models\AdminNotification;
use App\Models\SupportReport;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.dev')]
class Show extends Component
{
    public SupportReport $report;

    public string $note = '';

    public bool $notifyStore = true;

    public function mount(SupportReport $report): void
    {
        $this->report = $report;
        $this->note = (string) $report->dev_note;
    }

    public function saveNote(): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:3000']]);
        $this->report->update(['dev_note' => $this->note ?: null]);
        $this->dispatch('report-saved');
    }

    /** Marca como resolvido e (se quiser) avisa a loja pelo sininho do painel dela. */
    public function resolve(): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:3000']]);
        $this->report->update(['status' => 'resolvido', 'resolved_at' => now(), 'dev_note' => $this->note ?: null]);

        if ($this->notifyStore && $this->report->tenant_id) {
            TenantContext::runWithoutTenant(fn () => AdminNotification::query()->create([
                'tenant_id' => $this->report->tenant_id,
                'type' => 'support',
                'title' => 'Seu problema #'.$this->report->id.' foi resolvido',
                'body' => $this->note !== '' ? mb_substr($this->note, 0, 255) : 'Obrigado por avisar! Já está corrigido.',
                'url' => '/admin/leo',
            ]));
        }
    }

    public function reopen(): void
    {
        $this->report->update(['status' => 'aberto', 'resolved_at' => null]);
    }

    public function render()
    {
        $this->report->loadMissing(['tenant', 'user']);

        return view('livewire.dev.problemas.show');
    }
}
