<div class="flex max-w-lg flex-col gap-6">
    <flux:input name="nome" :label="__('Nome')" :value="old('nome', $criptomoeda->nome ?? '')" maxlength="255" required autofocus />
    <flux:input name="simbolo" :label="__('Símbolo')" :value="old('simbolo', $criptomoeda->simbolo ?? '')" maxlength="20" required />
    <flux:input name="api_id" :label="__('ID na API')" :description="__('Identificador usado para consultar a cotação (ex.: bitcoin).')" :value="old('api_id', $criptomoeda->api_id ?? '')" maxlength="255" required />

    <div class="flex gap-2">
        <flux:button variant="primary" type="submit">{{ $botao }}</flux:button>
        <flux:button variant="ghost" :href="route('criptomoedas.index')" wire:navigate>{{ __('Cancelar') }}</flux:button>
    </div>
</div>
