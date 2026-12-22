<x-layouts.app :title="'Memória em ' . $restaurant->name . ' - Diário Gastronômico'" activeTab="profile">
    @php
        $participantNames = $visit->participants
            ->map(fn ($participant) => $participant->user ? explode(' ', trim($participant->user->name))[0] : null)
            ->filter()
            ->values();

        $criteriaLabels = [
            'food' => 'Comida',
            'environment' => 'Ambiente',
            'service' => 'Atendimento',
            'value_for_money' => 'Custo-benefício',
        ];
    @endphp

    <div class="max-w-4xl mx-auto">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('profile.history.index') }}"
                class="min-h-[44px] inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
            >
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Voltar para o histórico anterior
            </a>

            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary-container text-on-secondary-container text-xs font-semibold">
                <span class="material-symbols-outlined text-[15px]">visibility</span>
                Memória arquivada · Somente leitura
            </span>
        </div>

        <!-- Cabeçalho Editorial do Restaurante e da Visita -->
        <section class="mb-6 rounded-3xl overflow-hidden border border-outline-variant/30 memory-card-shadow">
            @if ($coverPhotoUrl)
                <div class="relative h-56 sm:h-72 w-full bg-surface-container">
                    <img
                        src="{{ $coverPhotoUrl }}"
                        alt="Foto de {{ $restaurant->name }}"
                        class="w-full h-full object-cover"
                    />
                    <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-black/10"></div>
                    <div class="absolute inset-x-0 bottom-0 p-5 sm:p-7 text-white">
                        <div class="flex flex-wrap items-center gap-2 mb-2.5">
                            @if ($restaurant->category)
                                <span class="px-3 py-1 rounded-full bg-primary/90 text-on-primary text-xs font-semibold uppercase tracking-wider">
                                    {{ $restaurant->category->name }}
                                </span>
                            @endif
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm text-xs font-semibold">
                                <span class="material-symbols-outlined text-[14px]">calendar_today</span>
                                {{ $visit->visit_date->format('d/m/Y') }}
                            </span>
                            @if ($participantNames->isNotEmpty())
                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white/15 backdrop-blur-sm text-xs">
                                    <span class="material-symbols-outlined text-[14px]">group</span>
                                    {{ $participantNames->join(' e ') }}
                                </span>
                            @endif
                        </div>

                        <h1 class="font-display text-2xl sm:text-3xl font-bold leading-tight">
                            {{ $restaurant->name }}
                        </h1>

                        @if ($restaurant->address)
                            <p class="mt-1.5 text-xs sm:text-sm text-white/90 flex items-center gap-1">
                                <span class="material-symbols-outlined text-[16px]">location_on</span>
                                {{ $restaurant->address }}
                            </p>
                        @endif
                    </div>
                </div>
            @else
                <div class="p-5 sm:p-7 bg-gradient-to-br from-primary-fixed/75 via-secondary-container/65 to-surface-container-low">
                    <div class="flex flex-wrap items-center gap-2 mb-2.5">
                        @if ($restaurant->category)
                            <span class="px-3 py-1 rounded-full bg-primary text-on-primary text-xs font-semibold uppercase tracking-wider">
                                {{ $restaurant->category->name }}
                            </span>
                        @endif
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-lowest/85 border border-outline-variant/40 text-xs font-semibold text-on-surface">
                            <span class="material-symbols-outlined text-[15px] text-primary">calendar_today</span>
                            {{ $visit->visit_date->format('d/m/Y') }}
                        </span>
                        @if ($participantNames->isNotEmpty())
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-lowest/85 border border-outline-variant/40 text-xs font-medium text-on-surface-variant">
                                <span class="material-symbols-outlined text-[15px] text-primary">group</span>
                                {{ $participantNames->join(' e ') }}
                            </span>
                        @endif
                    </div>

                    <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface leading-tight">
                        {{ $restaurant->name }}
                    </h1>

                    @if ($restaurant->address)
                        <p class="mt-1.5 text-xs sm:text-sm text-on-surface-variant flex items-center gap-1">
                            <span class="material-symbols-outlined text-[16px] text-primary">location_on</span>
                            {{ $restaurant->address }}
                        </p>
                    @endif
                </div>
            @endif
        </section>

        <div class="flex flex-col gap-6">
            <!-- Tags da visita -->
            @if ($visit->tags->isNotEmpty())
                <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5">
                    <h2 class="font-display text-lg font-semibold text-on-surface flex items-center gap-2 mb-3">
                        <span class="material-symbols-outlined text-tertiary text-[20px]">sell</span>
                        Tags da ocasião
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($visit->tags as $tag)
                            <span class="px-3 py-1.5 rounded-full bg-primary-fixed/55 text-primary text-xs font-semibold inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">sell</span>
                                {{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                </section>
            @endif

            <!-- Itens consumidos e totais -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5">
                <h2 class="font-display text-lg font-semibold text-on-surface flex items-center gap-2 mb-4">
                    <span class="material-symbols-outlined text-tertiary text-[20px]">receipt_long</span>
                    Itens consumidos e conta
                </h2>

                <div class="grid grid-cols-2 gap-3 mb-4">
                    <div class="rounded-xl bg-surface-container-low p-3.5 border border-outline-variant/25">
                        <span class="text-[11px] font-medium text-secondary uppercase tracking-wider">Total da visita</span>
                        <p class="font-display text-lg sm:text-xl font-bold text-on-surface mt-0.5">
                            {{ $financialSummary['formatted_total'] }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-primary/5 p-3.5 border border-primary/15">
                        <span class="text-[11px] font-medium text-primary uppercase tracking-wider">
                            Valor por pessoa ({{ $financialSummary['participants_count'] }})
                        </span>
                        <p class="font-display text-lg sm:text-xl font-bold text-primary mt-0.5">
                            {{ $financialSummary['formatted_per_person'] }}
                        </p>
                    </div>
                </div>

                @if (empty($financialSummary['items']))
                    <p class="text-sm text-on-surface-variant">
                        Nenhum item financeiro foi registrado nesta visita.
                    </p>
                @else
                    <ul class="divide-y divide-outline-variant/30">
                        @foreach ($financialSummary['items'] as $item)
                            <li class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-on-surface truncate">{{ $item['name'] }}</p>
                                    <p class="text-xs text-on-surface-variant mt-0.5">
                                        {{ $item['quantity'] }} × {{ $item['formatted_unit_price'] }}
                                    </p>
                                </div>
                                <span class="text-sm font-bold text-primary whitespace-nowrap">
                                    {{ $item['formatted_subtotal'] }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <!-- Galeria de fotos privada com URL temporária assinada -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5">
                <h2 class="font-display text-lg font-semibold text-on-surface flex items-center gap-2 mb-4">
                    <span class="material-symbols-outlined text-tertiary text-[20px]">photo_camera</span>
                    Fotos da visita ({{ $visit->photos->count() }})
                </h2>

                @if ($visit->photos->isEmpty())
                    <p class="text-sm text-on-surface-variant">
                        Nenhuma foto foi registrada nesta visita.
                    </p>
                @else
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                        @foreach ($visit->photos->sortBy('created_at') as $photo)
                            @php
                                $photoUrl = $photo->photoUrl();
                                $uploaderFirst = $photo->uploadedBy
                                    ? explode(' ', trim($photo->uploadedBy->name))[0]
                                    : 'Membro';
                            @endphp
                            @if ($photoUrl)
                                <figure class="relative rounded-2xl overflow-hidden bg-surface-container aspect-square border border-outline-variant/30">
                                    <img
                                        src="{{ $photoUrl }}"
                                        alt="Foto da visita enviada por {{ $uploaderFirst }}"
                                        loading="lazy"
                                        class="w-full h-full object-cover"
                                    />
                                    <figcaption class="absolute inset-x-0 bottom-0 px-3 py-2 bg-gradient-to-t from-black/75 via-black/35 to-transparent text-[11px] text-white font-medium truncate">
                                        Por {{ $uploaderFirst }}
                                    </figcaption>
                                </figure>
                            @endif
                        @endforeach
                    </div>
                @endif
            </section>

            <!-- Avaliações Reveladas (RN-026 / RF-AVA-005: somente exibe notas/comentários se a visita foi revelada) -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5 sm:p-6">
                @if ($reviewState['is_revealed'] && $reviewState['averages'])
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                        <div class="flex items-center gap-2.5">
                            <span class="w-10 h-10 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-[20px]">lock_open</span>
                            </span>
                            <div>
                                <h2 class="font-display text-lg sm:text-xl font-semibold text-on-surface">
                                    Avaliações reveladas
                                </h2>
                                <p class="text-xs text-on-surface-variant">
                                    Notas e impressões registradas na época desta visita.
                                </p>
                            </div>
                        </div>

                        <span class="px-3.5 py-1.5 rounded-full bg-primary text-on-primary text-xs font-bold inline-flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px]" style="font-variation-settings: 'FILL' 1;">star</span>
                            Média da visita: {{ $reviewState['averages']['formatted_overall'] }} / 10
                        </span>
                    </div>

                    <div class="mb-5 grid grid-cols-2 sm:grid-cols-4 gap-2.5 p-3.5 rounded-2xl bg-primary-fixed/35 border border-primary/15">
                        @foreach ($criteriaLabels as $key => $label)
                            <div class="rounded-xl bg-surface-container-lowest/85 border border-outline-variant/35 px-3 py-2 text-center">
                                <span class="block text-[11px] text-secondary">{{ $label }}</span>
                                <span class="font-display text-base font-bold text-on-surface">
                                    {{ $reviewState['averages']['criteria'][$key]['formatted'] ?? '-' }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach ([
                            ['title' => 'Minha avaliação', 'data' => $reviewState['my_review']],
                            ...(isset($reviewState['partner']) ? [['title' => 'Avaliação de ' . $reviewState['partner']['first_name'], 'data' => $reviewState['partner']]] : []),
                        ] as $card)
                            <article class="rounded-2xl bg-surface-container-low/70 border border-outline-variant/35 p-4 sm:p-5 flex flex-col">
                                <div class="mb-4">
                                    <h3 class="font-display text-base sm:text-lg font-semibold text-on-surface">{{ $card['title'] }}</h3>
                                    @if (! empty($card['data']['formatted_average']))
                                        <span class="inline-flex items-center gap-1 text-xs font-bold text-primary mt-0.5">
                                            <span class="material-symbols-outlined text-[15px]" style="font-variation-settings: 'FILL' 1;">star</span>
                                            Média {{ $card['data']['formatted_average'] }} / 10
                                        </span>
                                    @endif
                                </div>

                                <div class="space-y-3">
                                    @foreach ($criteriaLabels as $key => $label)
                                        @php
                                            $val = (int) ($card['data'][$key] ?? 0);
                                            $pct = min(100, max(0, $val * 10));
                                        @endphp
                                        <div>
                                            <div class="flex items-center justify-between text-xs mb-1">
                                                <span class="text-secondary">{{ $label }}</span>
                                                <span class="font-bold text-on-surface">{{ $val }}/10</span>
                                            </div>
                                            <div class="w-full h-1.5 bg-surface-variant rounded-full overflow-hidden">
                                                <div class="h-full bg-primary rounded-full" style="width: {{ $pct }}%;"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @if (! empty($card['data']['comment']))
                                    <p class="mt-4 pt-3.5 border-t border-outline-variant/30 text-sm text-on-surface whitespace-pre-line leading-relaxed">{{ $card['data']['comment'] }}</p>
                                @else
                                    <p class="mt-4 pt-3.5 border-t border-outline-variant/30 text-xs italic text-outline">Sem comentário registrado.</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="flex items-start gap-3">
                        <span class="w-10 h-10 rounded-full bg-surface-container text-secondary flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined text-[20px]">lock</span>
                        </span>
                        <div>
                            <h2 class="font-display text-lg font-semibold text-on-surface">
                                Avaliações não reveladas
                            </h2>
                            <p class="text-xs sm:text-sm text-on-surface-variant mt-1">
                                As avaliações individuais desta visita não foram concluídas pelos dois participantes antes do encerramento do vínculo e permanecem protegidas.
                            </p>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
