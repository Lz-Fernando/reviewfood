<x-layouts.app title="Parceiro e convites - Diário Gastronômico" activeTab="profile">
    <div class="mb-6">
        <a href="{{ route('profile.index') }}" class="inline-flex items-center gap-1 text-sm font-medium text-primary hover:text-primary-container mb-2 min-h-[44px]">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            Voltar para o perfil
        </a>
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
            Parceiro e convites
        </h1>
        <p class="text-sm text-on-surface-variant mt-1">
            Gerencie o vínculo compartilhado do casal para registrar lugares, visitas e avaliações juntos.
        </p>
    </div>

    <div class="flex flex-col gap-6 max-w-2xl">
        @if ($partner)
            <!-- Estado: Vínculo Ativo (Casal) -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
                <div class="flex items-center justify-between gap-4 flex-wrap">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-full bg-primary-fixed text-primary font-display text-xl font-bold flex items-center justify-center shrink-0">
                            {{ mb_strtoupper(mb_substr(trim($partner->name), 0, 1)) }}
                        </div>
                        <div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-primary-fixed text-on-primary-fixed-variant mb-1">
                                <span class="material-symbols-outlined text-[14px]" style="font-variation-settings: 'FILL' 1;">favorite</span>
                                Vínculo ativo
                            </span>
                            <h2 class="font-display text-xl font-semibold text-on-surface">{{ $partner->name }}</h2>
                            <p class="text-sm text-on-surface-variant">{{ $partner->email }}</p>
                        </div>
                    </div>
                </div>

                <div class="mt-6 pt-5 border-t border-outline-variant/40">
                    <h3 class="text-sm font-semibold text-on-surface mb-1">Encerrar vínculo</h3>
                    <p class="text-xs text-on-surface-variant mb-4">
                        Ao desvincular, o grupo compartilhado atual será encerrado e cada um receberá um novo espaço individual limpo. As visitas em que você participou continuarão disponíveis em modo somente leitura em Perfil &gt; Histórico anterior.
                    </p>
                    <form
                        method="POST"
                        action="{{ route('partner.unlink') }}"
                        data-confirm-title="Encerrar vínculo do casal?"
                        data-confirm-message="O grupo atual será encerrado e um novo espaço individual limpo será criado para cada um. Suas visitas anteriores continuarão acessíveis para leitura em Histórico anterior."
                        data-confirm-button="Sim, desvincular"
                        data-confirm-icon="heart_broken"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="min-h-[44px] px-5 py-2.5 bg-error-container text-on-error-container text-sm font-semibold rounded-lg border border-error/20 hover:bg-error hover:text-on-error transition-colors cursor-pointer"
                        >
                            Desvincular parceiro(a)
                        </button>
                    </form>
                </div>
            </section>
        @else
            <!-- Estado: Sem Parceiro — Enviar Convite -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
                <h2 class="font-display text-xl font-semibold text-on-surface mb-1">
                    Convidar parceiro(a)
                </h2>
                <p class="text-sm text-on-surface-variant mb-5">
                    Informe o e-mail do seu(sua) parceiro(a). Enviaremos um link seguro válido por 7 dias para formar o grupo compartilhado.
                </p>

                <form
                    method="POST"
                    action="{{ route('partner.invitations.store') }}"
                    class="flex flex-col sm:flex-row gap-3 items-start"
                    novalidate
                    autocomplete="off"
                    data-ajax-form
                >
                    @csrf
                    <div class="w-full flex-1">
                        <label for="email" class="sr-only">E-mail do(a) parceiro(a)</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            data-label="e-mail"
                            value="{{ old('email') }}"
                            required
                            autocomplete="off"
                            placeholder="parceiro@email.com"
                            @error('email') aria-invalid="true" @enderror
                            @class([
                                'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors placeholder:text-on-surface-variant/50',
                                'border-error focus:border-error focus:ring-error' => $errors->has('email'),
                                'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('email'),
                            ])
                        />
                        @error('email')
                            <p data-server-error-for="email" class="mt-1.5 text-xs text-error">{{ $message }}</p>
                        @enderror
                        <p data-field-error="email" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                    </div>

                    <button
                        type="submit"
                        class="w-full sm:w-auto min-h-[44px] px-6 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors shrink-0 cursor-pointer"
                    >
                        Enviar convite
                    </button>
                </form>
            </section>

            <!-- Convites Enviados Pendentes -->
            @if ($sentInvitations->isNotEmpty())
                <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
                    <h2 class="font-display text-lg font-semibold text-on-surface mb-3">
                        Convites enviados pendentes
                    </h2>
                    <ul class="divide-y divide-outline-variant/30">
                        @foreach ($sentInvitations as $invitation)
                            <li class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-4 flex-wrap">
                                <div>
                                    <p class="text-sm font-medium text-on-surface">{{ $invitation->invited_email }}</p>
                                    <p class="text-xs text-on-surface-variant">
                                        Expira em {{ $invitation->expires_at->format('d/m/Y \à\s H:i') }}
                                    </p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-secondary-container text-on-secondary-container">
                                    Aguardando aceite
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        @endif

        <!-- Convites Recebidos Pendentes -->
        @if ($receivedInvitations->isNotEmpty())
            <section class="bg-surface-container-lowest rounded-2xl border border-primary/30 memory-card-shadow p-6">
                <h2 class="font-display text-lg font-semibold text-on-surface mb-1">
                    Convites recebidos
                </h2>
                <p class="text-xs text-on-surface-variant mb-4">
                    Ao aceitar, você passa a compartilhar o mesmo espaço de restaurantes e visitas.
                </p>

                <div class="flex flex-col gap-4">
                    @foreach ($receivedInvitations as $invitation)
                        <div class="rounded-xl bg-surface-container-low border border-outline-variant/40 p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div>
                                <p class="text-sm font-semibold text-on-surface">
                                    {{ $invitation->invitedBy?->name ?? 'Alguém' }} convidou você
                                </p>
                                <p class="text-xs text-on-surface-variant mt-0.5">
                                    Válido até {{ $invitation->expires_at->format('d/m/Y \à\s H:i') }}
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('partner.invitations.accept', $invitation) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="min-h-[44px] px-4 py-2 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
                                    >
                                        Aceitar
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('partner.invitations.decline', $invitation) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="min-h-[44px] px-4 py-2 bg-surface-container text-on-surface-variant text-sm font-medium rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors cursor-pointer"
                                    >
                                        Recusar
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
