<x-layouts::app :title="__('Editar investimento')">
    <div class="flex flex-col gap-6">
        <div>
            <flux:heading size="xl" level="1">{{ __('Editar investimento') }}</flux:heading>
            <flux:subheading>{{ \App\Models\InvestimentoRendaFixa::TIPOS[$investimento->tipo] ?? $investimento->tipo }}</flux:subheading>
        </div>

        <form method="POST" action="{{ route('investimentos-renda-fixa.update', $investimento) }}">
            @csrf
            @method('PUT')
            @include('investimentos-renda-fixa.form', ['botao' => __('Atualizar')])
        </form>
    </div>
</x-layouts::app>
