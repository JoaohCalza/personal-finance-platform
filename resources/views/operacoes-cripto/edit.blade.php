<x-layouts::app :title="__('Editar operação')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Editar operação') }}</flux:heading>
            <flux:subheading>{{ __(':tipo de :cripto', ['tipo' => ucfirst($operacao->tipo), 'cripto' => $operacao->criptomoeda->nome]) }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('operacoes-cripto.update', $operacao) }}">
            @csrf
            @method('PUT')
            @include('operacoes-cripto.form', ['botao' => __('Atualizar')])
        </form>
    </div>
</x-layouts::app>
