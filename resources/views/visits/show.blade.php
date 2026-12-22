<x-layouts.app :title="'Visita a ' . $restaurant->name . ' - Diário Gastronômico'" activeTab="visited">
    @php
        $participantNames = $visit->participants
            ->map(fn ($participant) => $participant->user ? explode(' ', trim($participant->user->name))[0] : null)
            ->filter()
            ->values();

        $deleteConfirmMessage = $isOnlyVisitOfRestaurant
            ? "Deseja excluir esta visita de «{$restaurant->name}»? Itens, fotos e avaliações serão removidos permanentemente e o restaurante voltará para a lista Quero conhecer."
            : "Deseja excluir esta visita de «{$restaurant->name}»? Todos os itens, fotos e avaliações desta data serão removidos permanentemente.";

        $initialJsonState = [
            'summary' => $financialSummary,
            'photos' => $photosPayload,
            'selectedTagIds' => $selectedTagIds,
            'groupTags' => $groupTags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'selected' => in_array($tag->id, $selectedTagIds, true),
            ])->values()->all(),
        ];
    @endphp

    <script id="visit-initial-state" type="application/json">@json($initialJsonState)</script>

    <div data-visit-workspace data-can-edit="{{ $canEdit ? 'true' : 'false' }}" class="max-w-4xl mx-auto">
        <!-- Barra superior: voltar + excluir visita (UC-09) -->
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ route('restaurants.show', $restaurant) }}"
                class="min-h-[44px] inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:underline"
            >
                <span class="material-symbols-outlined text-[18px]">arrow_back</span>
                Voltar para {{ $restaurant->name }}
            </a>

            @if ($canEdit)
                <form
                    method="POST"
                    action="{{ route('visits.destroy', $visit) }}"
                    novalidate
                    autocomplete="off"
                    data-ajax-form
                    data-confirm-title="Excluir visita"
                    data-confirm-message="{{ $deleteConfirmMessage }}"
                    data-confirm-button="Excluir visita"
                    data-confirm-icon="delete"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="min-h-[44px] px-3.5 py-2 rounded-xl bg-surface-container-lowest border border-outline-variant/60 text-sm font-medium text-error hover:bg-error-container/40 transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[18px]">delete</span>
                        <span>Excluir visita</span>
                    </button>
                </form>
            @endif
        </div>

        <!-- Cabeçalho Editorial da Visita -->
        <section class="mb-6 rounded-3xl bg-gradient-to-br from-primary-fixed/75 via-secondary-container/65 to-surface-container-low border border-outline-variant/30 memory-card-shadow p-5 sm:p-7">
            <div class="flex flex-wrap items-center gap-2 mb-2.5">
                @if ($restaurant->category)
                    <span class="px-3 py-1 rounded-full bg-primary text-on-primary text-xs font-semibold uppercase tracking-wider">
                        {{ $restaurant->category->name }}
                    </span>
                @endif

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-lowest/85 border border-outline-variant/40 text-xs font-semibold text-on-surface">
                    <span class="material-symbols-outlined text-[15px] text-primary">calendar_today</span>
                    <span data-visit-date-badge>{{ $visit->visit_date->format('d/m/Y') }}</span>
                </span>

                @if ($participantNames->isNotEmpty())
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface-container-lowest/85 border border-outline-variant/40 text-xs font-medium text-on-surface-variant">
                        <span class="material-symbols-outlined text-[15px] text-primary">group</span>
                        {{ $participantNames->join(' e ') }}
                    </span>
                @endif
            </div>

            <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface leading-tight">
                Visita a {{ $restaurant->name }}
            </h1>
            <p class="text-xs sm:text-sm text-on-surface-variant mt-1">
                Itens, fotos e tags são opcionais e salvos automaticamente sem recarregar a página.
            </p>
        </section>

        <div class="flex flex-col gap-6">
            <!-- 1. Data da Visita (RF-VIS-003 / RF-VIS-012 / RN-035) -->
            @if ($canEdit)
                <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h2 class="font-display text-lg font-semibold text-on-surface flex items-center gap-2">
                                <span class="material-symbols-outlined text-tertiary text-[22px]">event</span>
                                Data da experiência
                            </h2>
                            <p class="text-xs text-on-surface-variant mt-0.5">
                                Considera o fuso horário local e não permite datas futuras.
                            </p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('visits.update', $visit) }}"
                            novalidate
                            autocomplete="off"
                            data-visit-date-form
                            class="flex flex-col sm:flex-row sm:items-start gap-2.5"
                        >
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="visit-date-input" class="sr-only">Data da visita</label>
                                <input
                                    id="visit-date-input"
                                    name="visit_date"
                                    type="date"
                                    required
                                    max="{{ $todayInAppTz }}"
                                    value="{{ $visit->visit_date->format('Y-m-d') }}"
                                    class="w-full sm:w-auto min-h-[44px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3.5 py-2 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                                />
                                <p data-field-error="visit_date" class="mt-1 text-xs text-error hidden" role="alert"></p>
                                <p data-date-feedback class="mt-1 text-xs text-emerald-700 font-medium hidden" role="status"></p>
                            </div>

                            <button
                                type="submit"
                                class="min-h-[44px] px-4 py-2 rounded-lg bg-surface-container text-on-surface text-xs font-semibold border border-outline-variant/80 hover:bg-surface-container-high transition-colors cursor-pointer"
                            >
                                Atualizar data
                            </button>
                        </form>
                    </div>
                </section>
            @endif

            <!-- 2. Tags da Visita (RF-TAG-001..003 / RN-033) -->
            <section
                data-visit-tags-section
                data-sync-url="{{ route('visits.tags.sync', $visit) }}"
                class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5"
            >
                <div class="mb-3.5">
                    <h2 class="font-display text-lg font-semibold text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-tertiary text-[22px]">sell</span>
                        Tags da ocasião
                    </h2>
                    <p class="text-xs text-on-surface-variant mt-0.5">
                        Toque para marcar ou desmarcar tags do grupo nesta visita.
                    </p>
                </div>

                <div data-visit-tags-list class="flex flex-wrap gap-2"></div>

                @if ($canEdit)
                    <form
                        method="POST"
                        action="{{ route('visits.tags.sync', $visit) }}"
                        novalidate
                        autocomplete="off"
                        data-visit-new-tag-form
                        class="mt-4 pt-4 border-t border-outline-variant/25 flex flex-col sm:flex-row gap-2.5 items-start"
                    >
                        @csrf
                        @method('PUT')
                        <div class="w-full sm:flex-1">
                            <label for="visit-new-tag" class="sr-only">Criar nova tag</label>
                            <input
                                id="visit-new-tag"
                                name="new_tag_name"
                                type="text"
                                maxlength="80"
                                autocomplete="off"
                                placeholder="Nova tag rápida (ex.: Aniversário, Terraço, Rodízio...)"
                                class="w-full min-h-[42px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3.5 py-2 text-sm text-on-surface placeholder:text-outline/70 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            <p data-field-error="new_tag_name" class="mt-1 text-xs text-error hidden" role="alert"></p>
                        </div>

                        <button
                            type="submit"
                            class="w-full sm:w-auto min-h-[42px] px-4 py-2 rounded-lg bg-surface-container text-on-surface text-xs font-semibold border border-outline-variant/80 hover:bg-surface-container-high transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer shrink-0"
                        >
                            <span class="material-symbols-outlined text-[16px] text-primary">add</span>
                            Criar e marcar
                        </button>
                    </form>
                @endif
            </section>

            <!-- 3. Itens Consumidos e Totais (RF-VIS-006..008 / RN-023 / CT-005) -->
            <section
                data-visit-items-section
                class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5"
            >
                <div class="mb-4">
                    <h2 class="font-display text-lg font-semibold text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-tertiary text-[22px]">receipt_long</span>
                        Itens consumidos e conta
                    </h2>
                    <p class="text-xs text-on-surface-variant mt-0.5">
                        Registre os pratos, bebidas e valores para calcular automaticamente o total e o ticket por pessoa.
                    </p>
                </div>

                <!-- Resumo Financeiro Derivado -->
                <div class="grid grid-cols-2 gap-3 mb-5">
                    <div class="rounded-xl bg-surface-container-low p-3.5 border border-outline-variant/25">
                        <span class="text-[11px] font-medium text-secondary uppercase tracking-wider">Total da visita</span>
                        <p data-visit-total class="font-display text-lg sm:text-xl font-bold text-on-surface mt-0.5">
                            {{ $financialSummary['formatted_total'] }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-primary/5 p-3.5 border border-primary/15">
                        <span class="text-[11px] font-medium text-primary uppercase tracking-wider">
                            Valor por pessoa ({{ $financialSummary['participants_count'] }})
                        </span>
                        <p data-visit-per-person class="font-display text-lg sm:text-xl font-bold text-primary mt-0.5">
                            {{ $financialSummary['formatted_per_person'] }}
                        </p>
                    </div>
                </div>

                <!-- Lista Dinâmica de Itens -->
                <div data-visit-items-list class="mb-5"></div>

                <!-- Formulário de Novo Item -->
                @if ($canEdit)
                    <form
                        method="POST"
                        action="{{ route('visits.items.store', $visit) }}"
                        novalidate
                        autocomplete="off"
                        data-visit-add-item-form
                        class="pt-4 border-t border-outline-variant/25 grid grid-cols-1 sm:grid-cols-12 gap-3 items-start"
                    >
                        @csrf
                        <div class="sm:col-span-6">
                            <label for="new-item-name" class="block text-xs font-medium text-on-surface-variant mb-1">
                                Item consumido
                            </label>
                            <input
                                id="new-item-name"
                                name="name"
                                type="text"
                                maxlength="180"
                                autocomplete="off"
                                placeholder="Ex.: Risoto de funghi, Taça de vinho..."
                                class="w-full min-h-[44px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3.5 py-2 text-sm text-on-surface placeholder:text-outline/70 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            <p data-field-error="name" class="mt-1 text-xs text-error hidden" role="alert"></p>
                        </div>

                        <div class="sm:col-span-2">
                            <label for="new-item-qty" class="block text-xs font-medium text-on-surface-variant mb-1">
                                Qtd.
                            </label>
                            <input
                                id="new-item-qty"
                                name="quantity"
                                type="number"
                                min="1"
                                max="999"
                                value="1"
                                autocomplete="off"
                                class="w-full min-h-[44px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3.5 py-2 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            <p data-field-error="quantity" class="mt-1 text-xs text-error hidden" role="alert"></p>
                        </div>

                        <div class="sm:col-span-4">
                            <label for="new-item-price" class="block text-xs font-medium text-on-surface-variant mb-1">
                                Valor unitário (R$)
                            </label>
                            <input
                                id="new-item-price"
                                name="unit_price"
                                type="text"
                                inputmode="decimal"
                                autocomplete="off"
                                placeholder="Ex.: 68,90"
                                class="w-full min-h-[44px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3.5 py-2 text-sm text-on-surface placeholder:text-outline/70 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            <p data-field-error="unit_price" class="mt-1 text-xs text-error hidden" role="alert"></p>
                        </div>

                        <div class="sm:col-span-12 flex justify-end">
                            <button
                                type="submit"
                                class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <span class="material-symbols-outlined text-[18px]">add</span>
                                Adicionar item
                            </button>
                        </div>
                    </form>
                @endif
            </section>

            <!-- 4. Fotos da Visita com Compressão Client-Side (RF-VIS-009..010 / RNF-PER-003) -->
            <section
                data-visit-photos-section
                data-upload-url="{{ route('visits.photos.store', $visit) }}"
                class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
                    <div>
                        <h2 class="font-display text-lg font-semibold text-on-surface flex items-center gap-2">
                            <span class="material-symbols-outlined text-tertiary text-[22px]">photo_camera</span>
                            Fotos da visita
                        </h2>
                        <p class="text-xs text-on-surface-variant mt-0.5">
                            Guarde registros privados dos pratos e do momento (otimizados automaticamente).
                        </p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <span data-visit-photos-count class="px-2.5 py-1 rounded-full bg-surface-container text-xs font-semibold text-on-surface-variant">
                            {{ count($photosPayload) }} {{ count($photosPayload) === 1 ? 'foto' : 'fotos' }}
                        </span>

                        @if ($canEdit)
                            <label
                                for="visit-photos-input"
                                class="min-h-[42px] px-4 py-2 rounded-lg bg-primary text-on-primary text-xs font-semibold hover:bg-primary-container transition-colors inline-flex items-center gap-1.5 cursor-pointer"
                            >
                                <span class="material-symbols-outlined text-[18px]">add_a_photo</span>
                                Enviar fotos
                            </label>
                            <input
                                id="visit-photos-input"
                                type="file"
                                multiple
                                accept="image/jpeg,image/png,image/webp"
                                data-visit-photo-input
                                class="sr-only"
                            />
                        @endif
                    </div>
                </div>

                <p data-photo-upload-status class="mb-3 text-xs font-medium text-primary hidden" role="status"></p>
                <p data-field-error="photos" class="mb-3 text-xs text-error hidden" role="alert"></p>

                <div data-visit-photos-grid class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3"></div>
            </section>

            <!-- 5. Bloco de Avaliações Secretas do Casal (Preparado para a Fase 4 — TEL-07) -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-5 sm:p-6">
                <div class="flex items-start gap-3.5">
                    <span class="w-11 h-11 rounded-full bg-primary-fixed text-primary flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-[22px]">lock</span>
                    </span>
                    <div>
                        <h2 class="font-display text-lg font-semibold text-on-surface">
                            Avaliações secretas do casal
                        </h2>
                        <p class="text-xs sm:text-sm text-on-surface-variant mt-1 leading-relaxed">
                            Cada participante avalia individualmente Comida, Ambiente, Atendimento e Custo-benefício (0 a 10) com sigilo total até que os dois concluam. O módulo completo de avaliação e revelação simultânea será ativado na <strong>Fase 4</strong>.
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
