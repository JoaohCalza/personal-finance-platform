@php($tipoSelecionado = old('tipo', $investimento->tipo ?? ''))
@php($indexadorSelecionado = old('indexador', $investimento->indexador ?? \App\Models\InvestimentoRendaFixa::INDEXADOR_PREFIXADO))

<div class="flex max-w-lg flex-col gap-6">
    <flux:select name="tipo" :label="__('Tipo')" :placeholder="__('Selecione...')" required>
        @foreach (\App\Models\InvestimentoRendaFixa::TIPOS as $valor => $rotulo)
            <flux:select.option :value="$valor" :selected="$tipoSelecionado === $valor">{{ $rotulo }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:input name="valor_aplicado" type="number" step="0.01" min="0.01" :label="__('Valor aplicado (R$)')" :value="old('valor_aplicado', $investimento->valor_aplicado ?? '')" required />

    <flux:select name="indexador" :label="__('Rentabilidade')" required>
        @foreach (\App\Models\InvestimentoRendaFixa::INDEXADORES as $valor => $rotulo)
            <flux:select.option :value="$valor" :selected="$indexadorSelecionado === $valor">{{ $rotulo }}</flux:select.option>
        @endforeach
    </flux:select>

    <flux:input name="taxa" type="number" step="0.0001" min="0" :label="__('Taxa')" :description="__('Prefixado: % ao ano (ex.: 12,5). Pós-fixado: % do CDI (ex.: 110).')" :value="old('taxa', $investimento->taxa ?? '')" />

    <flux:input name="data_aplicacao" type="date" :label="__('Data de aplicação')" :value="old('data_aplicacao', isset($investimento) ? $investimento->data_aplicacao->format('Y-m-d') : now()->format('Y-m-d'))" required />

    <flux:input name="data_vencimento" type="date" :label="__('Data de vencimento')" :value="old('data_vencimento', isset($investimento) ? $investimento->data_vencimento?->format('Y-m-d') : null)" />

    <div class="flex gap-2">
        <flux:button variant="primary" type="submit">{{ $botao }}</flux:button>
        <flux:button variant="ghost" :href="route('investimentos-renda-fixa.index')" wire:navigate>{{ __('Cancelar') }}</flux:button>
    </div>
</div>
