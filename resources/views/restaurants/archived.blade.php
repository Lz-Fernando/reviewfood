<x-layouts.app title="Restaurantes arquivados - Diário Gastronômico" activeTab="profile">
    <div class="mb-6">
        <a
            href="{{ route('profile.index') }}"
            class="min-h-[44px] inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
        >
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Voltar para o perfil
        </a>

        <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface mt-1">
            Restaurantes arquivados
        </h1>
        <p class="text-sm text-on-surface-variant mt-1">
            Lugares com histórico de visitas que foram ocultados das listas ativas do casal. Você pode restaurá-los a qualquer momento.
        </p>
    </div>

    @if ($restaurants->isEmpty())
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
            <span class="material-symbols-outlined text-outline text-[42px] mb-2">archive</span>
            <h2 class="font-display text-xl font-semibold text-on-surface mb-1">
                Nenhum restaurante arquivado
            </h2>
            <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                Quando vocês arquivarem um restaurante que já possui visitas registradas, ele aparecerá aqui com todas as memórias preservadas.
            </p>
        </section>
    @else
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow divide-y divide-outline-variant/30 overflow-hidden">
            @foreach ($restaurants as $restaurant)
                @php
                    $thumbUrl = $restaurant->coverPhotoUrl();
                @endphp
                <article class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <a href="{{ route('restaurants.show', $restaurant) }}" class="flex items-center gap-4 min-w-0 group">
                        @if ($thumbUrl)
                            <img
                                src="{{ $thumbUrl }}"
                                alt="Foto de {{ $restaurant->name }}"
                                class="w-16 h-16 rounded-xl object-cover border border-outline-variant/30 shrink-0"
                            />
                        @else
                            <div class="w-16 h-16 rounded-xl bg-primary-fixed/60 text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[26px]">restaurant</span>
                            </div>
                        @endif

                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display text-lg font-semibold text-on-surface group-hover:text-primary transition-colors truncate">
                                    {{ $restaurant->name }}
                                </h2>
                                @if ($restaurant->category)
                                    <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-xs font-medium">
                                        {{ $restaurant->category->name }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-on-surface-variant mt-1">
                                {{ $restaurant->visits_count }} visita(s) · Arquivado em {{ $restaurant->archived_at?->format('d/m/Y') }}
                            </p>
                        </div>
                    </a>

                    <div class="flex items-center gap-2 shrink-0">
                        <a
                            href="{{ route('restaurants.show', $restaurant) }}"
                            class="min-h-[44px] px-3.5 py-2 rounded-lg bg-surface-container text-on-surface text-xs font-semibold hover:bg-surface-container-high transition-colors inline-flex items-center justify-center"
                        >
                            Ver detalhes
                        </a>

                        <form
                            method="POST"
                            action="{{ route('restaurants.restore', $restaurant) }}"
                            novalidate
                            autocomplete="off"
                            data-ajax-form
                        >
                            @csrf
                            <button
                                type="submit"
                                class="min-h-[44px] px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <span class="material-symbols-outlined text-[16px]">unarchive</span>
                                Restaurar
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </section>

        @if ($restaurants->hasPages())
            <div class="mt-6">
                {{ $restaurants->links() }}
            </div>
        @endif
    @endif
</x-layouts.app>
