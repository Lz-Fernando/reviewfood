<x-layouts.app title="Perfil - Diário Gastronômico" activeTab="profile">
    <div class="mb-6">
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface">
            Meu perfil
        </h1>
        <p class="text-sm text-on-surface-variant mt-1">
            Gerencie seus dados pessoais, vínculo do casal e configurações do diário.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Resumo e Atalhos -->
        <div class="lg:col-span-5 flex flex-col gap-5">
            <!-- Cartão de Identidade -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-full bg-primary-fixed text-primary font-display text-xl font-bold flex items-center justify-center shrink-0">
                        {{ mb_strtoupper(mb_substr(trim($user->name), 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="font-display text-lg font-semibold text-on-surface truncate">{{ $user->name }}</h2>
                        <p class="text-sm text-on-surface-variant truncate">{{ $user->email }}</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-secondary-container text-on-secondary-container">
                                <span class="material-symbols-outlined text-[14px]">verified</span>
                                E-mail verificado
                            </span>
                            @if ($user->google_id)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-surface-container text-on-surface-variant">
                                    Google vinculado
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            <!-- Menu de Seções do Perfil (TEL-10) -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow divide-y divide-outline-variant/30 overflow-hidden">
                <a href="{{ route('partner.index') }}" class="min-h-[56px] px-5 py-4 flex items-center justify-between gap-3 hover:bg-surface-container-low transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined text-primary">favorite</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-on-surface">Parceiro e convites</p>
                            <p class="text-xs text-on-surface-variant truncate">
                                @if ($partner)
                                    Vinculado(a) com {{ $partner->name }}
                                @elseif ($pendingReceivedCount > 0)
                                    Você tem {{ $pendingReceivedCount }} convite(s) pendente(s)
                                @elseif ($pendingSentCount > 0)
                                    Convite enviado aguardando aceite
                                @else
                                    Sem vínculo ativo — convidar parceiro(a)
                                @endif
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($pendingReceivedCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-primary text-on-primary text-xs font-semibold">
                                {{ $pendingReceivedCount }}
                            </span>
                        @endif
                        <span class="material-symbols-outlined text-outline">chevron_right</span>
                    </div>
                </a>

                <a href="{{ route('taxonomies.index') }}" class="min-h-[56px] px-5 py-4 flex items-center justify-between gap-3 hover:bg-surface-container-low transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined text-primary">label</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-on-surface">Categorias e tags</p>
                            <p class="text-xs text-on-surface-variant truncate">
                                {{ $customCategoriesCount }} categoria(s) personalizada(s) · {{ $tagsCount }} tag(s)
                            </p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-outline shrink-0">chevron_right</span>
                </a>

                <a href="{{ route('restaurants.archived') }}" class="min-h-[56px] px-5 py-4 flex items-center justify-between gap-3 hover:bg-surface-container-low transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined text-primary">archive</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-on-surface">Restaurantes arquivados</p>
                            <p class="text-xs text-on-surface-variant truncate">
                                {{ $archivedRestaurantsCount ?? 0 }} restaurante(s) arquivado(s)
                            </p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-outline shrink-0">chevron_right</span>
                </a>

                <a href="{{ route('profile.history.index') }}" class="min-h-[56px] px-5 py-4 flex items-center justify-between gap-3 hover:bg-surface-container-low transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined text-primary">history</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-on-surface">Histórico anterior</p>
                            <p class="text-xs text-on-surface-variant truncate">
                                {{ $pastHistoryVisitsCount ?? 0 }} visita(s) de grupo(s) encerrado(s) · somente leitura
                            </p>
                        </div>
                    </div>
                    <span class="material-symbols-outlined text-outline shrink-0">chevron_right</span>
                </a>
            </section>

            <!-- Logout -->
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button
                    type="submit"
                    class="w-full min-h-[44px] px-5 py-3 bg-surface-container text-error text-sm font-semibold rounded-xl border border-outline-variant/60 hover:bg-error-container/50 transition-colors flex items-center justify-center gap-2 cursor-pointer"
                >
                    <span class="material-symbols-outlined text-[20px]">logout</span>
                    Sair da conta
                </button>
            </form>
        </div>

        <!-- Formulários de Dados Pessoais e Senha -->
        <div class="lg:col-span-7 flex flex-col gap-6">
            <!-- Editar Perfil (Fortify updateProfileInformation) -->
            <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
                <h2 class="font-display text-xl font-semibold text-on-surface mb-1">
                    Dados pessoais
                </h2>
                <p class="text-sm text-on-surface-variant mb-5">
                    Atualize seu nome ou e-mail. Se alterar o e-mail, será necessário confirmar o novo endereço.
                </p>

                @if (session('status') === 'profile-information-updated')
                    <div role="status" class="mb-4 rounded-lg bg-primary-fixed/50 border border-primary/20 px-4 py-3 text-sm text-on-primary-fixed">
                        Dados pessoais atualizados com sucesso.
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('user-profile-information.update') }}"
                    class="flex flex-col gap-4"
                    novalidate
                    autocomplete="off"
                    data-ajax-form
                    data-success-message="Dados pessoais atualizados com sucesso."
                >
                    @csrf
                    @method('PUT')

                    <div data-form-status role="status" class="hidden rounded-lg bg-primary-fixed/50 border border-primary/20 px-4 py-3 text-sm text-on-primary-fixed"></div>
                    <div data-form-general-error role="alert" class="hidden rounded-lg bg-error-container border border-error/30 px-4 py-3 text-xs text-on-error-container"></div>

                    <div>
                        <label for="name" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                            Nome
                        </label>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            data-label="nome"
                            maxlength="120"
                            required
                            autocomplete="off"
                            value="{{ old('name', $user->name) }}"
                            @error('name', 'updateProfileInformation') aria-invalid="true" @enderror
                            @class([
                                'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors',
                                'border-error focus:border-error focus:ring-error' => $errors->updateProfileInformation->has('name'),
                                'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->updateProfileInformation->has('name'),
                            ])
                        />
                        @error('name', 'updateProfileInformation')
                            <p data-server-error-for="name" class="mt-1.5 text-xs text-error">{{ $message }}</p>
                        @enderror
                        <p data-field-error="name" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                            E-mail
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            data-label="e-mail"
                            required
                            autocomplete="off"
                            value="{{ old('email', $user->email) }}"
                            @error('email', 'updateProfileInformation') aria-invalid="true" @enderror
                            @class([
                                'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors',
                                'border-error focus:border-error focus:ring-error' => $errors->updateProfileInformation->has('email'),
                                'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->updateProfileInformation->has('email'),
                            ])
                        />
                        @error('email', 'updateProfileInformation')
                            <p data-server-error-for="email" class="mt-1.5 text-xs text-error">{{ $message }}</p>
                        @enderror
                        <p data-field-error="email" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                    </div>

                    <div class="pt-1">
                        <button
                            type="submit"
                            class="min-h-[44px] px-6 py-2.5 bg-primary text-on-primary text-sm font-semibold rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
                        >
                            Salvar alterações
                        </button>
                    </div>
                </form>
            </section>

            <!-- Alterar Senha (somente contas com senha local — RF-AUT-005) -->
            @if ($user->password !== null)
                <section class="bg-surface-container-lowest rounded-2xl border border-outline-variant/30 memory-card-shadow p-6">
                    <h2 class="font-display text-xl font-semibold text-on-surface mb-1">
                        Alterar senha
                    </h2>
                    <p class="text-sm text-on-surface-variant mb-5">
                        Use uma senha forte para manter sua conta protegida.
                    </p>

                    @if (session('status') === 'password-updated')
                        <div role="status" class="mb-4 rounded-lg bg-primary-fixed/50 border border-primary/20 px-4 py-3 text-sm text-on-primary-fixed">
                            Senha atualizada com sucesso.
                        </div>
                    @endif

                    <form
                        method="POST"
                        action="{{ route('user-password.update') }}"
                        class="flex flex-col gap-4"
                        novalidate
                        autocomplete="off"
                        data-ajax-form
                        data-password-validation
                        data-reset-on-success
                        data-success-message="Senha atualizada com sucesso."
                    >
                        @csrf
                        @method('PUT')

                        <div data-form-status role="status" class="hidden rounded-lg bg-primary-fixed/50 border border-primary/20 px-4 py-3 text-sm text-on-primary-fixed"></div>
                        <div data-form-general-error role="alert" class="hidden rounded-lg bg-error-container border border-error/30 px-4 py-3 text-xs text-on-error-container"></div>

                        <div>
                            <label for="current_password" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                                Senha atual
                            </label>
                            <input
                                id="current_password"
                                name="current_password"
                                type="password"
                                data-label="senha atual"
                                required
                                autocomplete="off"
                                @error('current_password', 'updatePassword') aria-invalid="true" @enderror
                                @class([
                                    'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors',
                                    'border-error focus:border-error focus:ring-error' => $errors->updatePassword->has('current_password'),
                                    'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->updatePassword->has('current_password'),
                                ])
                            />
                            @error('current_password', 'updatePassword')
                                <p data-server-error-for="current_password" class="mt-1.5 text-xs text-error">{{ $message }}</p>
                            @enderror
                            <p data-field-error="current_password" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                        </div>

                        <div>
                            <label for="password" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                                Nova senha
                            </label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                data-label="nova senha"
                                required
                                autocomplete="new-password"
                                data-password-input
                                @error('password', 'updatePassword') aria-invalid="true" @enderror
                                @class([
                                    'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors',
                                    'border-error focus:border-error focus:ring-error' => $errors->updatePassword->has('password'),
                                    'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->updatePassword->has('password'),
                                ])
                            />
                            @error('password', 'updatePassword')
                                <p data-server-error-for="password" class="mt-1.5 text-xs text-error">{{ $message }}</p>
                            @enderror
                            <p data-field-error="password" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                            <x-password-requirements />
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-medium text-on-surface-variant mb-1.5">
                                Confirmar nova senha
                            </label>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                data-label="confirmação de senha"
                                required
                                autocomplete="new-password"
                                data-password-confirm
                                @error('password_confirmation', 'updatePassword') aria-invalid="true" @enderror
                                @class([
                                    'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors',
                                    'border-error focus:border-error focus:ring-error' => $errors->updatePassword->has('password_confirmation'),
                                    'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->updatePassword->has('password_confirmation'),
                                ])
                            />
                            @error('password_confirmation', 'updatePassword')
                                <p data-server-error-for="password_confirmation" class="mt-1.5 text-xs text-error">{{ $message }}</p>
                            @enderror
                            <p data-field-error="password_confirmation" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
                            <p data-password-confirm-success class="mt-1.5 text-xs text-emerald-700 hidden">As senhas conferem.</p>
                        </div>

                        <div class="pt-1">
                            <button
                                type="submit"
                                class="min-h-[44px] px-6 py-2.5 bg-surface-container text-on-surface text-sm font-semibold rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors cursor-pointer"
                            >
                                Atualizar senha
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>
    </div>
</x-layouts.app>
