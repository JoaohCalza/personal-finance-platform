<x-layouts::app :title="__('Alertas')">
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl" level="1">{{ __('Alertas') }}</flux:heading>
                <flux:subheading>{{ __('Seja avisado quando uma criptomoeda atingir um preço.') }}</flux:subheading>
            </div>

            <flux:button variant="primary" icon="plus" :href="route('alertas.create')" wire:navigate>
                {{ __('Novo alerta') }}
            </flux:button>
        </div>

        @include('partials.flash')

        @if ($alertas->isEmpty())
            <div class="rounded-xl border border-dashed border-zinc-300 p-10 text-center dark:border-zinc-700">
                <flux:text>{{ __('Nenhum alerta cadastrado.') }}</flux:text>
            </div>
        @else
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>{{ __('Criptomoeda') }}</flux:table.column>
                    <flux:table.column>{{ __('Condição') }}</flux:table.column>
                    <flux:table.column>{{ __('Status') }}</flux:table.column>
                    <flux:table.column align="end">{{ __('Ações') }}</flux:table.column>
                </flux:table.columns>

                <flux:table.rows>
                    @foreach ($alertas as $alerta)
                        <flux:table.row :key="$alerta->id">
                            <flux:table.cell variant="strong">{{ $alerta->criptomoeda->nome }} ({{ $alerta->criptomoeda->simbolo }})</flux:table.cell>
                            <flux:table.cell>{{ $alerta->tipo === 'acima' ? __('Acima de') : __('Abaixo de') }} R$ {{ number_format((float) $alerta->valor_alvo, 2, ',', '.') }}</flux:table.cell>
                            <flux:table.cell><flux:badge size="sm" :color="$alerta->ativo ? 'green' : 'zinc'">{{ $alerta->ativo ? __('Ativo') : __('Inativo') }}</flux:badge></flux:table.cell>
                            <flux:table.cell align="end">
                                <div class="flex justify-end gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye" :href="route('alertas.show', $alerta)" wire:navigate :aria-label="__('Ver')" />
                                    <flux:button size="sm" variant="ghost" icon="pencil-square" :href="route('alertas.edit', $alerta)" wire:navigate :aria-label="__('Editar')" />
                                    <form method="POST" action="{{ route('alertas.destroy', $alerta) }}" onsubmit="return confirm('{{ __('Excluir este alerta?') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <flux:button size="sm" variant="ghost" icon="trash" type="submit" class="text-red-500!" :aria-label="__('Excluir')" />
                                    </form>
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @endforeach
                </flux:table.rows>
            </flux:table>
        @endif
    </div>
</x-layouts::app>
