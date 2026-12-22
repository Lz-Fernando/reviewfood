<x-layouts.app title="Histórico anterior - Diário Gastronômico" activeTab="profile">
    @php
        $hasActiveFilters = ($search ?? '') !== '' || ($selectedCategoryId ?? '') !== '';

        $categoryFilterOptions = collect([['value' => '', 'label' => 'Todas as categorias']])
            ->concat(
                collect($categories ?? [])->map(fn ($category) => [
                    'value' => $category->id,
                    'label' => $category->name,
                ])
            )
            ->all();
    @endphp

    <div class="mb-6">
        <a
            href="{{ route('profile.index') }}"
            class="min-h-[44px] inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
        >
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Voltar para o perfil
        </a>

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mt-1">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
                        Histórico anterior
                    </h1>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-xs font-semibold">
                        <span class="material-symbols-outlined text-[14px]">visibility</span>
                        Somente leitura
                    </span>
                </div>
                <p class="text-sm text-on-surface-variant mt-1">
                    Memórias gastronômicas das visitas das quais você participou em vínculos encerrados.
                </p>
            </div>

            @if (($totalHistoricalVisitsCount ?? 0) > 0)
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface-variant w-max">
                    <span class="material-symbols-outlined text-[16px] text-primary">history</span>
                    {{ $totalHistoricalVisitsCount }} {{ $totalHistoricalVisitsCount === 1 ? 'visita preservada' : 'visitas preservadas' }}
                </span>
            @endif
        </div>
    </div>

    @if (($totalHistoricalVisitsCount ?? 0) === 0)
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
            <span class="material-symbols-outlined text-outline text-[42px] mb-2">history</span>
            <h2 class="font-display text-xl font-semibold text-on-surface mb-1">
                Nenhuma visita em histórico anterior
            </h2>
            <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                Caso um vínculo compartilhado seja encerrado no futuro, todas as visitas das quais você participou ficarão preservadas aqui para consulta.
            </p>
        </section>
    @else
        <!-- Barra de Busca por Nome do Restaurante e Filtro de Categoria (TEL-15 / Seção 7.3) -->
        <section class="mb-6 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-4">
            <form method="GET" action="{{ route('profile.history.index') }}" autocomplete="off" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-7">
                    <label for="history-q" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Buscar restaurante
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined text-[20px] text-outline absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none">
                            search
                        </span>
                        <input
                            id="history-q"
                            name="q"
                            type="text"
                            autocomplete="off"
                            value="{{ $search }}"
                            placeholder="Buscar pelo nome do restaurante..."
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

                <div class="md:col-span-5">
                    <label for="history-category" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                        Categoria
                    </label>
                    <x-custom-select
                        id="history-category"
                        name="category"
                        placeholder="Todas as categorias"
                        :searchable="true"
                        search-placeholder="Filtrar categoria..."
                        :options="$categoryFilterOptions"
                        :value="$selectedCategoryId"
                        :submit-on-change="true"
                    />
                </div>
            </form>

            @if ($hasActiveFilters)
                <div class="mt-3 pt-3 border-t border-outline-variant/25 flex items-center justify-between gap-2 text-xs">
                    <span class="text-on-surface-variant">
                        Exibindo {{ $visits->total() }} {{ $visits->total() === 1 ? 'visita encontrada' : 'visitas encontradas' }}
                    </span>
                    <a href="{{ route('profile.history.index') }}" class="font-semibold text-primary hover:underline inline-flex items-center gap-1">
                        <span class="material-symbols-outlined text-[15px]">close</span>
                        Limpar filtros
                    </a>
                </div>
            @endif
        </section>

        @if ($visits->isEmpty())
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
                <span class="material-symbols-outlined text-outline text-[40px] mb-2">search_off</span>
                <h2 class="font-display text-xl font-semibold text-on-surface mb-1">
                    Nenhuma visita encontrada
                </h2>
                <p class="text-sm text-on-surface-variant max-w-md mx-auto">
                    Não encontramos visitas anteriores com os filtros selecionados.
                </p>
                <div class="mt-5">
                    <a
                        href="{{ route('profile.history.index') }}"
                        class="min-h-[44px] px-5 py-2.5 rounded-lg bg-surface-container text-on-surface text-sm font-semibold hover:bg-surface-container-high transition-colors inline-flex items-center gap-2"
                    >
                        Limpar busca e filtros
                    </a>
                </div>
            </section>
        @else
            <section aria-label="Visitas de grupos encerrados" class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow divide-y divide-outline-variant/30 overflow-hidden">
                @foreach ($visits as $visit)
                    @php
                        $restaurant = $visit->restaurant;
                        $thumbUrl = $restaurant?->coverPhotoUrl();
                        $summary = $visitSummaries[$visit->id] ?? [
                            'is_revealed' => false,
                            'formatted_score' => null,
                            'formatted_total' => 'Não informado',
                            'formatted_per_person' => 'Não informado',
                            'photos_count' => 0,
                        ];
                    @endphp
                    <a
                        href="{{ route('profile.history.show', $visit) }}"
                        class="p-4 sm:p-5 flex items-center justify-between gap-4 hover:bg-surface-container-low/60 transition-colors group"
                    >
                        <div class="flex items-start sm:items-center gap-4 min-w-0">
                            @if ($thumbUrl)
                                <img
                                    src="{{ $thumbUrl }}"
                                    alt="Foto de {{ $restaurant->name }}"
                                    loading="lazy"
                                    class="w-16 h-16 rounded-xl object-cover border border-outline-variant/30 shrink-0"
                                />
                            @else
                                <div class="w-16 h-16 rounded-xl bg-primary-fixed/60 text-primary flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-[26px]">restaurant</span>
                                </div>
                            @endif

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="px-2.5 py-0.5 rounded-md bg-primary/10 text-primary text-xs font-semibold">
                                        {{ $visit->visit_date->format('d/m/Y') }}
                                    </span>

                                    @if ($restaurant?->category)
                                        <span class="px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-xs font-medium">
                                            {{ $restaurant->category->name }}
                                        </span>
                                    @endif

                                    @if ($summary['is_revealed'] && $summary['formatted_score'])
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-fixed/60 text-primary text-xs font-bold">
                                            <span class="material-symbols-outlined text-[13px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                            {{ $summary['formatted_score'] }}
                                        </span>
                                    @endif
                                </div>

                                <h2 class="font-display text-lg font-semibold text-on-surface group-hover:text-primary transition-colors truncate">
                                    {{ $restaurant?->name ?? 'Restaurante' }}
                                </h2>

                                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-on-surface-variant">
                                    <span>Total: {{ $summary['formatted_total'] }}</span>
                                    @if ($summary['photos_count'] > 0)
                                        <span class="inline-flex items-center gap-1">
                                            <span class="material-symbols-outlined text-[14px]">photo_camera</span>
                                            {{ $summary['photos_count'] }} {{ $summary['photos_count'] === 1 ? 'foto' : 'fotos' }}
                                        </span>
                                    @endif
                                </div>

                                @if ($visit->tags->isNotEmpty())
                                    <div class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($visit->tags as $tag)
                                            <span class="px-2 py-0.5 rounded-full bg-surface-container text-[11px] text-secondary">
                                                {{ $tag->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <span class="material-symbols-outlined text-outline group-hover:text-primary transition-colors shrink-0">
                            chevron_right
                        </span>
                    </a>
                @endforeach
            </section>

            @if ($visits->hasPages())
                <div class="mt-6">
                    {{ $visits->links() }}
                </div>
            @endif
        @endif
    @endif
</x-layouts.app>
