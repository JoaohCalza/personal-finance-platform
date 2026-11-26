<x-layouts::app :title="__('Criar ativo')">
    <div class="flex flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('Criar ativo') }}</flux:heading>

        <form method="POST" action="{{ route('ativos-carteira.store') }}">
            @csrf
            @include('ativos-carteira.form', ['botao' => __('Salvar')])
        </form>
    </div>
</x-layouts::app>
