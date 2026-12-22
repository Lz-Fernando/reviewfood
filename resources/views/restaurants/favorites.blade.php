<x-layouts.app title="Favoritos - Diário Gastronômico" activeTab="favorites">
    @php
        $hasActiveFilters =
            ($search ?? '') !== '' ||
            ($selectedCategoryId ?? '') !== '' ||
            ($statusFilter ?? '') !== '' ||
            ($sort ?? 'latest') !== 'latest';

        $categoryFilterOptions = collect([['value' => '', 'label' => 'Todas as categorias']])
            ->concat(
                collect($categories ?? [])->map(fn ($category) => [
                    'value' => $category->id,
                    'label' => $category->name,
                ])
            )
            ->all();

        $statusOptions = [
            ['value' => '', 'label' => 'Todos os status'],
            ['value' => \App\Enums\RestaurantStatus::TO_VISIT->value, 'label' => 'Quero conhecer'],
            ['value' => \App\Enums\RestaurantStatus::VISITED->value, 'label' => 'Visitado'],
        ];

        $sortOptions = [
            ['value' => 'latest', 'label' => 'Mais recentes'],
            ['value' => 'best_rated', 'label' => 'Melhor nota'],
        ];
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
                Meus favoritos
            </h1>
            <p class="text-sm text-on-surface-variant mt-1">
                Sua seleção pessoal de lugares favoritos dentro do diário do grupo.
            </p>
        </div>

        @if (($totalFavoritesCount ?? 0) > 0)
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-fixed/60 text-xs font-semibold text-primary w-max">
                <span class="material-symbols-outlined text-[16px]" style="font-variation-settings: 'FILL' 1;">favorite</span>
                {{ $totalFavoritesCount }} {{ $totalFavoritesCount === 1 ? 'favorito' : 'favoritos' }}
            </span>
        @endif
    </div>

    @if (($totalFavoritesCount ?? 0) === 0)
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
            <span class="material-symbols-outlined text-primary/70 text-[44px] mb-3" style="font-variation-settings: 'FILL' 1;">favorite</span>
            <h2 class="font-display text-xl font-semibold text-on-surface mb-2">
                Você ainda não marcou favoritos
            </h2>
            <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                Abra a página de detalhes de qualquer restaurante do grupo e toque em <strong>Favorito</strong> para guardá-lo na sua lista pessoal.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('home') }}"
                    class="min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors inline-flex items-center gap-2"
                >
                    <span class="material-symbols-outlined text-[18px]">explore</span>
                    Explorar restaurantes
                </a>
            </div>
        </section>
    @else
        <!-- Barra de Busca, Categoria, Status e Ordenação (TEL-09 / Seção 7.3) -->
        <section class="mb-6 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-4">
            <form method="GET" action="{{ route('restaurants.favorites') }}" autocomplete="off" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-4">
                    <label for="fav-q" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Buscar por nome
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[20px] text-outline absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                            search
                        </span>
                        <input
                            id="fav-q"
                            name="q"
                            type="text"
                            autocomplete="off"
                            value="{{ $search }}"
                            placeholder="Buscar nos meus favoritos..."
                            class="w-full min-h-[44px] pl-10 pr-10 py-2.5 bg-surface-container-lowest border border-outline-variant rounded-lg text-base text-on-surface placeholder:text-outline/70 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors"
                        />
                        @if ($search !== '')
                            <button
                                type="submit"
                                aria-label="Pesquisar"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-md text-primary hover:bg-primary-fixed/40 inline-flex items-center justify-center cursor-pointer"
                            >
                                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                            </button>
                        @endif
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="fav-category" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Categoria
                    </label>
                    <x-custom-select
                        id="fav-category"
                        name="category"
                        placeholder="Todas as categorias"
                        :searchable="true"
                        search-placeholder="Filtrar categoria..."
                        :options="$categoryFilterOptions"
                        :value="$selectedCategoryId"
                        :submit-on-change="true"
                    />
                </div>

                <div class="lg:col-span-3">
                    <label for="fav-status" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Status
                    </label>
                    <x-custom-select
                        id="fav-status"
                        name="status"
                        placeholder="Todos os status"
                        :options="$statusOptions"
                        :value="$statusFilter"
                        :submit-on-change="true"
                    />
                </div>

                <div class="lg:col-span-2">
                    <label for="fav-sort" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Ordenar por
                    </label>
                    <x-custom-select
                        id="fav-sort"
                        name="sort"
                        placeholder="Mais recentes"
                        :options="$sortOptions"
                        :value="$sort"
                        :submit-on-change="true"
                    />
                </div>
            </form>

            @if ($hasActiveFilters)
                <div class="mt-3 pt-3 border-t border-outline-variant/25 flex items-center justify-between gap-2 text-xs">
                    <span class="text-on-surface-variant">
                        Exibindo {{ $restaurants->total() }} {{ $restaurants->total() === 1 ? 'resultado' : 'resultados' }}
                    </span>
                    <a href="{{ route('restaurants.favorites') }}" class="font-semibold text-primary hover:underline inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">close</span>
                        Limpar filtros
                    </a>
                </div>
            @endif
        </section>

        @if ($restaurants->isEmpty())
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
                <span class="material-symbols-outlined text-outline text-[40px] mb-2">search_off</span>
                <h2 class="font-display text-xl font-semibold text-on-surface mb-1">
                    Nenhum favorito encontrado
                </h2>
                <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                    Nenhum dos seus lugares favoritos corresponde aos filtros aplicados.
                </p>
                <div class="mt-5">
                    <a
                        href="{{ route('restaurants.favorites') }}"
                        class="min-h-[44px] px-5 py-2.5 rounded-lg bg-surface-container text-on-surface text-sm font-semibold hover:bg-surface-container-high transition-colors inline-flex items-center gap-2"
                    >
                        Limpar busca e filtros
                    </a>
                </div>
            </section>
        @else
            <section aria-label="Lista de favoritos pessoais" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($restaurants as $restaurant)
                    @php
                        $cardCoverUrl = $restaurant->coverPhotoUrl();
                        $isVisited = $restaurant->status === \App\Enums\RestaurantStatus::VISITED;
                        $score = $restaurant->consolidated_score !== null ? (float) $restaurant->consolidated_score : null;
                    @endphp
                    <a
                        href="{{ route('restaurants.show', $restaurant) }}"
                        class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 overflow-hidden memory-card-shadow group flex flex-col transition-transform hover:-translate-y-0.5 duration-300"
                    >
                        <div class="relative w-full aspect-[4/3] overflow-hidden bg-surface-container">
                            @if ($cardCoverUrl)
                                <img
                                    src="{{ $cardCoverUrl }}"
                                    alt="Foto de {{ $restaurant->name }}"
                                    loading="lazy"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                />
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-primary-fixed/75 via-secondary-container/70 to-surface-container-low flex items-center justify-center">
                                    <span class="w-12 h-12 rounded-full bg-surface-container-lowest/75 text-primary flex items-center justify-center shadow-xs">
                                        <span class="material-symbols-outlined text-[26px]">restaurant</span>
                                    </span>
                                </div>
                            @endif

                            <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full bg-surface/95 backdrop-blur-sm text-[11px] font-semibold text-on-surface inline-flex items-center gap-1 shadow-xs">
                                <span class="material-symbols-outlined text-[14px] text-primary">{{ $isVisited ? 'check_circle' : 'explore' }}</span>
                                {{ $isVisited ? 'Visitado' : 'Quero conhecer' }}
                            </span>

                            <span class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-surface/95 backdrop-blur-sm text-primary flex items-center justify-center shadow-xs">
                                <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">favorite</span>
                            </span>
                        </div>

                        <div class="p-4 sm:p-5 flex flex-col gap-1.5 flex-1">
                            <h2 class="font-display text-xl font-semibold text-on-surface group-hover:text-primary transition-colors line-clamp-2">
                                {{ $restaurant->name }}
                            </h2>

                            <div class="flex flex-wrap items-center gap-2 mt-1">
                                @if ($restaurant->category)
                                    <span class="inline-block px-2.5 py-1 bg-secondary-container text-on-secondary-container text-xs font-medium rounded-md">
                                        {{ $restaurant->category->name }}
                                    </span>
                                @endif

                                @if ($score !== null)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-primary/10 text-primary text-xs font-bold">
                                        <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                        {{ number_format($score, 1, ',', '.') }}
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs text-on-surface-variant mt-auto pt-3">
                                @if ($isVisited)
                                    {{ $restaurant->visits_count }} {{ $restaurant->visits_count === 1 ? 'visita registrada' : 'visitas registradas' }}
                                @else
                                    Na lista para conhecer
                                @endif
                            </p>
                        </div>
                    </a>
                @endforeach
            </section>

            @if ($restaurants->hasPages())
                <div class="mt-6">
                    {{ $restaurants->links() }}
                </div>
            @endif
        @endif
    @endif
</x-layouts.app>
