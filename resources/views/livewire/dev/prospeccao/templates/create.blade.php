<div>
    <x-dev.header title="Novo template" subtitle="Uma mensagem pronta pra usar na Fila do dia." :back="route('dev.prospeccao.templates.index', ['tipo' => $tipo])" />
    @include('livewire.dev.prospeccao.templates._form', ['submitLabel' => 'Salvar template'])
</div>
