<?php

namespace App\Livewire\Admin\Professionals;

use App\Models\Professional;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    public string $newName = '';

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);
    }

    public function addProfessional(): void
    {
        $this->validate([
            'newName' => ['required', 'string', 'max:255'],
        ], [], ['newName' => 'nome']);

        $professional = Professional::query()->create([
            'name' => $this->newName,
            'working_hours' => Professional::defaultWorkingHours(),
            'active' => true,
            'position' => Professional::query()->count(),
        ]);

        $this->reset('newName');

        $this->redirectRoute('admin.professionals.edit', $professional, navigate: true);
    }

    public function toggleActive(int $id): void
    {
        $professional = Professional::query()->find($id);
        $professional?->update(['active' => ! $professional->active]);
    }

    public function deleteProfessional(int $id): void
    {
        Professional::query()->where('id', $id)->delete();
    }

    public function render()
    {
        return view('livewire.admin.professionals.index', [
            'professionals' => Professional::query()->orderBy('position')->get(),
        ]);
    }
}
