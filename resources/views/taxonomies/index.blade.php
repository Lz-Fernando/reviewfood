<x-layouts.app title="Categorias e tags - Diário Gastronômico" activeTab="profile">
    <div class="mb-6">
        <a href="{{ route('profile.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:text-primary-container mb-2 min-h-[44px]">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Voltar para o perfil
        </a>
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
            Categorias e tags
        </h1>
        <p class="text-sm text-on-surface-variant mt-1">
            Personalize as categorias culinárias e os marcadores das visitas compartilhadas do seu grupo.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Coluna 1: Categorias (RF-CAT-001..004) -->
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
            <div class="flex items-center gap-2.5 mb-1">
                <span class="material-symbols-outlined text-primary">restaurant_menu</span>
                <h2 class="font-display text-xl font-semibold text-on-surface">
                    Categorias personalizadas
                </h2>
            </div>
            <p class="text-sm text-on-surface-variant mb-5">
                Crie categorias extras além das 15 padrões para classificar os restaurantes do casal.
            </p>

            <!-- Formulário Criar Categoria -->
            <form
                method="POST"
                action="{{ route('categories.store') }}"
                class="flex flex-col sm:flex-row gap-3 items-start mb-6"
                novalidate
                autocomplete="off"
                data-ajax-form
            >
                @csrf
                <div class="w-full flex-1">
                    <label for="new-category-name" class="sr-only">Nome da categoria</label>
                    <input
                        id="new-category-name"
                        name="name"
                        type="text"
                        data-label="nome da categoria"
                        maxlength="120"
                        required
                        autocomplete="off"
                        placeholder="Ex.: Coreana, Bistrô, Brunch..."
                        class="w-full min-h-[44px] bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors placeholder:text-on-surface-variant/50"
                    />
                    <p data-field-error="name" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                </div>

                <button
                    type="submit"
                    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors shrink-0 cursor-pointer"
                >
                    Adicionar
                </button>
            </form>

            <!-- Lista de Categorias Personalizadas -->
            @if ($customCategories->isEmpty())
                <div class="rounded-xl bg-surface-container-low border border-outline-variant/30 px-4 py-6 text-center">
                    <p class="text-sm text-on-surface-variant">
                        Nenhuma categoria personalizada criada ainda.
                    </p>
                </div>
            @else
                <ul class="divide-y divide-outline-variant/30">
                    @foreach ($customCategories as $category)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-on-surface truncate">{{ $category->name }}</p>
                                    <p class="text-xs text-on-surface-variant">
                                        {{ $category->restaurants_count }} {{ $category->restaurants_count === 1 ? 'restaurante' : 'restaurantes' }}
                                    </p>
                                </div>

                                <!-- Ícones lado a lado: Renomear + Excluir -->
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        data-toggle-edit="edit-cat-panel-{{ $category->id }}"
                                        aria-label="Renomear categoria {{ $category->name }}"
                                        title="Renomear"
                                        class="min-h-[44px] min-w-[44px] rounded-lg text-on-surface-variant hover:text-primary hover:bg-surface-container-low transition-colors inline-flex items-center justify-center cursor-pointer"
                                    >
                                        <span class="material-symbols-outlined text-[20px]">edit</span>
                                    </button>

                                    @if ($category->restaurants_count === 0)
                                        <form
                                            method="POST"
                                            action="{{ route('categories.destroy', $category) }}"
                                            data-confirm-title="Excluir categoria?"
                                            data-confirm-message="A categoria «{{ $category->name }}» será removida permanentemente do seu grupo."
                                            data-confirm-button="Excluir"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                aria-label="Excluir categoria {{ $category->name }}"
                                                title="Excluir"
                                                class="min-h-[44px] min-w-[44px] rounded-lg text-error hover:bg-error-container/60 transition-colors inline-flex items-center justify-center cursor-pointer"
                                            >
                                                <span class="material-symbols-outlined text-[20px]">delete</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-medium bg-surface-container text-on-surface-variant" title="Vinculada a restaurantes">
                                            Em uso
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!-- Painel inline de renomeação (oculto por padrão) -->
                            <div id="edit-cat-panel-{{ $category->id }}" data-edit-panel class="hidden mt-3 pt-3 border-t border-outline-variant/25">
                                <form
                                    method="POST"
                                    action="{{ route('categories.update', $category) }}"
                                    class="flex flex-col sm:flex-row gap-2 items-start"
                                    novalidate
                                    autocomplete="off"
                                    data-ajax-form
                                >
                                    @csrf
                                    @method('PATCH')
                                    <div class="w-full flex-1">
                                        <label for="cat-{{ $category->id }}" class="sr-only">Novo nome da categoria</label>
                                        <input
                                            id="cat-{{ $category->id }}"
                                            name="name"
                                            type="text"
                                            data-label="nome da categoria"
                                            maxlength="120"
                                            required
                                            autocomplete="off"
                                            value="{{ $category->name }}"
                                            data-original-value="{{ $category->name }}"
                                            class="w-full min-h-[42px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3.5 py-2 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                                        />
                                        <p data-field-error="name" class="mt-1 text-xs text-error hidden" role="alert"></p>
                                    </div>
                                    <div class="flex items-center gap-2 w-full sm:w-auto">
                                        <button
                                            type="submit"
                                            class="flex-1 sm:flex-initial min-h-[42px] px-4 py-2 bg-primary text-on-primary text-xs font-semibold rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
                                        >
                                            Salvar
                                        </button>
                                        <button
                                            type="button"
                                            data-cancel-edit="edit-cat-panel-{{ $category->id }}"
                                            class="flex-1 sm:flex-initial min-h-[42px] px-3.5 py-2 bg-surface-container text-on-surface-variant text-xs font-medium rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors cursor-pointer"
                                        >
                                            Cancelar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <!-- Categorias Padrão (Somente leitura — RF-CAT-001) -->
            <details class="mt-6 pt-5 border-t border-outline-variant/40">
                <summary class="text-sm font-semibold text-on-surface cursor-pointer select-none flex items-center justify-between">
                    <span>Categorias padrão do sistema ({{ $defaultCategories->count() }})</span>
                    <span class="text-xs font-normal text-on-surface-variant">Somente leitura</span>
                </summary>
                <div class="mt-3 flex flex-wrap gap-2">
                    @forelse ($defaultCategories as $defaultCategory)
                        <span class="px-3 py-1 rounded-full text-xs font-medium bg-secondary-container text-on-secondary-container">
                            {{ $defaultCategory->name }}
                        </span>
                    @empty
                        <p class="text-xs text-on-surface-variant">
                            Nenhuma categoria padrão encontrada. Execute <code>php artisan db:seed --class=CategorySeeder</code>.
                        </p>
                    @endforelse
                </div>
            </details>
        </section>

        <!-- Coluna 2: Tags do Grupo (RF-TAG-001..003) -->
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
            <div class="flex items-center gap-2.5 mb-1">
                <span class="material-symbols-outlined text-primary">sell</span>
                <h2 class="font-display text-xl font-semibold text-on-surface">
                    Tags de visitas
                </h2>
            </div>
            <p class="text-sm text-on-surface-variant mb-5">
                Crie marcadores livres para classificar ocasiões e estilos das visitas (ex.: Date, Romântico, Rodízio, Aniversário).
            </p>

            <!-- Formulário Criar Tag -->
            <form
                method="POST"
                action="{{ route('tags.store') }}"
                class="flex flex-col sm:flex-row gap-3 items-start mb-6"
                novalidate
                autocomplete="off"
                data-ajax-form
            >
                @csrf
                <div class="w-full flex-1">
                    <label for="new-tag-name" class="sr-only">Nome da tag</label>
                    <input
                        id="new-tag-name"
                        name="name"
                        type="text"
                        data-label="nome da tag"
                        maxlength="100"
                        required
                        autocomplete="off"
                        placeholder="Ex.: Date, Vista bonita, Jantar..."
                        class="w-full min-h-[44px] bg-surface-container-lowest border border-outline-variant rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors placeholder:text-on-surface-variant/50"
                    />
                    <p data-field-error="name" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                </div>

                <button
                    type="submit"
                    class="w-full sm:w-auto min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors shrink-0 cursor-pointer"
                >
                    Criar tag
                </button>
            </form>

            <!-- Lista de Tags do Grupo -->
            @if ($tags->isEmpty())
                <div class="rounded-xl bg-surface-container-low border border-outline-variant/30 px-4 py-6 text-center">
                    <p class="text-sm text-on-surface-variant">
                        Nenhuma tag criada ainda pelo seu grupo.
                    </p>
                </div>
            @else
                <ul class="divide-y divide-outline-variant/30">
                    @foreach ($tags as $tag)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0 flex items-center gap-2.5">
                                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-primary-fixed text-on-primary-fixed-variant truncate">
                                        #{{ $tag->name }}
                                    </span>
                                    <span class="text-xs text-on-surface-variant shrink-0">
                                        {{ $tag->visits_count }} {{ $tag->visits_count === 1 ? 'visita' : 'visitas' }}
                                    </span>
                                </div>

                                <!-- Ícones lado a lado: Renomear + Excluir -->
                                <div class="flex items-center gap-1 shrink-0">
                                    <button
                                        type="button"
                                        data-toggle-edit="edit-tag-panel-{{ $tag->id }}"
                                        aria-label="Renomear tag {{ $tag->name }}"
                                        title="Renomear"
                                        class="min-h-[44px] min-w-[44px] rounded-lg text-on-surface-variant hover:text-primary hover:bg-surface-container-low transition-colors inline-flex items-center justify-center cursor-pointer"
                                    >
                                        <span class="material-symbols-outlined text-[20px]">edit</span>
                                    </button>

                                    <form
                                        method="POST"
                                        action="{{ route('tags.destroy', $tag) }}"
                                        data-confirm-title="Excluir tag?"
                                        data-confirm-message="A tag «#{{ $tag->name }}» será excluída e removida de todas as visitas em que estiver marcada."
                                        data-confirm-button="Excluir"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            aria-label="Excluir tag {{ $tag->name }}"
                                            title="Excluir"
                                            class="min-h-[44px] min-w-[44px] rounded-lg text-error hover:bg-error-container/60 transition-colors inline-flex items-center justify-center cursor-pointer"
                                        >
                                            <span class="material-symbols-outlined text-[20px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <!-- Painel inline de renomeação (oculto por padrão) -->
                            <div id="edit-tag-panel-{{ $tag->id }}" data-edit-panel class="hidden mt-3 pt-3 border-t border-outline-variant/25">
                                <form
                                    method="POST"
                                    action="{{ route('tags.update', $tag) }}"
                                    class="flex flex-col sm:flex-row gap-2 items-start"
                                    novalidate
                                    autocomplete="off"
                                    data-ajax-form
                                >
                                    @csrf
                                    @method('PATCH')
                                    <div class="w-full flex-1">
                                        <label for="tag-{{ $tag->id }}" class="sr-only">Novo nome da tag</label>
                                        <input
                                            id="tag-{{ $tag->id }}"
                                            name="name"
                                            type="text"
                                            data-label="nome da tag"
                                            maxlength="100"
                                            required
                                            autocomplete="off"
                                            value="{{ $tag->name }}"
                                            data-original-value="{{ $tag->name }}"
                                            class="w-full min-h-[42px] bg-surface-container-lowest border border-outline-variant rounded-lg px-3.5 py-2 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                                        />
                                        <p data-field-error="name" class="mt-1 text-xs text-error hidden" role="alert"></p>
                                    </div>
                                    <div class="flex items-center gap-2 w-full sm:w-auto">
                                        <button
                                            type="submit"
                                            class="flex-1 sm:flex-initial min-h-[42px] px-4 py-2 bg-primary text-on-primary text-xs font-semibold rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
                                        >
                                            Salvar
                                        </button>
                                        <button
                                            type="button"
                                            data-cancel-edit="edit-tag-panel-{{ $tag->id }}"
                                            class="flex-1 sm:flex-initial min-h-[42px] px-3.5 py-2 bg-surface-container text-on-surface-variant text-xs font-medium rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors cursor-pointer"
                                        >
                                            Cancelar
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-layouts.app>
