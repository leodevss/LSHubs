<?php

namespace App\Livewire\Admin;

use App\Models\AdminNotification;
use Livewire\Component;

/**
 * Sininho do painel. Confere a cada 30s se chegou aviso novo; quando chega
 * pedido ou horário marcado, avisa o navegador pra tocar o som (se o lojista
 * ligou). Avisos com mais de 60 dias somem da lista.
 */
class NotificationBell extends Component
{
    public int $lastId = 0;

    public function mount(): void
    {
        $this->lastId = (int) AdminNotification::query()->max('id');
    }

    /** Roda no wire:poll: se chegou algo "pra agir agora", pede o som. */
    public function check(): void
    {
        $new = AdminNotification::query()->where('id', '>', $this->lastId)->get(['id', 'type']);
        if ($new->isEmpty()) {
            return;
        }
        $this->lastId = (int) $new->max('id');
        if ($new->whereIn('type', AdminNotification::LOUD)->isNotEmpty()) {
            $this->dispatch('admin-ding');
        }
    }

    public function open(int $id)
    {
        $n = AdminNotification::query()->findOrFail($id);
        $n->update(['read_at' => $n->read_at ?? now()]);

        return $n->url ? $this->redirect($n->url) : null;
    }

    public function markAllRead(): void
    {
        AdminNotification::query()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function render()
    {
        return view('livewire.admin.notification-bell', [
            'items' => AdminNotification::query()->where('created_at', '>=', now()->subDays(60))->latest('id')->limit(30)->get(),
            'unread' => AdminNotification::query()->whereNull('read_at')->where('created_at', '>=', now()->subDays(60))->count(),
        ]);
    }
}
