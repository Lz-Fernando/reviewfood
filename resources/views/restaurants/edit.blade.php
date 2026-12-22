<x-layouts.app :title="'Editar ' . $restaurant->name . ' - Diário Gastronômico'" activeTab="home">
    <div class="max-w-2xl mx-auto">
        <div class="mb-5">
            <a
                href="{{ route('restaurants.show', $restaurant) }}"
                class="min-h-[44px] inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
            >
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Voltar para detalhes
            </a>

            <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface mt-1">
                Editar restaurante
            </h1>
            <p class="text-sm text-on-surface-variant mt-1">
                Atualize as informações compartilhadas de <strong>{{ $restaurant->name }}</strong>.
            </p>
        </div>

        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5 sm:p-7">
            @include('restaurants._form', [
                'action' => route('restaurants.update', $restaurant),
                'method' => 'PATCH',
                'restaurant' => $restaurant,
                'coverPhotoUrl' => $coverPhotoUrl,
                'customCategories' => $customCategories,
                'defaultCategories' => $defaultCategories,
                'submitLabel' => 'Salvar alterações',
                'cancelUrl' => route('restaurants.show', $restaurant),
            ])
        </section>
    </div>
</x-layouts.app>
