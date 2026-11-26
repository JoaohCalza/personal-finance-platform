<x-layouts::app :title="__('Editar alerta')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Editar alerta') }}</flux:heading>
            <flux:subheading>{{ __('Alerta de :cripto', ['cripto' => $alerta->criptomoeda->nome]) }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('alertas.update', $alerta) }}">
            @csrf
            @method('PUT')
            @include('alertas.form', ['botao' => __('Atualizar')])
        </form>
    </div>
</x-layouts::app>
