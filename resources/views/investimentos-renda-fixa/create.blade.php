<x-layouts::app :title="__('Criar investimento')">
    <div class="flex flex-col gap-6">
        <flux:heading size="xl" level="1">{{ __('Criar investimento') }}</flux:heading>

        <form method="POST" action="{{ route('investimentos-renda-fixa.store') }}">
            @csrf
            @include('investimentos-renda-fixa.form', ['botao' => __('Salvar')])
        </form>
    </div>
</x-layouts::app>
