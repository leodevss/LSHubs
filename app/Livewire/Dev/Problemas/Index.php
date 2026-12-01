<?php

namespace App\Livewire\Dev\Problemas;

use App\Models\SupportReport;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Problemas relatados pelos lojistas (botão "Relatar problema" do Léo). */
#[Layout('layouts.dev')]
class Index extends Component
{
    #[Url]
    public string $status = 'aberto';

    public function render()
    {
        return view('livewire.dev.problemas.index', [
            'reports' => SupportReport::query()->with(['tenant', 'user'])
                ->when($this->status !== 'todos', fn ($q) => $q->where('status', $this->status))
                ->latest()->limit(100)->get(),
            'counts' => [
                'aberto' => SupportReport::query()->where('status', 'aberto')->count(),
                'resolvido' => SupportReport::query()->where('status', 'resolvido')->count(),
                'todos' => SupportReport::query()->count(),
            ],
        ]);
    }
}
