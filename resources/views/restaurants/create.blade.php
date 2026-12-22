<x-layouts.app title="Novo restaurante - Diário Gastronômico" activeTab="create">
    <div class="max-w-2xl mx-auto">
        <div class="mb-5">
            <a
                href="{{ route('home') }}"
                class="min-h-[44px] inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
            >
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Voltar para o diário
            </a>

            <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface mt-1">
                Novo restaurante
            </h1>
            <p class="text-sm text-on-surface-variant mt-1">
                Cadastre em poucos segundos um novo lugar na lista <strong>Quero conhecer</strong> do casal.
            </p>
        </div>

        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5 sm:p-7">
            @include('restaurants._form', [
                'action' => route('restaurants.store'),
                'method' => 'POST',
                'customCategories' => $customCategories,
                'defaultCategories' => $defaultCategories,
                'submitLabel' => 'Cadastrar restaurante',
                'cancelUrl' => route('home'),
            ])
        </section>
    </div>
</x-layouts.app>
