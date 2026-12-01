<div>
    <x-dev.header title="Editar template" :subtitle="$titulo" :back="route('dev.prospeccao.templates.index', ['tipo' => $tipo])">
        <button type="button" wire:click="excluir" wire:confirm="Excluir este template?" class="rounded-xl px-3.5 py-2.5 text-sm font-semibold text-red-600 ring-1 ring-red-200 transition hover:bg-red-50">Excluir</button>
    </x-dev.header>
    @include('livewire.dev.prospeccao.templates._form', ['submitLabel' => 'Salvar'])
</div>
