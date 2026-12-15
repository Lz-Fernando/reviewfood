<x-layouts.app title="Convite recebido - Diário Gastronômico" activeTab="profile">
    <div class="max-w-lg mx-auto">
        <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/40 floating-card-shadow p-6 sm:p-8 text-center">
            <div class="w-14 h-14 rounded-full bg-primary-fixed text-primary mx-auto mb-4 flex items-center justify-center">
                <span class="material-symbols-outlined text-[28px]" style="font-variation-settings: 'FILL' 1;">favorite</span>
            </div>

            <h1 class="font-display text-2xl font-bold text-on-surface mb-2">
                Você recebeu um convite!
            </h1>

            <p class="text-sm sm:text-base text-on-surface-variant mb-2">
                <strong>{{ $invitation->invitedBy?->name ?? 'Seu(sua) parceiro(a)' }}</strong> convidou você para compartilhar o mesmo diário gastronômico.
            </p>

            <p class="text-xs text-outline mb-6">
                Este convite é válido até {{ $invitation->expires_at->format('d/m/Y \à\s H:i') }}.
            </p>

            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <form method="POST" action="{{ route('invitations.accept', ['token' => $token]) }}" class="flex-1">
                    @csrf
                    <button
                        type="submit"
                        class="w-full min-h-[44px] px-5 py-3 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
                    >
                        Aceitar convite
                    </button>
                </form>

                <form method="POST" action="{{ route('invitations.decline', ['token' => $token]) }}" class="flex-1">
                    @csrf
                    <button
                        type="submit"
                        class="w-full min-h-[44px] px-5 py-3 bg-surface-container text-on-surface-variant text-sm font-medium rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors cursor-pointer"
                    >
                        Recusar
                    </button>
                </form>
            </div>
        </section>
    </div>
</x-layouts.app>
