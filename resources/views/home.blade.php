<x-layouts.app title="Quero conhecer - Diário Gastronômico" activeTab="home">
    @php
        $hasActiveFilters = ($search ?? '') !== '' || ($selectedCategoryId ?? '') !== '' || ($sort ?? 'latest') !== 'latest';

        $categoryFilterOptions = collect([['value' => '', 'label' => 'Todas as categorias']])
            ->concat(
                collect($categories ?? [])->map(fn ($category) => [
                    'value' => $category->id,
                    'label' => $category->name,
                ])
            )
            ->all();

        $sortOptions = [
            ['value' => 'latest', 'label' => 'Mais recentes'],
            ['value' => 'oldest', 'label' => 'Mais antigos'],
        ];
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
                Quero conhecer
            </h1>
            <p class="text-sm text-on-surface-variant mt-1">
                Sua lista compartilhada de lugares para viver novas experiências gastronômicas.
            </p>
        </div>

        @if (($totalToVisitCount ?? 0) > 0)
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface-variant w-max">
                <span class="material-symbols-outlined text-[16px] text-primary">explore</span>
                {{ $totalToVisitCount }} {{ $totalToVisitCount === 1 ? 'lugar na lista' : 'lugares na lista' }}
            </span>
        @endif
    </div>

    @if (($memberCount ?? 0) < 2)
        <section class="mb-6 bg-primary-fixed/40 border border-outline-variant/60 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-primary text-[26px] mt-0.5">favorite</span>
                <div>
                    <h2 class="font-display text-lg font-semibold text-on-surface">
                        Convide seu(sua) parceiro(a)
                    </h2>
                    <p class="text-sm text-on-surface-variant mt-0.5">
                        Você está no seu espaço individual. Vincule a conta do casal para registrar visitas e avaliações secretas juntos.
                    </p>
                </div>
            </div>
            <a
                href="{{ route('partner.index') }}"
                class="min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors inline-flex items-center justify-center shrink-0"
            >
                Gerenciar vínculo
            </a>
        </section>
    @endif

    @if (($totalToVisitCount ?? 0) === 0)
        <!-- Estado vazio quando o grupo ainda não tem nenhum restaurante em Quero conhecer -->
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
            <span class="material-symbols-outlined text-primary/70 text-[44px] mb-3">explore</span>
            <h2 class="font-display text-xl font-semibold text-on-surface mb-2">
                Nenhum restaurante cadastrado ainda
            </h2>
            <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                Comece adicionando os lugares que vocês desejam conhecer juntos pelo botão <strong>+</strong> ou abaixo.
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <a
                    href="{{ route('restaurants.create') }}"
                    class="min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors inline-flex items-center gap-2"
                >
                    <span class="material-symbols-outlined text-[18px]">add</span>
                    Cadastrar restaurante
                </a>
                <a
                    href="{{ route('profile.index') }}"
                    class="min-h-[44px] px-5 py-2.5 bg-surface-container text-on-surface text-sm font-medium rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors inline-flex items-center gap-2"
                >
                    <span class="material-symbols-outlined text-[18px]">person</span>
                    Ir para Perfil
                </a>
            </div>
        </section>
    @else
        <!-- Barra de Busca, Filtro de Categoria e Ordenação (TEL-03 / Seção 7.3) -->
        <section class="mb-6 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-4">
            <form method="GET" action="{{ route('home') }}" autocomplete="off" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <!-- Busca por nome -->
                <div class="md:col-span-6">
                    <label for="filter-q" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Buscar por nome
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[20px] text-outline absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                            search
                        </span>
                        <input
                            id="filter-q"
                            name="q"
                            type="text"
                            autocomplete="off"
                            value="{{ $search }}"
                            placeholder="Buscar restaurante..."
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

                <!-- Filtro unificado de categoria -->
                <div class="md:col-span-3">
                    <label for="filter-category" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Categoria
                    </label>
                    <x-custom-select
                        id="filter-category"
                        name="category"
                        placeholder="Todas as categorias"
                        :searchable="true"
                        search-placeholder="Filtrar categoria..."
                        :options="$categoryFilterOptions"
                        :value="$selectedCategoryId"
                        :submit-on-change="true"
                    />
                </div>

                <!-- Ordenação -->
                <div class="md:col-span-3">
                    <label for="filter-sort" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Ordenar por
                    </label>
                    <x-custom-select
                        id="filter-sort"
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
                    <a href="{{ route('home') }}" class="font-semibold text-primary hover:underline inline-flex items-center gap-1">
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
                    Nenhum restaurante encontrado
                </h2>
                <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                    Não encontramos lugares na lista <strong>Quero conhecer</strong> com os filtros informados.
                </p>
                <div class="mt-5">
                    <a
                        href="{{ route('home') }}"
                        class="min-h-[44px] px-5 py-2.5 rounded-lg bg-surface-container text-on-surface text-sm font-semibold hover:bg-surface-container-high transition-colors inline-flex items-center gap-2"
                    >
                        Limpar busca e filtros
                    </a>
                </div>
            </section>
        @else
            <!-- Grid de Cards Enxutos: foto, nome e categoria (RF-NAV-004) -->
            <section aria-label="Lista Quero conhecer" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($restaurants as $restaurant)
                    @php
                        $cardCoverUrl = $restaurant->coverPhotoUrl();
                        $cardPref = $restaurant->preferences->first();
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
                                <div class="w-full h-full bg-gradient-to-br from-primary-fixed/75 via-secondary-container/70 to-surface-container-low flex flex-col items-center justify-center p-4 text-center">
                                    <span class="w-12 h-12 rounded-full bg-surface-container-lowest/75 text-primary flex items-center justify-center shadow-xs">
                                        <span class="material-symbols-outlined text-[26px]">restaurant</span>
                                    </span>
                                </div>
                            @endif

                            @if ($cardPref?->favorite)
                                <span class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-surface-container-lowest/90 backdrop-blur-sm text-primary flex items-center justify-center shadow-xs" title="Marcado como Favorito">
                                    <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">favorite</span>
                                </span>
                            @elseif ($cardPref?->would_not_return)
                                <span class="absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-surface-container-lowest/90 backdrop-blur-sm text-error flex items-center justify-center shadow-xs" title="Não voltaria">
                                    <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">thumb_down</span>
                                </span>
                            @endif
                        </div>

                        <div class="p-4 sm:p-5 flex flex-col gap-1.5 flex-1">
                            <h2 class="font-display text-xl font-semibold text-on-surface group-hover:text-primary transition-colors line-clamp-2">
                                {{ $restaurant->name }}
                            </h2>

                            @if ($restaurant->category)
                                <span class="inline-block px-2.5 py-1 bg-secondary-container text-on-secondary-container text-xs font-medium rounded-md w-max mt-1">
                                    {{ $restaurant->category->name }}
                                </span>
                            @endif

                            <p class="text-xs text-on-surface-variant mt-auto pt-3">
                                Adicionado {{ $restaurant->created_at->diffForHumans() }}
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
