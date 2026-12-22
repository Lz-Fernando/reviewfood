<x-layouts.app title="Quero conhecer - Diário Gastronômico" activeTab="home">
    @php
        $activeGroup = auth()->user()?->activeGroup();
        $memberCount = $activeGroup
            ? $activeGroup->memberships()->where('status', \App\Enums\GroupMemberStatus::ACTIVE)->count()
            : 0;
    @endphp

    <div class="mb-6">
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
            Quero conhecer
        </h1>
        <p class="text-sm text-on-surface-variant mt-1">
            Sua lista compartilhada de lugares para viver novas experiências gastronômicas.
        </p>
    </div>

    @if ($memberCount < 2)
        <section class="mb-6 bg-primary-fixed/40 border border-outline-variant/60 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined text-primary text-[26px] mt-0.5">favorite</span>
                <div>
                    <h2 class="font-display text-lg font-semibold text-on-surface">
                        Convide seu(sua) parceiro(a)
                    </h2>
                    <p class="text-sm text-on-surface-variant mt-0.5">
                        Você está no seu espaço individual. Vincule a conta do casal para registrar visitas e avaliações secretas juntos.
                    </p>
                </div>
            </div>
            <a
                href="{{ route('partner.index') }}"
                class="min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors inline-flex items-center justify-center shrink-0"
            >
                Gerenciar vínculo
            </a>
        </section>
    @endif

    <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-8 text-center">
        <span class="material-symbols-outlined text-primary/70 text-[44px] mb-3">explore</span>
        <h2 class="font-display text-xl font-semibold text-on-surface mb-2">
            Nenhum restaurante cadastrado ainda
        </h2>
        <p class="text-sm text-on-surface-variant max-w-md mx-auto">
            Comece adicionando os lugares que vocês desejam conhecer juntos pelo botão <strong>+</strong> ou abaixo.
        </p>
        <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
            <a
                href="{{ route('restaurants.create') }}"
                class="min-h-[44px] px-5 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors inline-flex items-center gap-2"
            >
                <span class="material-symbols-outlined text-[18px]">add</span>
                Cadastrar restaurante
            </a>
            <a
                href="{{ route('profile.index') }}"
                class="min-h-[44px] px-5 py-2.5 bg-surface-container text-on-surface text-sm font-medium rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors inline-flex items-center gap-2"
            >
                <span class="material-symbols-outlined text-[18px]">person</span>
                Ir para Perfil
            </a>
        </div>
    </section>
</x-layouts.app>
