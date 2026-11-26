<x-layouts::app :title="__('Criar operação')">
    <div class="flex flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('Criar operação') }}</flux:heading>

        <form method="POST" action="{{ route('operacoes-cripto.store') }}">
            @csrf
            @include('operacoes-cripto.form', ['botao' => __('Salvar')])
        </form>
    </div>
</x-layouts::app>
