<x-layouts::app :title="__('Editar movimentação')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Editar movimentação') }}</flux:heading>
            <flux:subheading>{{ $movimentacao->descricao ?? $movimentacao->categoria->nome }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('movimentacoes.update', $movimentacao) }}">
            @csrf
            @method('PUT')
            @include('movimentacoes.form', ['botao' => __('Atualizar')])
        </form>
    </div>
</x-layouts::app>
