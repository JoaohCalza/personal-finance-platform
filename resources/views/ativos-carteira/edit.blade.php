<x-layouts::app :title="__('Editar ativo')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Editar ativo') }}</flux:heading>
            <flux:subheading>{{ $ativo->criptomoeda->nome }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('ativos-carteira.update', $ativo) }}">
            @csrf
            @method('PUT')
            @include('ativos-carteira.form', ['botao' => __('Atualizar')])
        </form>
    </div>
</x-layouts::app>
