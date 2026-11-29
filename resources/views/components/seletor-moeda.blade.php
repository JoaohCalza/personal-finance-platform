@props(['moeda'])

<flux:button.group {{ $attributes }}>
    <flux:button size="sm" :variant="$moeda === 'brl' ? 'primary' : 'outline'" :href="request()->fullUrlWithQuery(['moeda' => 'brl'])" wire:navigate>BRL</flux:button>
    <flux:button size="sm" :variant="$moeda === 'usd' ? 'primary' : 'outline'" :href="request()->fullUrlWithQuery(['moeda' => 'usd'])" wire:navigate>USD</flux:button>
</flux:button.group>
