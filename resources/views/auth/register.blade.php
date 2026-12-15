<x-layouts.guest title="Criar conta - Diário Gastronômico">
    <div class="text-center mb-6">
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface mb-2">
            Comece o seu diário
        </h1>
        <p class="text-sm sm:text-base text-on-surface-variant">
            Crie sua conta para registrar lugares e compartilhar experiências
        </p>
    </div>

    <form
        class="w-full flex flex-col gap-4"
        method="POST"
        action="{{ route('register') }}"
        novalidate
        autocomplete="off"
        data-ajax-form
        data-password-validation
        data-success-redirect="{{ route('verification.notice') }}"
    >
        @csrf

        <div data-form-general-error role="alert" class="hidden rounded-lg bg-error-container border border-error/30 px-4 py-3 text-xs text-on-error-container text-left"></div>

        <div class="w-full text-left">
            <label class="block text-xs font-medium text-on-surface-variant mb-1.5" for="name">
                Nome
            </label>
            <input
                id="name"
                name="name"
                type="text"
                data-label="nome"
                value="{{ old('name') }}"
                maxlength="120"
                required
                autofocus
                autocomplete="off"
                placeholder="Seu nome"
                @error('name') aria-invalid="true" @enderror
                @class([
                    'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors placeholder:text-on-surface-variant/50',
                    'border-error focus:border-error focus:ring-error' => $errors->has('name'),
                    'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('name'),
                ])
            />
            @error('name')
                <p data-server-error-for="name" class="mt-1.5 text-xs text-error">{{ $message }}</p>
            @enderror
            <p data-field-error="name" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
        </div>

        <div class="w-full text-left">
            <label class="block text-xs font-medium text-on-surface-variant mb-1.5" for="email">
                E-mail
            </label>
            <input
                id="email"
                name="email"
                type="email"
                data-label="e-mail"
                value="{{ old('email') }}"
                required
                autocomplete="off"
                placeholder="seu@email.com"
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

        <div class="w-full text-left">
            <label class="block text-xs font-medium text-on-surface-variant mb-1.5" for="password">
                Senha
            </label>
            <input
                id="password"
                name="password"
                type="password"
                data-label="senha"
                required
                autocomplete="new-password"
                placeholder="Mínimo 8 caracteres, Aa1!"
                data-password-input
                @error('password') aria-invalid="true" @enderror
                @class([
                    'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors placeholder:text-on-surface-variant/50',
                    'border-error focus:border-error focus:ring-error' => $errors->has('password'),
                    'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('password'),
                ])
            />
            @error('password')
                <p data-server-error-for="password" class="mt-1.5 text-xs text-error">{{ $message }}</p>
            @enderror
            <p data-field-error="password" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
            <x-password-requirements />
        </div>

        <div class="w-full text-left">
            <label class="block text-xs font-medium text-on-surface-variant mb-1.5" for="password_confirmation">
                Confirmar senha
            </label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                data-label="confirmação de senha"
                required
                autocomplete="new-password"
                placeholder="Repita sua senha"
                data-password-confirm
                @error('password_confirmation') aria-invalid="true" @enderror
                @class([
                    'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors placeholder:text-on-surface-variant/50',
                    'border-error focus:border-error focus:ring-error' => $errors->has('password_confirmation'),
                    'border-outline-variant focus:border-primary focus:ring-primary' => ! $errors->has('password_confirmation'),
                ])
            />
            @error('password_confirmation')
                <p data-server-error-for="password_confirmation" class="mt-1.5 text-xs text-error">{{ $message }}</p>
            @enderror
            <p data-field-error="password_confirmation" class="mt-1.5 text-xs text-error hidden" role="alert"></p>
            <p data-password-confirm-success class="mt-1.5 text-xs text-emerald-700 hidden">As senhas conferem.</p>
        </div>

        <button
            type="submit"
            class="w-full min-h-[44px] bg-primary text-on-primary text-sm font-semibold tracking-wide py-3 rounded-lg hover:bg-primary-container transition-colors mt-1 flex items-center justify-center gap-2 cursor-pointer"
        >
            Criar conta
        </button>

        <div class="relative flex py-2 items-center">
            <div class="flex-grow border-t border-outline-variant/70"></div>
            <span class="shrink-0 mx-4 text-xs text-on-surface-variant">ou</span>
            <div class="flex-grow border-t border-outline-variant/70"></div>
        </div>

        <x-google-button />
    </form>

    <div class="mt-6 text-center">
        <p class="text-sm text-on-surface-variant">
            Já possui uma conta?
            <a class="text-primary font-semibold hover:text-primary-container transition-colors" href="{{ route('login') }}">
                Entrar
            </a>
        </p>
    </div>
</x-layouts.guest>
