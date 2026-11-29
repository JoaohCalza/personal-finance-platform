<x-layouts::app :title="__('Dashboard')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Olá, :nome', ['nome' => auth()->user()->name]) }}</flux:heading>
            <flux:subheading>{{ __('Resumo de :mes', ['mes' => now()->locale('pt_BR')->translatedFormat('F \d\e Y')]) }}</flux:subheading>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <flux:card>
                <flux:text>{{ __('Receitas do mês') }}</flux:text>
                <flux:heading size="xl" class="mt-1 text-green-600! dark:text-green-400!"><x-moeda :valor="$mes['receitas']" /></flux:heading>
            </flux:card>
            <flux:card>
                <flux:text>{{ __('Despesas do mês') }}</flux:text>
                <flux:heading size="xl" class="mt-1 text-red-600! dark:text-red-400!"><x-moeda :valor="$mes['despesas']" /></flux:heading>
            </flux:card>
            <flux:card>
                <flux:text>{{ __('Saldo do mês') }}</flux:text>
                <flux:heading size="xl" class="mt-1"><x-moeda :valor="$mes['saldo']" /></flux:heading>
                <flux:text size="sm" class="mt-1">{{ __('Saldo disponível total:') }} <x-moeda :valor="$saldoDisponivel" /></flux:text>
            </flux:card>
            <flux:card>
                <flux:text>{{ __('Patrimônio investido') }}</flux:text>
                <flux:heading size="xl" class="mt-1">
                    <x-moeda :valor="$criptoEmReais['valor_atual'] !== null && $rendaFixa['valor_atual'] !== null ? $criptoEmReais['valor_atual'] + $rendaFixa['valor_atual'] : null" />
                </flux:heading>
                <flux:text size="sm" class="mt-1">{{ __('Aplicado:') }} <x-moeda :valor="$criptoEmReais['valor_investido'] + $rendaFixa['valor_aplicado']" /></flux:text>
            </flux:card>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <flux:card class="flex flex-col gap-4 lg:col-span-2">
                <div class="flex items-center justify-between">
                    <flux:heading size="lg">{{ __('Criptomoedas') }}</flux:heading>
                    <div class="flex items-center gap-2">
                        <x-seletor-moeda :moeda="$cripto['moeda']" />
                        <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('investimentos.index')" wire:navigate>{{ __('Ver carteira') }}</flux:button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 rounded-lg bg-zinc-50 p-3 dark:bg-white/5">
                    <div>
                        <flux:text size="sm">{{ __('Lucro realizado no mês') }}</flux:text>
                        <flux:heading><x-moeda :valor="$lucroRealizado['periodo']" sinal colorido /></flux:heading>
                    </div>
                    <div>
                        <flux:text size="sm">{{ __('Lucro realizado total') }}</flux:text>
                        <flux:heading><x-moeda :valor="$lucroRealizado['total']" sinal colorido /></flux:heading>
                    </div>
                </div>

                @if ($cripto['posicoes'] === [])
                    <flux:text>{{ __('Nenhuma posição aberta. Registre uma compra em Operações.') }}</flux:text>
                @else
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <flux:text size="sm">{{ __('Investido') }}</flux:text>
                            <flux:heading><x-moeda :valor="$cripto['valor_investido']" :moeda="$cripto['moeda']" /></flux:heading>
                        </div>
                        <div>
                            <flux:text size="sm">{{ __('Valor atual') }}</flux:text>
                            <flux:heading><x-moeda :valor="$cripto['valor_atual']" :moeda="$cripto['moeda']" /></flux:heading>
                        </div>
                        <div>
                            <flux:text size="sm">{{ __('Resultado em aberto') }}</flux:text>
                            <flux:heading><x-moeda :valor="$cripto['resultado']" :moeda="$cripto['moeda']" sinal colorido /> <x-variacao :valor="$cripto['resultado_percentual']" class="text-sm" /></flux:heading>
                        </div>
                    </div>

                    <flux:table>
                        <flux:table.columns>
                            <flux:table.column>{{ __('Ativo') }}</flux:table.column>
                            <flux:table.column>{{ __('Quantidade') }}</flux:table.column>
                            <flux:table.column>{{ __('Cotação agora') }}</flux:table.column>
                            <flux:table.column>{{ __('24h') }}</flux:table.column>
                            <flux:table.column>{{ __('Sua posição') }}</flux:table.column>
                            <flux:table.column align="end">{{ __('Resultado') }}</flux:table.column>
                        </flux:table.columns>
                        <flux:table.rows>
                            @foreach ($cripto['posicoes'] as $posicao)
                                <flux:table.row>
                                    <flux:table.cell variant="strong">{{ $posicao['ativo']->criptomoeda->simbolo }} <span class="font-normal text-zinc-500">· {{ $posicao['ativo']->carteira->nome }}</span></flux:table.cell>
                                    <flux:table.cell>{{ rtrim(rtrim(number_format($posicao['quantidade'], 8, ',', '.'), '0'), ',') }}</flux:table.cell>
                                    <flux:table.cell><x-moeda :valor="$posicao['preco_atual']" :moeda="$cripto['moeda']" /></flux:table.cell>
                                    <flux:table.cell><x-variacao :valor="$posicao['variacao_24h']" /></flux:table.cell>
                                    <flux:table.cell><x-moeda :valor="$posicao['valor_atual']" :moeda="$cripto['moeda']" class="font-medium" /></flux:table.cell>
                                    <flux:table.cell align="end">
                                        <x-moeda :valor="$posicao['resultado']" :moeda="$cripto['moeda']" sinal colorido />
                                        <x-variacao :valor="$posicao['resultado_percentual']" class="block text-xs" />
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforeach
                        </flux:table.rows>
                    </flux:table>
                @endif
            </flux:card>

            <div class="flex flex-col gap-4">
                <flux:card class="flex flex-col gap-3">
                    <div class="flex items-center justify-between">
                        <flux:heading size="lg">{{ __('Renda fixa') }}</flux:heading>
                        <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('investimentos-renda-fixa.index')" wire:navigate>{{ __('Ver') }}</flux:button>
                    </div>
                    <div class="flex justify-between"><flux:text>{{ __('Aplicado') }}</flux:text><x-moeda :valor="$rendaFixa['valor_aplicado']" /></div>
                    <div class="flex justify-between"><flux:text>{{ __('Valor atual (estimado)') }}</flux:text><x-moeda :valor="$rendaFixa['valor_atual']" class="font-medium" /></div>
                    <div class="flex justify-between">
                        <flux:text>{{ __('Rendimento') }}</flux:text>
                        <span><x-moeda :valor="$rendaFixa['rendimento']" sinal colorido /> <x-variacao :valor="$rendaFixa['rendimento_percentual']" class="text-xs" /></span>
                    </div>

                    @if ($rendaFixa['investimentos'] !== [])
                        <flux:separator />
                        @foreach ($rendaFixa['investimentos'] as $item)
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <flux:text variant="strong">{{ \App\Models\InvestimentoRendaFixa::TIPOS[$item['investimento']->tipo] ?? $item['investimento']->tipo }}</flux:text>
                                    <flux:text size="sm">{{ $item['investimento']->rentabilidadeFormatada() }}</flux:text>
                                </div>
                                <div class="text-end">
                                    <x-moeda :valor="$item['valor_atual']" class="block" />
                                    <x-variacao :valor="$item['rendimento_percentual']" class="text-xs" />
                                </div>
                            </div>
                        @endforeach
                    @endif

                    <flux:separator />
                    <div class="flex justify-between"><flux:text>{{ __('CDI (a.a.)') }}</flux:text><span>{{ $cdiAnual !== null ? number_format($cdiAnual, 2, ',', '.').'%' : '—' }}</span></div>
                    <div class="flex justify-between"><flux:text>{{ __('Meta Selic (a.a.)') }}</flux:text><span>{{ $selicMeta !== null ? number_format($selicMeta, 2, ',', '.').'%' : '—' }}</span></div>
                </flux:card>

                <flux:card class="flex flex-col gap-3">
                    <flux:heading size="lg">{{ __('Alertas disparados') }}</flux:heading>
                    @forelse ($notificacoes as $notificacao)
                        <div>
                            <flux:text variant="strong">{{ $notificacao->data['mensagem'] ?? '' }}</flux:text>
                            <flux:text size="sm">{{ $notificacao->created_at->format('d/m/Y H:i') }}</flux:text>
                        </div>
                    @empty
                        <flux:text>{{ __('Nenhum alerta disparado ainda.') }}</flux:text>
                    @endforelse
                </flux:card>
            </div>
        </div>

        <flux:card class="flex flex-col gap-4">
            <div class="flex items-center justify-between">
                <flux:heading size="lg">{{ __('Últimas movimentações') }}</flux:heading>
                <flux:button size="sm" variant="ghost" icon-trailing="arrow-right" :href="route('movimentacoes.index')" wire:navigate>{{ __('Ver todas') }}</flux:button>
            </div>

            @if ($ultimasMovimentacoes->isEmpty())
                <flux:text>{{ __('Nenhuma movimentação cadastrada.') }}</flux:text>
            @else
                <flux:table>
                    <flux:table.rows>
                        @foreach ($ultimasMovimentacoes as $movimentacao)
                            <flux:table.row :key="$movimentacao->id">
                                <flux:table.cell>{{ $movimentacao->data_movimentacao->format('d/m/Y') }}</flux:table.cell>
                                <flux:table.cell variant="strong">{{ $movimentacao->descricao ?: $movimentacao->categoria->nome }}</flux:table.cell>
                                <flux:table.cell>{{ $movimentacao->categoria->nome }}</flux:table.cell>
                                <flux:table.cell align="end" @class(['text-green-600 dark:text-green-400' => $movimentacao->tipo === 'receita', 'text-red-600 dark:text-red-400' => $movimentacao->tipo === 'despesa'])>
                                    {{ $movimentacao->tipo === 'receita' ? '+' : '−' }}R$ {{ number_format((float) $movimentacao->valor, 2, ',', '.') }}
                                </flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
