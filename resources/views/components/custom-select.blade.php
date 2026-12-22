@props([
    'id',
    'name',
    'options' => [],
    'value' => '',
    'placeholder' => 'Selecione uma opção...',
    'label' => null,
    'required' => false,
    'searchable' => false,
    'searchPlaceholder' => 'Buscar opção...',
    'hasError' => false,
    'submitOnChange' => false,
])

@php
    $selectedValue = (string) ($value ?? '');
    $normalizedOptions = collect($options)->map(function ($option) {
        if (is_array($option)) {
            return [
                'value' => (string) ($option['value'] ?? ''),
                'label' => (string) ($option['label'] ?? ''),
            ];
        }

        return [
            'value' => (string) ($option->id ?? ''),
            'label' => (string) ($option->name ?? ''),
        ];
    })->values();

    $selectedOption = $normalizedOptions->first(
        fn (array $opt) => $opt['value'] === $selectedValue
    );
    $selectedLabel = $selectedOption['label'] ?? null;
@endphp

<div data-custom-select class="relative">
    <input
        type="hidden"
        id="{{ $id }}"
        name="{{ $name }}"
        value="{{ $selectedValue }}"
        data-custom-select-input
        @if ($label) data-label="{{ $label }}" @endif
        @if ($required) data-required="true" @endif
        @if ($submitOnChange) data-submit-on-change="true" @endif
        @if ($hasError) aria-invalid="true" @endif
    />

    <button
        type="button"
        data-custom-select-trigger
        aria-haspopup="listbox"
        aria-expanded="false"
        @class([
            'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-left flex items-center justify-between gap-2 focus:outline-none focus:ring-1 transition-colors cursor-pointer',
            'border-error focus:border-error focus:ring-error' => $hasError,
            'border-outline-variant focus:border-primary focus:ring-primary' => ! $hasError,
        ])
    >
        <span
            data-custom-select-label
            data-placeholder="{{ $placeholder }}"
            @class([
                'truncate',
                'text-on-surface' => $selectedLabel !== null && $selectedValue !== '',
                'text-outline/70' => $selectedLabel === null || $selectedValue === '',
            ])
        >
            {{ $selectedLabel ?? $placeholder }}
        </span>

        <span
            data-custom-select-chevron
            class="material-symbols-outlined text-[20px] text-on-surface-variant shrink-0 transition-transform duration-200"
        >
            expand_more
        </span>
    </button>

    <div
        data-custom-select-menu
        role="listbox"
        class="hidden absolute left-0 right-0 z-50 mt-1.5 bg-surface-container-lowest border border-outline-variant/60 rounded-xl floating-card-shadow overflow-hidden"
    >
        @if ($searchable)
            <div class="p-2.5 border-b border-outline-variant/30 bg-surface-container-low/60">
                <div class="relative">
                    <span class="material-symbols-outlined text-[18px] text-outline absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none">
                        search
                    </span>
                    <input
                        type="text"
                        data-custom-select-search
                        autocomplete="off"
                        placeholder="{{ $searchPlaceholder }}"
                        class="w-full min-h-[38px] pl-9 pr-3 py-1.5 bg-surface-container-lowest border border-outline-variant/80 rounded-lg text-sm text-on-surface placeholder:text-outline/70 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                    />
                </div>
            </div>
        @endif

        <div data-custom-select-list class="max-h-60 overflow-y-auto py-1">
            @foreach ($normalizedOptions as $opt)
                @php
                    $isSelected = $opt['value'] === $selectedValue;
                @endphp
                <button
                    type="button"
                    role="option"
                    aria-selected="{{ $isSelected ? 'true' : 'false' }}"
                    data-custom-select-option
                    data-value="{{ $opt['value'] }}"
                    data-option-label="{{ $opt['label'] }}"
                    @class([
                        'w-full min-h-[42px] px-4 py-2.5 text-sm text-left flex items-center justify-between gap-3 transition-colors cursor-pointer',
                        'bg-primary-fixed/45 text-primary font-semibold' => $isSelected,
                        'text-on-surface hover:bg-surface-container-low' => ! $isSelected,
                    ])
                >
                    <span class="truncate">{{ $opt['label'] }}</span>
                    <span
                        data-custom-select-check
                        @class([
                            'material-symbols-outlined text-[18px] text-primary shrink-0',
                            'hidden' => ! $isSelected,
                        ])
                    >
                        check
                    </span>
                </button>
            @endforeach

            @if ($searchable)
                <p data-custom-select-empty class="hidden px-4 py-3 text-xs text-on-surface-variant text-center">
                    Nenhuma categoria encontrada.
                </p>
            @endif
        </div>
    </div>
</div>
