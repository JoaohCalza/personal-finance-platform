<x-layouts::app :title="__('Criar criptomoeda')">
    <div class="flex flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('Criar criptomoeda') }}</flux:heading>

        <form method="POST" action="{{ route('criptomoedas.store') }}">
            @csrf
            @include('criptomoedas.form', ['botao' => __('Salvar')])
        </form>
    </div>
</x-layouts::app>
