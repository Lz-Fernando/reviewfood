@props([
    'action',
    'method' => 'POST',
    'restaurant' => null,
    'coverPhotoUrl' => null,
    'customCategories' => collect(),
    'defaultCategories' => collect(),
    'submitLabel' => 'Salvar restaurante',
    'cancelUrl' => url('/'),
])

@php
    $selectedCategoryId = old('category_id', $restaurant?->category_id ?? '');
    $hasExistingCover = $coverPhotoUrl !== null;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="flex flex-col gap-5"
    novalidate
    autocomplete="off"
    data-ajax-form
>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div data-form-status role="status" class="hidden rounded-lg bg-primary-fixed/50 border border-primary/20 px-4 py-3 text-sm text-on-primary-fixed"></div>
    <div data-form-general-error role="alert" class="hidden rounded-lg bg-error-container border border-error/30 px-4 py-3 text-xs text-on-error-container"></div>

    <!-- Nome (obrigatório) -->
    <div>
        <label for="restaurant-name" class="block text-xs font-medium text-on-surface-variant mb-1.5">
            Nome do restaurante <span class="text-primary">*</span>
        </label>
        <input
            id="restaurant-name"
            name="name"
            type="text"
            data-label="nome"
            maxlength="180"
            required
            autocomplete="off"
            placeholder="Ex.: Casa Toscana, Omakase Sushi..."
            value="{{ old('name', $restaurant?->name ?? '') }}"
            @error('name') aria-invalid="true" @enderror
            @class([
                'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface placeholder:text-outline/70 focus:outline-none focus:ring-1 transition-colors',
                'border-error focus:border-error focus:ring-error' => $errors->has('name'),
                'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('name'),
            ])
        />
        @error('name')
            <p data-server-error-for="name" class="mt-1.5 text-xs text-error">{{ $message }}</p>
        @enderror
        <p data-field-error="name" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
    </div>

    <!-- Categoria principal (obrigatória) -->
    <div>
        <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="restaurant-category" class="block text-xs font-medium text-on-surface-variant">
                Categoria principal <span class="text-primary">*</span>
            </label>
            <a href="{{ route('taxonomies.index') }}" class="text-xs font-medium text-primary hover:underline">
                Gerenciar categorias
            </a>
        </div>

        <select
            id="restaurant-category"
            name="category_id"
            data-label="categoria"
            required
            @error('category_id') aria-invalid="true" @enderror
            @class([
                'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors',
                'border-error focus:border-error focus:ring-error' => $errors->has('category_id'),
                'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('category_id'),
            ])
        >
            <option value="">Selecione uma categoria...</option>

            @if ($customCategories->isNotEmpty())
                <optgroup label="Categorias personalizadas do grupo">
                    @foreach ($customCategories as $category)
                        <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </optgroup>
            @endif

            <optgroup label="Categorias padrão">
                @foreach ($defaultCategories as $category)
                    <option value="{{ $category->id }}" @selected($selectedCategoryId === $category->id)>
                        {{ $category->name }}
                    </option>
                @endforeach
            </optgroup>
        </select>
        @error('category_id')
            <p data-server-error-for="category_id" class="mt-1.5 text-xs text-error">{{ $message }}</p>
        @enderror
        <p data-field-error="category_id" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
    </div>

    <!-- Endereço em texto livre (opcional) -->
    <div>
        <label for="restaurant-address" class="block text-xs font-medium text-on-surface-variant mb-1.5">
            Endereço ou bairro <span class="text-outline font-normal">(opcional)</span>
        </label>
        <input
            id="restaurant-address"
            name="address"
            type="text"
            data-label="endereço"
            maxlength="500"
            autocomplete="off"
            placeholder="Ex.: Jardins, São Paulo — Rua Oscar Freire, 120"
            value="{{ old('address', $restaurant?->address ?? '') }}"
            @error('address') aria-invalid="true" @enderror
            @class([
                'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface placeholder:text-outline/70 focus:outline-none focus:ring-1 transition-colors',
                'border-error focus:border-error focus:ring-error' => $errors->has('address'),
                'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('address'),
            ])
        />
        @error('address')
            <p data-server-error-for="address" class="mt-1.5 text-xs text-error">{{ $message }}</p>
        @enderror
        <p data-field-error="address" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
    </div>

    <!-- Foto de capa com compressão client-side (opcional) -->
    <div data-photo-uploader>
        <div class="flex items-center justify-between gap-2 mb-1.5">
            <label for="restaurant-cover-photo" class="block text-xs font-medium text-on-surface-variant">
                Foto de capa <span class="text-outline font-normal">(opcional)</span>
            </label>
            <span data-photo-meta class="text-xs font-medium text-primary hidden"></span>
        </div>

        @if ($restaurant !== null)
            <input
                type="hidden"
                name="remove_cover_photo"
                value="0"
                data-remove-photo-input
            />
        @endif

        <div
            data-photo-dropzone
            @class([
                'rounded-xl border border-dashed bg-surface-container-low/60 p-4 transition-colors',
                'border-error' => $errors->has('cover_photo'),
                'border-outline-variant' => ! $errors->has('cover_photo'),
            ])
        >
            <!-- Preview da capa (existente ou recém-selecionada) -->
            <div data-photo-preview-wrapper class="{{ $hasExistingCover ? '' : 'hidden' }} mb-3">
                <div class="relative rounded-xl overflow-hidden bg-surface-container aspect-[16/9]">
                    <img
                        data-photo-preview
                        @if ($hasExistingCover) src="{{ $coverPhotoUrl }}" @endif
                        alt="Pré-visualização da foto de capa"
                        class="w-full h-full object-cover"
                    />
                    <button
                        type="button"
                        data-clear-photo
                        class="absolute top-2.5 right-2.5 min-h-[36px] px-3 py-1.5 rounded-full bg-inverse-surface/85 text-inverse-on-surface text-xs font-medium backdrop-blur-sm hover:bg-error transition-colors inline-flex items-center gap-1 cursor-pointer"
                    >
                        <span class="material-symbols-outlined text-[16px]">delete</span>
                        Remover foto
                    </button>
                </div>
            </div>

            <!-- Estado vazio do seletor -->
            <div data-photo-empty class="{{ $hasExistingCover ? 'hidden' : '' }} flex flex-col items-center justify-center text-center py-3">
                <span class="w-11 h-11 rounded-full bg-primary-fixed/60 text-primary flex items-center justify-center mb-2">
                    <span class="material-symbols-outlined text-[24px]">add_a_photo</span>
                </span>
                <p class="text-sm font-medium text-on-surface">
                    Adicione uma foto do ambiente ou prato favorito
                </p>
                <p class="text-xs text-on-surface-variant mt-0.5">
                    JPEG, PNG ou WebP · otimizada automaticamente antes do envio
                </p>
            </div>

            <div class="mt-3 flex justify-center">
                <label
                    for="restaurant-cover-photo"
                    class="min-h-[44px] px-4 py-2 rounded-lg bg-surface-container-lowest border border-outline-variant text-xs font-semibold text-on-surface hover:bg-surface-container transition-colors inline-flex items-center gap-2 cursor-pointer"
                >
                    <span class="material-symbols-outlined text-[18px] text-primary">upload</span>
                    Escolher imagem
                </label>
                <input
                    id="restaurant-cover-photo"
                    name="cover_photo"
                    type="file"
                    data-label="foto de capa"
                    data-compress-image
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                />
            </div>
        </div>

        @error('cover_photo')
            <p data-server-error-for="cover_photo" class="mt-1.5 text-xs text-error">{{ $message }}</p>
        @enderror
        <p data-field-error="cover_photo" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
    </div>

    <!-- Observações (opcional) -->
    <div>
        <label for="restaurant-notes" class="block text-xs font-medium text-on-surface-variant mb-1.5">
            Observações <span class="text-outline font-normal">(opcional)</span>
        </label>
        <textarea
            id="restaurant-notes"
            name="notes"
            rows="3"
            data-label="observações"
            maxlength="2000"
            autocomplete="off"
            placeholder="Ex.: Indicação de amigos, pedir mesa na varanda, famoso pelo risoto de funghi..."
            @error('notes') aria-invalid="true" @enderror
            @class([
                'w-full bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface placeholder:text-outline/70 focus:outline-none focus:ring-1 transition-colors resize-y',
                'border-error focus:border-error focus:ring-error' => $errors->has('notes'),
                'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('notes'),
            ])
        >{{ old('notes', $restaurant?->notes ?? '') }}</textarea>
        @error('notes')
            <p data-server-error-for="notes" class="mt-1.5 text-xs text-error">{{ $message }}</p>
        @enderror
        <p data-field-error="notes" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
    </div>

    <!-- Botões de ação -->
    <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
        <a
            href="{{ $cancelUrl }}"
            class="min-h-[44px] px-5 py-2.5 rounded-lg bg-surface-container text-on-surface text-sm font-semibold hover:bg-surface-container-high transition-colors inline-flex items-center justify-center"
        >
            Cancelar
        </a>

        <button
            type="submit"
            class="min-h-[44px] px-6 py-2.5 rounded-lg bg-primary text-on-primary text-sm font-semibold hover:bg-primary-container transition-colors inline-flex items-center justify-center gap-2 cursor-pointer"
        >
            <span class="material-symbols-outlined text-[18px]">check</span>
            {{ $submitLabel }}
        </button>
    </div>
</form>
