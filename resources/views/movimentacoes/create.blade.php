<x-layouts::app :title="__('Criar movimentação')">
    <div class="flex flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('Criar movimentação') }}</flux:heading>

        <form method="POST" action="{{ route('movimentacoes.store') }}">
            @csrf
            @include('movimentacoes.form', ['botao' => __('Salvar')])
        </form>
    </div>
</x-layouts::app>
