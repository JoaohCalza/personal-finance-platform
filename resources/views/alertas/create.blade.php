<x-layouts::app :title="__('Criar alerta')">
    <div class="flex flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('Criar alerta') }}</flux:heading>

        <form method="POST" action="{{ route('alertas.store') }}">
            @csrf
            @include('alertas.form', ['botao' => __('Salvar')])
        </form>
    </div>
</x-layouts::app>
