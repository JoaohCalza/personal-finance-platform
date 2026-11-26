@php($criptomoedaSelecionada = (string) old('criptomoeda_id', $alerta->criptomoeda_id ?? ''))
@php($tipoSelecionado = old('tipo', $alerta->tipo ?? ''))

<div class="flex max-w-lg flex-col gap-6">
    <flux:select name="criptomoeda_id" :label="__('Criptomoeda')" :placeholder="__('Selecione...')" required>
        @foreach ($criptomoedas as $criptomoeda)
            <flux:select.option :value="$criptomoeda->id" :selected="$criptomoedaSelecionada === (string) $criptomoeda->id">{{ $criptomoeda->nome }} ({{ $criptomoeda->simbolo }})</flux:select.option>
        @endforeach
    </flux:select>

    <flux:select name="tipo" :label="__('Condição')" :placeholder="__('Selecione...')" required>
        <flux:select.option value="acima" :selected="$tipoSelecionado === 'acima'">{{ __('Preço acima de') }}</flux:select.option>
        <flux:select.option value="abaixo" :selected="$tipoSelecionado === 'abaixo'">{{ __('Preço abaixo de') }}</flux:select.option>
    </flux:select>

    <flux:input name="valor_alvo" type="number" step="0.01" min="0.01" :label="__('Valor alvo (R$)')" :value="old('valor_alvo', $alerta->valor_alvo ?? '')" required />

    <flux:checkbox name="ativo" value="1" :label="__('Alerta ativo')" :checked="session()->hasOldInput() ? (bool) old('ativo') : ($alerta->ativo ?? true)" />

    <div class="flex gap-2">
        <flux:button variant="primary" type="submit">{{ $botao }}</flux:button>
        <flux:button variant="ghost" :href="route('alertas.index')" wire:navigate>{{ __('Cancelar') }}</flux:button>
    </div>
</div>
