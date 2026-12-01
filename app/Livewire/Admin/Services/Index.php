<?php

namespace App\Livewire\Admin\Services;

use App\Models\Service;
use App\Support\TenantContext;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Index extends Component
{
    /** @var array<int, array{id:int, name:string, description:?string, duration_minutes:int, price:?string, active:bool}> */
    public array $services = [];

    public string $newName = '';

    public string $newDescription = '';

    public string $newDuration = '';

    public string $newPrice = '';

    public function mount(): void
    {
        abort_unless(TenantContext::current()->hasModule('scheduling'), 404);

        $this->loadServices();
    }

    protected function loadServices(): void
    {
        $this->services = Service::query()->orderBy('position')->get()
            ->map(fn (Service $service) => [
                'id' => $service->id,
                'name' => $service->name,
                'description' => $service->description,
                'duration_minutes' => $service->duration_minutes,
                'price' => $service->price !== null ? (string) $service->price : '',
                'active' => $service->active,
            ])->all();
    }

    public function addService(): void
    {
        $this->validate([
            'newName' => ['required', 'string', 'max:255'],
            'newDescription' => ['nullable', 'string', 'max:500'],
            'newDuration' => ['required', 'integer', 'min:5', 'max:600'],
            'newPrice' => ['nullable', 'numeric', 'min:0'],
        ], [], [
            'newName' => 'nome',
            'newDescription' => 'descrição',
            'newDuration' => 'duração',
            'newPrice' => 'preço',
        ]);

        Service::query()->create([
            'name' => $this->newName,
            'description' => $this->newDescription ?: null,
            'duration_minutes' => (int) $this->newDuration,
            'price' => $this->newPrice !== '' ? (float) $this->newPrice : null,
            'active' => true,
            'position' => count($this->services),
        ]);

        $this->reset('newName', 'newDescription', 'newDuration', 'newPrice');
        $this->loadServices();
        $this->dispatch('service-added');
    }

    public function deleteService(int $id): void
    {
        Service::query()->where('id', $id)->delete();
        $this->loadServices();
    }

    public function save(): void
    {
        foreach ($this->services as $service) {
            Service::query()->where('id', $service['id'])->update([
                'name' => $service['name'],
                'description' => $service['description'] !== '' ? $service['description'] : null,
                'duration_minutes' => (int) $service['duration_minutes'],
                'price' => $service['price'] !== '' && $service['price'] !== null ? (float) $service['price'] : null,
                'active' => (bool) $service['active'],
            ]);
        }

        $this->loadServices();
        $this->dispatch('saved');
    }

    public function render()
    {
        return view('livewire.admin.services.index');
    }
}
