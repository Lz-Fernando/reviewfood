<x-layouts.app title="Visitados - Diário Gastronômico" activeTab="visited">
    @php
        $hasActiveFilters =
            ($search ?? '') !== '' ||
            ($selectedCategoryId ?? '') !== '' ||
            ($minScore ?? '') !== '' ||
            ($selectedTagId ?? '') !== '' ||
            ($ticketRange ?? '') !== '' ||
            ($preferenceFilter ?? '') !== '' ||
            ($sort ?? 'latest') !== 'latest';

        $categoryFilterOptions = collect([['value' => '', 'label' => 'Todas as categorias']])
            ->concat(
                collect($categories ?? [])->map(fn ($category) => [
                    'value' => $category->id,
                    'label' => $category->name,
                ])
            )
            ->all();

        $minScoreOptions = [
            ['value' => '', 'label' => 'Qualquer nota'],
            ['value' => '9', 'label' => 'Nota 9,0+ (Excelente)'],
            ['value' => '8', 'label' => 'Nota 8,0+ (Muito bom)'],
            ['value' => '7', 'label' => 'Nota 7,0+ (Bom)'],
            ['value' => '5', 'label' => 'Nota 5,0+'],
        ];

        $tagFilterOptions = collect([['value' => '', 'label' => 'Todas as tags']])
            ->concat(
                collect($tags ?? [])->map(fn ($tag) => [
                    'value' => $tag->id,
                    'label' => $tag->name,
                ])
            )
            ->all();

        $ticketOptions = [
            ['value' => '', 'label' => 'Qualquer faixa'],
            ['value' => 'up_to_80', 'label' => 'Até R$ 80 / pessoa'],
            ['value' => '80_to_150', 'label' => 'R$ 80 a R$ 150 / pessoa'],
            ['value' => '150_to_250', 'label' => 'R$ 150 a R$ 250 / pessoa'],
            ['value' => 'above_250', 'label' => 'Acima de R$ 250 / pessoa'],
        ];

        $preferenceOptions = [
            ['value' => '', 'label' => 'Todas as preferências'],
            ['value' => 'favorite', 'label' => 'Meus favoritos'],
            ['value' => 'would_not_return', 'label' => 'Não voltaria'],
        ];

        $sortOptions = [
            ['value' => 'latest', 'label' => 'Mais recente (última visita)'],
            ['value' => 'oldest', 'label' => 'Mais antigo'],
            ['value' => 'best_rated', 'label' => 'Melhor nota'],
        ];
    @endphp

    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
                Visitados
            </h1>
            <p class="text-sm text-on-surface-variant mt-1">
                Relembre os sabores, notas e momentos que vocês já viveram juntos.
            </p>
        </div>

        @if (($totalVisitedCount ?? 0) > 0)
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface-variant w-max">
                <span class="material-symbols-outlined text-[16px] text-primary">restaurant</span>
                {{ $totalVisitedCount }} {{ $totalVisitedCount === 1 ? 'lugar visitado' : 'lugares visitados' }}
            </span>
        @endif
    </div>

    @if (($totalVisitedCount ?? 0) === 0)
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
            <span class="material-symbols-outlined text-primary/70 text-[44px] mb-3">restaurant</span>
            <h2 class="font-display text-xl font-semibold text-on-surface mb-2">
                Nenhum restaurante visitado ainda
            </h2>
            <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                Assim que o casal registrar a primeira visita em um restaurante da lista <strong>Quero conhecer</strong>, ele passará a aparecer aqui com notas e histórico.
            </p>
            <div class="mt-6">
                <a
                    href="{{ route('home') }}"
                    class="min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors inline-flex items-center gap-2"
                >
                    <span class="material-symbols-outlined text-[18px]">explore</span>
                    Ver lista Quero conhecer
                </a>
            </div>
        </section>
    @else
        <!-- Painel de Busca e Filtros Completos (TEL-08 / Seção 7.3) -->
        <section class="mb-6 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-4">
            <form method="GET" action="{{ route('restaurants.visited') }}" autocomplete="off" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
                <div class="sm:col-span-2 lg:col-span-5">
                    <label for="visited-q" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Buscar por nome
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[20px] text-outline absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                            search
                        </span>
                        <input
                            id="visited-q"
                            name="q"
                            type="text"
                            autocomplete="off"
                            value="{{ $search }}"
                            placeholder="Buscar restaurante visitado..."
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

                <div class="lg:col-span-4">
                    <label for="visited-category" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Categoria
                    </label>
                    <x-custom-select
                        id="visited-category"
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
                    <label for="visited-sort" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Ordenar por
                    </label>
                    <x-custom-select
                        id="visited-sort"
                        name="sort"
                        placeholder="Mais recente"
                        :options="$sortOptions"
                        :value="$sort"
                        :submit-on-change="true"
                    />
                </div>

                <div class="lg:col-span-3">
                    <label for="visited-min-score" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Nota mínima
                    </label>
                    <x-custom-select
                        id="visited-min-score"
                        name="min_score"
                        placeholder="Qualquer nota"
                        :options="$minScoreOptions"
                        :value="$minScore"
                        :submit-on-change="true"
                    />
                </div>

                <div class="lg:col-span-3">
                    <label for="visited-tag" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Tag da visita
                    </label>
                    <x-custom-select
                        id="visited-tag"
                        name="tag"
                        placeholder="Todas as tags"
                        :searchable="true"
                        search-placeholder="Filtrar tag..."
                        :options="$tagFilterOptions"
                        :value="$selectedTagId"
                        :submit-on-change="true"
                    />
                </div>

                <div class="lg:col-span-3">
                    <label for="visited-ticket" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Ticket médio
                    </label>
                    <x-custom-select
                        id="visited-ticket"
                        name="ticket"
                        placeholder="Qualquer faixa"
                        :options="$ticketOptions"
                        :value="$ticketRange"
                        :submit-on-change="true"
                    />
                </div>

                <div class="lg:col-span-3">
                    <label for="visited-preference" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Minha preferência
                    </label>
                    <x-custom-select
                        id="visited-preference"
                        name="preference"
                        placeholder="Todas as preferências"
                        :options="$preferenceOptions"
                        :value="$preferenceFilter"
                        :submit-on-change="true"
                    />
                </div>
            </form>

            @if ($hasActiveFilters)
                <div class="mt-3 pt-3 border-t border-outline-variant/25 flex items-center justify-between gap-2 text-xs">
                    <span class="text-on-surface-variant">
                        Exibindo {{ $restaurants->total() }} {{ $restaurants->total() === 1 ? 'resultado' : 'resultados' }}
                    </span>
                    <a href="{{ route('restaurants.visited') }}" class="font-semibold text-primary hover:underline inline-flex items-center gap-1">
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
                    Nenhum lugar visitado corresponde aos filtros aplicados no momento.
                </p>
                <div class="mt-5">
                    <a
                        href="{{ route('restaurants.visited') }}"
                        class="min-h-[44px] px-5 py-2.5 rounded-lg bg-surface-container text-on-surface text-sm font-semibold hover:bg-surface-container-high transition-colors inline-flex items-center gap-2"
                    >
                        Limpar busca e filtros
                    </a>
                </div>
            </section>
        @else
            <!-- Lista Única de Visitados (RF-NAV-006 / docs/design/visitados) -->
            <section aria-label="Lista de restaurantes visitados" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($restaurants as $restaurant)
                    @php
                        $cardCoverUrl = $restaurant->coverPhotoUrl();
                        $cardPref = $restaurant->preferences->first();
                        $score = $restaurant->consolidated_score !== null ? (float) $restaurant->consolidated_score : null;
                        $ticket = $restaurant->average_ticket_per_person !== null ? (float) $restaurant->average_ticket_per_person : null;
                        $lastVisitFormatted = $restaurant->last_visit_date
                            ? \Illuminate\Support\Carbon::parse($restaurant->last_visit_date)->format('d/m/Y')
                            : 'Não informado';
                    @endphp
                    <a
                        href="{{ route('restaurants.show', $restaurant) }}"
                        class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 p-3.5 memory-card-shadow group flex flex-col gap-3 transition-transform hover:-translate-y-0.5 duration-300"
                    >
                        <div class="relative w-full aspect-[4/3] rounded-xl overflow-hidden bg-surface-container">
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

                            <!-- Badge de Nota Consolidada (ou Não informado) -->
                            <div class="absolute top-2.5 right-2.5 bg-surface/95 backdrop-blur-sm px-2.5 py-1 rounded-lg flex items-center gap-1 shadow-xs">
                                <span class="material-symbols-outlined text-primary text-[16px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                @if ($score !== null)
                                    <span class="text-xs font-bold text-on-surface">
                                        {{ number_format($score, 1, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-[11px] font-medium text-on-surface-variant">
                                        Não informado
                                    </span>
                                @endif
                            </div>

                            @if ($cardPref?->favorite)
                                <span class="absolute top-2.5 left-2.5 w-8 h-8 rounded-full bg-surface/95 backdrop-blur-sm text-primary flex items-center justify-center shadow-xs" title="Favorito">
                                    <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">favorite</span>
                                </span>
                            @elseif ($cardPref?->would_not_return)
                                <span class="absolute top-2.5 left-2.5 w-8 h-8 rounded-full bg-surface/95 backdrop-blur-sm text-error flex items-center justify-center shadow-xs" title="Não voltaria">
                                    <span class="material-symbols-outlined text-[18px]" style="font-variation-settings: 'FILL' 1;">thumb_down</span>
                                </span>
                            @endif
                        </div>

                        <div class="px-1 flex flex-col gap-1.5 flex-1">
                            <h2 class="font-display text-lg sm:text-xl font-semibold text-on-surface group-hover:text-primary transition-colors line-clamp-2">
                                {{ $restaurant->name }}
                            </h2>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($restaurant->category)
                                    <span class="inline-block px-2.5 py-0.5 bg-primary-fixed/50 text-primary text-xs font-medium rounded-full">
                                        {{ $restaurant->category->name }}
                                    </span>
                                @endif

                                <span class="text-xs text-on-surface-variant">
                                    @if ($ticket !== null)
                                        R$ {{ number_format($ticket, 2, ',', '.') }}/pessoa
                                    @else
                                        Ticket não informado
                                    @endif
                                </span>
                            </div>

                            <div class="flex items-center justify-between gap-2 mt-auto pt-3 border-t border-outline-variant/25 text-xs text-on-surface-variant">
                                <span class="inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[16px]">history</span>
                                    {{ $restaurant->visits_count }} {{ $restaurant->visits_count === 1 ? 'visita' : 'visitas' }}
                                </span>
                                <span>Última: {{ $lastVisitFormatted }}</span>
                            </div>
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
