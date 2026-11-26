@php($carteiraSelecionada = (string) old('carteira_id', $ativo->carteira_id ?? ''))
@php($criptomoedaSelecionada = (string) old('criptomoeda_id', $ativo->criptomoeda_id ?? ''))

<div class="flex max-w-lg flex-col gap-6">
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

    <flux:input name="quantidade" type="number" step="0.00000001" min="0.00000001" :label="__('Quantidade')" :value="old('quantidade', $ativo->quantidade ?? '')" required />

    <flux:input name="preco_medio" type="number" step="0.01" min="0" :label="__('Preço médio (R$)')" :value="old('preco_medio', $ativo->preco_medio ?? '')" required />

    <div class="flex gap-2">
        <flux:button variant="primary" type="submit">{{ $botao }}</flux:button>
        <flux:button variant="ghost" :href="route('ativos-carteira.index')" wire:navigate>{{ __('Cancelar') }}</flux:button>
    </div>
</div>
