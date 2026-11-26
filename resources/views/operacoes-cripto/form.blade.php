@php($carteiraSelecionada = (string) old('carteira_id', $operacao->carteira_id ?? ''))
@php($criptomoedaSelecionada = (string) old('criptomoeda_id', $operacao->criptomoeda_id ?? ''))
@php($tipoSelecionado = old('tipo', $operacao->tipo ?? ''))

<div class="flex max-w-lg flex-col gap-6">
    <flux:select name="tipo" :label="__('Tipo')" :placeholder="__('Selecione...')" required>
        <flux:select.option value="compra" :selected="$tipoSelecionado === 'compra'">{{ __('Compra') }}</flux:select.option>
        <flux:select.option value="venda" :selected="$tipoSelecionado === 'venda'">{{ __('Venda') }}</flux:select.option>
    </flux:select>

    <flux:select name="carteira_id" :label="__('Carteira')" :placeholder="__('Selecione...')" required>
        @foreach ($carteiras as $carteira)
            <flux:select.option :value="$carteira->id" :selected="$carteiraSelecionada === (string) $carteira->id">{{ $carteira->nome }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:select name="criptomoeda_id" :label="__('Criptomoeda')" :placeholder="__('Selecione...')" required>
        @foreach ($criptomoedas as $criptomoeda)
            <flux:select.option :value="$criptomoeda->id" :selected="$criptomoedaSelecionada === (string) $criptomoeda->id">{{ $criptomoeda->nome }} ({{ $criptomoeda->simbolo }})</flux:select.option>
        @endforeach
    </flux:select>

    <flux:input name="quantidade" type="number" step="0.00000001" min="0.00000001" :label="__('Quantidade')" :value="old('quantidade', $operacao->quantidade ?? '')" required />

    <flux:input name="preco_unitario" type="number" step="0.01" min="0" :label="__('Preço unitário (R$)')" :value="old('preco_unitario', $operacao->preco_unitario ?? '')" required />

    <flux:input name="taxas" type="number" step="0.01" min="0" :label="__('Taxas (R$)')" :value="old('taxas', $operacao->taxas ?? '')" />

    <flux:input name="data_operacao" type="date" :label="__('Data')" :value="old('data_operacao', isset($operacao) ? $operacao->data_operacao->format('Y-m-d') : now()->format('Y-m-d'))" required />

    <div class="flex gap-2">
        <flux:button variant="primary" type="submit">{{ $botao }}</flux:button>
        <flux:button variant="ghost" :href="route('operacoes-cripto.index')" wire:navigate>{{ __('Cancelar') }}</flux:button>
    </div>
</div>
