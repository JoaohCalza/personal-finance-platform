<x-layouts::app :title="__('Editar criptomoeda')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Editar criptomoeda') }}</flux:heading>
            <flux:subheading>{{ $criptomoeda->nome }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('criptomoedas.update', $criptomoeda) }}">
            @csrf
            @method('PUT')
            @include('criptomoedas.form', ['botao' => __('Atualizar')])
        </form>
    </div>
</x-layouts::app>
