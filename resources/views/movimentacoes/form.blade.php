@php($categoriaSelecionada = (string) old('categoria_id', $movimentacao->categoria_id ?? ''))
@php($tipoSelecionado = old('tipo', $movimentacao->tipo ?? ''))

<div class="flex max-w-lg flex-col gap-6">
    <flux:select name="tipo" :label="__('Tipo')" :placeholder="__('Selecione...')" required>
        <flux:select.option value="receita" :selected="$tipoSelecionado === 'receita'">{{ __('Receita') }}</flux:select.option>
        <flux:select.option value="despesa" :selected="$tipoSelecionado === 'despesa'">{{ __('Despesa') }}</flux:select.option>
    </flux:select>

    <flux:select name="categoria_id" :label="__('Categoria')" :placeholder="__('Selecione...')" required>
        @foreach ($categorias as $categoria)
            <flux:select.option :value="$categoria->id" :selected="$categoriaSelecionada === (string) $categoria->id">{{ $categoria->nome }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:input name="valor" type="number" step="0.01" min="0.01" :label="__('Valor (R$)')" :value="old('valor', $movimentacao->valor ?? '')" required />

    <flux:input name="data_movimentacao" type="date" :label="__('Data')" :value="old('data_movimentacao', isset($movimentacao) ? $movimentacao->data_movimentacao->format('Y-m-d') : now()->format('Y-m-d'))" required />

    <flux:input name="descricao" :label="__('Descrição')" :value="old('descricao', $movimentacao->descricao ?? '')" maxlength="255" />

    <div class="flex gap-2">
        <flux:button variant="primary" type="submit">{{ $botao }}</flux:button>
        <flux:button variant="ghost" :href="route('movimentacoes.index')" wire:navigate>{{ __('Cancelar') }}</flux:button>
    </div>
</div>
