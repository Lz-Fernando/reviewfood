<x-layouts.app :title="$restaurant->name . ' - Diário Gastronômico'" activeTab="home">
    @php
        $isVisited = $restaurant->status === \App\Enums\RestaurantStatus::VISITED;
        $isArchived = $restaurant->isArchived();
        $hasVisits = $indicators['visits_count'] > 0;
        $isFavorite = (bool) ($userPreference?->favorite ?? false);
        $isWouldNotReturn = (bool) ($userPreference?->would_not_return ?? false);
        $criteriaLabels = [
            'food' => 'Comida',
            'environment' => 'Ambiente',
            'service' => 'Atendimento',
            'value_for_money' => 'Custo-benefício',
        ];
    @endphp

    <!-- Barra superior de navegação e ações -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <a
            href="{{ $isArchived ? route('restaurants.archived') : route('home') }}"
            class="min-h-[44px] inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
        >
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            {{ $isArchived ? 'Voltar para arquivados' : 'Voltar para o diário' }}
        </a>

        <div class="flex items-center gap-2">
            <!-- Editar (ícone + rótulo compacto) -->
            <a
                href="{{ route('restaurants.edit', $restaurant) }}"
                aria-label="Editar restaurante"
                title="Editar restaurante"
                class="min-h-[44px] px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/60 text-sm font-medium text-on-surface hover:bg-surface-container transition-colors inline-flex items-center gap-1.5"
            >
                <span class="material-symbols-outlined text-[18px] text-primary">edit</span>
                <span>Editar</span>
            </a>

            @if ($isArchived)
                <!-- Restaurar restaurante arquivado (RF-RES-011) -->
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
                        class="min-h-[44px] px-3.5 py-2 rounded-xl bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">unarchive</span>
                        <span>Restaurar</span>
                    </button>
                </form>
            @elseif ($hasVisits)
                <!-- Arquivar quando há visitas (RF-RES-010, RN-024, CT-010) -->
                <form
                    method="POST"
                    action="{{ route('restaurants.archive', $restaurant) }}"
                    novalidate
                    autocomplete="off"
                    data-ajax-form
                    data-confirm-title="Arquivar restaurante"
                    data-confirm-message="Deseja arquivar «{{ $restaurant->name }}»? Ele sairá das listas ativas, mas todo o histórico de visitas permanecerá preservado em Perfil > Restaurantes arquivados."
                    data-confirm-button="Arquivar"
                    data-confirm-icon="archive"
                >
                    @csrf
                    <button
                        type="submit"
                        aria-label="Arquivar restaurante"
                        title="Arquivar restaurante"
                        class="min-h-[44px] px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/60 text-sm font-medium text-secondary hover:text-primary hover:bg-surface-container transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">archive</span>
                        <span>Arquivar</span>
                    </button>
                </form>
            @else
                <!-- Excluir fisicamente quando não há visitas (RF-RES-009, RN-024, CT-010) -->
                <form
                    method="POST"
                    action="{{ route('restaurants.destroy', $restaurant) }}"
                    novalidate
                    autocomplete="off"
                    data-ajax-form
                    data-confirm-title="Excluir restaurante"
                    data-confirm-message="Deseja excluir permanentemente «{{ $restaurant->name }}»? Esta ação não poderá ser desfeita."
                    data-confirm-button="Excluir"
                    data-confirm-icon="delete"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        aria-label="Excluir restaurante"
                        title="Excluir restaurante"
                        class="min-h-[44px] px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/60 text-sm font-medium text-error hover:bg-error-container/40 transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">delete</span>
                        <span>Excluir</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    @if ($isArchived)
        <div role="status" class="mb-5 rounded-2xl bg-secondary-container/70 border border-outline-variant/60 px-4 py-3.5 flex items-center gap-3 text-sm text-on-surface">
            <span class="material-symbols-outlined text-primary shrink-0">inventory_2</span>
            <p>
                Este restaurante está <strong>arquivado</strong> desde {{ $restaurant->archived_at->format('d/m/Y') }} e não aparece nas listas principais.
            </p>
        </div>
    @endif

    <!-- Hero Editorial (TEL-05) -->
    <section class="relative rounded-3xl overflow-hidden memory-card-shadow border border-outline-variant/30 mb-6">
        @if ($coverPhotoUrl)
            <div class="relative h-64 sm:h-80 md:h-96 w-full bg-surface-container">
                <img
                    src="{{ $coverPhotoUrl }}"
                    alt="Foto de capa de {{ $restaurant->name }}"
                    class="w-full h-full object-cover"
                />
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/35 to-black/10"></div>

                <div class="absolute inset-x-0 bottom-0 p-5 sm:p-8 text-white">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-primary/90 backdrop-blur-sm text-xs font-semibold uppercase tracking-wider text-on-primary">
                            {{ $restaurant->category?->name ?? 'Sem categoria' }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm text-xs font-medium text-white">
                            <span class="material-symbols-outlined text-[14px]">{{ $isVisited ? 'check_circle' : 'explore' }}</span>
                            {{ $isVisited ? 'Visitado' : 'Quero conhecer' }}
                        </span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-4xl font-bold leading-tight drop-shadow-sm">
                        {{ $restaurant->name }}
                    </h1>

                    @if ($restaurant->address)
                        <p class="mt-2 text-sm sm:text-base text-white/90 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px] shrink-0">location_on</span>
                            <span>{{ $restaurant->address }}</span>
                        </p>
                    @endif
                </div>
            </div>
        @else
            <div class="relative px-6 py-8 sm:px-8 sm:py-10 bg-gradient-to-br from-primary-fixed/80 via-secondary-container/70 to-surface-container-low">
                <span class="material-symbols-outlined text-primary/10 text-[110px] absolute -right-3 -bottom-4 select-none pointer-events-none">
                    restaurant
                </span>

                <div class="relative z-10">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="inline-flex items-center px-3 py-1 rounded-full bg-primary text-xs font-semibold uppercase tracking-wider text-on-primary">
                            {{ $restaurant->category?->name ?? 'Sem categoria' }}
                        </span>
                        <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-lowest/80 border border-outline-variant/50 text-xs font-medium text-on-surface">
                            <span class="material-symbols-outlined text-[14px] text-primary">{{ $isVisited ? 'check_circle' : 'explore' }}</span>
                            {{ $isVisited ? 'Visitado' : 'Quero conhecer' }}
                        </span>
                    </div>

                    <h1 class="font-display text-3xl sm:text-4xl font-bold text-on-surface leading-tight">
                        {{ $restaurant->name }}
                    </h1>

                    @if ($restaurant->address)
                        <p class="mt-2 text-sm sm:text-base text-on-surface-variant flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[18px] text-primary shrink-0">location_on</span>
                            <span>{{ $restaurant->address }}</span>
                        </p>
                    @endif
                </div>
            </div>
        @endif
    </section>

    <!-- Preferências Individuais (Favorito / Não voltaria — RF-RES-005..007 / RN-011) -->
    <section
        data-preference-group
        data-preference-url="{{ route('restaurants.preference.update', $restaurant) }}"
        class="mb-6 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3.5"
    >
        <div>
            <h2 class="text-sm font-semibold text-on-surface">
                Minha preferência pessoal
            </h2>
            <p class="text-xs text-on-surface-variant mt-0.5">
                Escolha individual — não altera a preferência do(a) parceiro(a).
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <form method="POST" action="{{ route('restaurants.preference.update', $restaurant) }}" class="inline">
                @csrf
                @method('PUT')
                <input type="hidden" name="preference" value="favorite" />
                <button
                    type="submit"
                    data-preference-toggle="favorite"
                    aria-pressed="{{ $isFavorite ? 'true' : 'false' }}"
                    @class([
                        'min-h-[44px] px-4 py-2 rounded-xl border text-sm transition-colors inline-flex items-center gap-2 cursor-pointer',
                        'bg-primary-fixed text-primary border-primary/40 font-semibold' => $isFavorite,
                        'bg-surface-container-lowest text-on-surface-variant border-outline-variant/70 hover:border-primary/50 hover:text-primary font-medium' => ! $isFavorite,
                    ])
                >
                    <span
                        data-preference-icon
                        class="material-symbols-outlined text-[20px]"
                        style="font-variation-settings: 'FILL' {{ $isFavorite ? 1 : 0 }};"
                    >favorite</span>
                    <span>Favorito</span>
                </button>
            </form>

            <form method="POST" action="{{ route('restaurants.preference.update', $restaurant) }}" class="inline">
                @csrf
                @method('PUT')
                <input type="hidden" name="preference" value="would_not_return" />
                <button
                    type="submit"
                    data-preference-toggle="would_not_return"
                    aria-pressed="{{ $isWouldNotReturn ? 'true' : 'false' }}"
                    @class([
                        'min-h-[44px] px-4 py-2 rounded-xl border text-sm transition-colors inline-flex items-center gap-2 cursor-pointer',
                        'bg-error-container text-on-error-container border-error/40 font-semibold' => $isWouldNotReturn,
                        'bg-surface-container-lowest text-on-surface-variant border-outline-variant/70 hover:border-error/50 hover:text-error font-medium' => ! $isWouldNotReturn,
                    ])
                >
                    <span
                        data-preference-icon
                        class="material-symbols-outlined text-[20px]"
                        style="font-variation-settings: 'FILL' {{ $isWouldNotReturn ? 1 : 0 }};"
                    >thumb_down</span>
                    <span>Não voltaria</span>
                </button>
            </form>
        </div>
    </section>

    <!-- Ação principal evidente: Registrar visita (RF-VIS-002 / RN-012 / UC-04) -->
    @if (! $isArchived)
        <section class="mb-6 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-4 sm:p-5">
            @if (($activeMemberCount ?? 0) === 2)
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-11 h-11 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">edit_document</span>
                        </span>
                        <div>
                            <h2 class="font-display text-base sm:text-lg font-semibold text-on-surface">
                                Foram conhecer este lugar?
                            </h2>
                            <p class="text-xs sm:text-sm text-on-surface-variant">
                                Escolha a data e abra a página da visita para registrar itens, fotos, tags e avaliações.
                            </p>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('restaurants.visits.store', $restaurant) }}"
                        novalidate
                        autocomplete="off"
                        data-ajax-form
                        class="flex flex-col sm:flex-row sm:items-start gap-2.5 shrink-0"
                    >
                        @csrf
                        <div>
                            <label for="new-visit-date" class="sr-only">Data da visita</label>
                            <input
                                id="new-visit-date"
                                name="visit_date"
                                type="date"
                                data-label="data da visita"
                                required
                                max="{{ $todayInAppTz ?? now(config('app.timezone'))->toDateString() }}"
                                value="{{ $todayInAppTz ?? now(config('app.timezone'))->toDateString() }}"
                                class="w-full sm:w-auto min-h-[44px] bg-surface-container-lowest border border-outline-variant rounded-xl px-3.5 py-2 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            <p data-field-error="visit_date" class="mt-1 text-xs text-error hidden" role="alert"></p>
                        </div>

                        <button
                            type="submit"
                            class="min-h-[44px] px-5 py-2.5 rounded-full bg-primary text-on-primary text-xs font-bold uppercase tracking-wider hover:bg-primary-container transition-colors inline-flex items-center justify-center gap-2 cursor-pointer shrink-0 shadow-xs"
                        >
                            <span class="material-symbols-outlined text-[18px]">edit_document</span>
                            Registrar visita
                        </button>
                    </form>
                </div>
            @else
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span class="w-11 h-11 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[22px]">favorite</span>
                        </span>
                        <div>
                            <h2 class="font-display text-base sm:text-lg font-semibold text-on-surface">
                                Vincule seu(sua) parceiro(a) para registrar visitas
                            </h2>
                            <p class="text-xs sm:text-sm text-on-surface-variant">
                                As visitas e avaliações secretas são compartilhadas pelos 2 membros do casal.
                            </p>
                        </div>
                    </div>

                    <a
                        href="{{ route('partner.index') }}"
                        class="min-h-[44px] px-5 py-2.5 rounded-xl bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-colors inline-flex items-center justify-center gap-1.5 shrink-0"
                    >
                        <span class="material-symbols-outlined text-[18px]">person_add</span>
                        Convidar parceiro(a)
                    </a>
                </div>
            @endif
        </section>
    @endif

    <!-- Observações cadastrais (se houver) -->
    @if ($restaurant->notes)
        <section class="mb-6 bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-tertiary flex items-center gap-1.5 mb-2">
                <span class="material-symbols-outlined text-[16px]">sticky_note_2</span>
                Observações do casal
            </h2>
            <p class="text-sm text-on-surface whitespace-pre-line leading-relaxed">{{ $restaurant->notes }}</p>
        </section>
    @endif

    <!-- Quick Stats Bento (RF-RES-012 / RN-023 / UC-06: ausência = "Não informado", nunca zero) -->
    <section aria-label="Indicadores do restaurante" class="grid grid-cols-2 md:grid-cols-4 gap-3.5 sm:gap-4 mb-6">
        <div class="bg-surface-container-low p-4 rounded-2xl border border-outline-variant/20 flex flex-col items-center justify-center text-center">
            <span class="material-symbols-outlined text-tertiary mb-1.5 text-[28px]">history</span>
            <span class="font-display text-xl font-bold text-on-surface">
                {{ $indicators['visits_count'] }}
            </span>
            <span class="text-xs text-secondary mt-1">Visitas registradas</span>
        </div>

        <div class="bg-surface-container-low p-4 rounded-2xl border border-outline-variant/20 flex flex-col items-center justify-center text-center">
            <span class="material-symbols-outlined text-tertiary mb-1.5 text-[28px]">calendar_month</span>
            <span class="font-display text-base sm:text-lg font-semibold text-on-surface">
                {{ $indicators['last_visit_date'] ?? 'Não informado' }}
            </span>
            <span class="text-xs text-secondary mt-1">Última visita</span>
        </div>

        <div class="bg-surface-container-low p-4 rounded-2xl border border-outline-variant/20 flex flex-col items-center justify-center text-center">
            <span class="material-symbols-outlined text-tertiary mb-1.5 text-[28px]">payments</span>
            @if ($indicators['average_ticket_per_person'] !== null)
                <span class="font-display text-base sm:text-lg font-semibold text-on-surface">
                    R$ {{ number_format($indicators['average_ticket_per_person'], 2, ',', '.') }}
                </span>
                <span class="text-[11px] text-secondary mt-1">
                    Ticket médio/pessoa · Total R$ {{ number_format($indicators['total_spent'], 2, ',', '.') }}
                </span>
            @else
                <span class="font-display text-base sm:text-lg font-semibold text-on-surface-variant">
                    Não informado
                </span>
                <span class="text-xs text-secondary mt-1">Ticket médio/pessoa</span>
            @endif
        </div>

        <div class="bg-primary/5 p-4 rounded-2xl border border-primary/15 flex flex-col items-center justify-center text-center">
            @if ($indicators['overall_score'] !== null)
                <div class="flex items-baseline gap-1 text-primary">
                    <span class="font-display text-2xl font-bold">
                        {{ number_format($indicators['overall_score'], 1, ',', '.') }}
                    </span>
                    <span class="text-xs">/10</span>
                </div>
            @else
                <span class="material-symbols-outlined text-primary/70 mb-1.5 text-[28px]">hotel_class</span>
                <span class="font-display text-base sm:text-lg font-semibold text-primary">
                    Não informado
                </span>
            @endif
            <span class="text-xs text-primary font-medium mt-1">Nota consolidada</span>
        </div>
    </section>

    <!-- Breakdown de Critérios -->
    <section class="mb-6 bg-surface-container-lowest p-5 sm:p-6 rounded-2xl border border-outline-variant/30 memory-card-shadow">
        <h2 class="font-display text-xl font-semibold text-on-surface mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-tertiary">analytics</span>
            Médias por critério
        </h2>

        @if ($indicators['overall_score'] !== null)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-10 gap-y-5">
                @foreach ($criteriaLabels as $key => $label)
                    @php
                        $score = $indicators['criteria_scores'][$key];
                        $percentage = $score !== null ? min(100, max(0, round($score * 10))) : 0;
                    @endphp
                    <div>
                        <div class="flex justify-between items-end mb-1.5">
                            <span class="text-sm text-secondary">{{ $label }}</span>
                            <span class="font-display text-base font-semibold text-on-surface">
                                {{ $score !== null ? number_format($score, 1, ',', '.') : 'Não informado' }}
                            </span>
                        </div>
                        <div class="w-full h-2 bg-surface-variant rounded-full overflow-hidden">
                            <div class="h-full bg-primary rounded-full" style="width: {{ $percentage }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-sm text-on-surface-variant">
                As médias de Comida, Ambiente, Atendimento e Custo-benefício aparecerão aqui assim que vocês concluírem e revelarem a primeira avaliação conjunta.
            </p>
        @endif
    </section>

    <!-- Diário de Visitas (Histórico cronológico) -->
    <section class="bg-surface-container-lowest p-5 sm:p-6 rounded-2xl border border-outline-variant/30 memory-card-shadow">
        <h2 class="font-display text-xl font-semibold text-on-surface mb-4 flex items-center gap-2">
            <span class="material-symbols-outlined text-tertiary">book</span>
            Diário de visitas
        </h2>

        @if ($restaurant->visits->isEmpty())
            <div class="rounded-xl bg-surface-container-low/70 border border-dashed border-outline-variant/60 p-6 text-center">
                <span class="material-symbols-outlined text-outline text-[34px] mb-2">restaurant_menu</span>
                <p class="text-sm font-semibold text-on-surface">
                    Nenhuma visita registrada ainda
                </p>
                <p class="text-xs text-on-surface-variant mt-1 max-w-md mx-auto">
                    Este restaurante está na lista <strong>Quero conhecer</strong>. Quando o casal fizer a primeira visita, todo o histórico cronológico aparecerá aqui.
                </p>
            </div>
        @else
            <div class="divide-y divide-outline-variant/30">
                @foreach ($restaurant->visits as $visit)
                    <a
                        href="{{ route('visits.show', $visit) }}"
                        class="py-4 first:pt-0 last:pb-0 flex items-center justify-between gap-4 group hover:bg-surface-container-low/50 -mx-2 px-2 rounded-xl transition-colors"
                    >
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-block px-2.5 py-0.5 rounded-md bg-primary/10 text-primary text-xs font-semibold">
                                    {{ $visit->visit_date->format('d/m/Y') }}
                                </span>
                                @php
                                    $vBadge = $visitReviewBadges[$visit->id] ?? ['state' => 'PENDING', 'formatted_score' => null];
                                @endphp
                                @if ($vBadge['state'] === 'REVEALED')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-primary-fixed/60 text-primary text-xs font-bold">
                                        <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                        {{ $vBadge['formatted_score'] }}
                                    </span>
                                @elseif ($vBadge['state'] === 'WAITING_PARTNER')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-secondary-container text-on-secondary-container text-xs font-medium">
                                        <span class="material-symbols-outlined text-[14px]">lock</span>
                                        Aguardando parceiro(a)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-surface-container text-on-surface-variant text-xs">
                                        Avaliação pendente
                                    </span>
                                @endif
                                @if ($visit->photos->isNotEmpty())
                                    <span class="inline-flex items-center gap-1 text-xs text-on-surface-variant">
                                        <span class="material-symbols-outlined text-[14px]">photo_camera</span>
                                        {{ $visit->photos->count() }}
                                    </span>
                                @endif
                            </div>

                            @if ($visit->tags->isNotEmpty())
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @foreach ($visit->tags as $tag)
                                        <span class="px-2 py-0.5 rounded-full bg-surface-container text-xs text-secondary">
                                            {{ $tag->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <div class="text-right text-xs text-on-surface-variant">
                                @if ($visit->items->isNotEmpty())
                                    @php
                                        $visitTotal = $visit->items->sum(fn ($item) => ((int) $item->quantity) * ((float) $item->unit_price));
                                    @endphp
                                    <p class="font-semibold text-on-surface">
                                        R$ {{ number_format($visitTotal, 2, ',', '.') }}
                                    </p>
                                @else
                                    <p>Valor não informado</p>
                                @endif
                            </div>
                            <span class="material-symbols-outlined text-outline group-hover:text-primary transition-colors">chevron_right</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-layouts.app>
