<div
    id="app-confirm-modal"
    role="dialog"
    aria-modal="true"
    aria-labelledby="app-confirm-title"
    aria-describedby="app-confirm-message"
    class="fixed inset-0 z-[100] hidden items-center justify-center p-4"
>
    <!-- Backdrop -->
    <div
        data-confirm-backdrop
        class="fixed inset-0 bg-on-surface/40 backdrop-blur-xs transition-opacity"
    ></div>

    <!-- Modal Surface (DESIGN.md Level 2 Floating Element) -->
    <div class="relative z-10 w-full max-w-sm bg-surface-container-lowest rounded-2xl border border-outline-variant/40 floating-card-shadow p-6 text-center">
        <div class="w-12 h-12 rounded-full bg-error-container text-error mx-auto mb-4 flex items-center justify-center">
            <span data-confirm-icon class="material-symbols-outlined text-[24px]">delete</span>
        </div>

        <h2 id="app-confirm-title" data-confirm-title-el class="font-display text-xl font-bold text-on-surface mb-2">
            Confirmar exclusão
        </h2>

        <p id="app-confirm-message" data-confirm-message-el class="text-sm text-on-surface-variant leading-relaxed mb-6">
            Tem certeza que deseja continuar?
        </p>

        <div class="flex flex-col-reverse sm:flex-row gap-2.5">
            <button
                type="button"
                data-confirm-cancel
                class="flex-1 min-h-[44px] px-4 py-2.5 bg-surface-container text-on-surface text-sm font-semibold rounded-xl border border-outline-variant/70 hover:bg-surface-container-high transition-colors cursor-pointer"
            >
                Cancelar
            </button>

            <button
                type="button"
                data-confirm-accept
                class="flex-1 min-h-[44px] px-4 py-2.5 bg-error text-on-error text-sm font-semibold rounded-xl hover:opacity-90 transition-opacity cursor-pointer"
            >
                Excluir
            </button>
        </div>
    </div>
</div>
