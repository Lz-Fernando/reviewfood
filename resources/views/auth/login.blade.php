<x-layouts.guest title="Entrar - Diário Gastronômico">
    <div class="text-center mb-6">
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-on-surface mb-2">
            Bem-vindos ao nosso diário
        </h1>
        <p class="text-sm sm:text-base text-on-surface-variant">
            Onde guardamos nossas melhores memórias e descobertas gastronômicas
        </p>
    </div>

    <form
        class="w-full flex flex-col gap-4"
        method="POST"
        action="{{ route('login') }}"
        novalidate
        autocomplete="off"
        data-ajax-form
        data-success-redirect="{{ route('home') }}"
    >
        @csrf

        <div data-form-general-error role="alert" class="hidden rounded-lg bg-error-container border border-error/30 px-4 py-3 text-xs text-on-error-container text-left"></div>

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
                autofocus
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
            <div class="flex items-center justify-between mb-1.5">
                <label class="block text-xs font-medium text-on-surface-variant" for="password">
                    Senha
                </label>
                <a class="text-xs font-medium text-primary hover:text-primary-container transition-colors" href="{{ route('password.request') }}">
                    Esqueci minha senha
                </a>
            </div>
            <input
                id="password"
                name="password"
                type="password"
                data-label="senha"
                required
                autocomplete="off"
                placeholder="Sua senha"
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
        </div>

        <label class="inline-flex items-center gap-2 text-sm text-on-surface-variant cursor-pointer select-none">
            <input
                type="checkbox"
                name="remember"
                class="rounded border-outline-variant text-primary focus:ring-primary"
            />
            <span>Manter conectado</span>
        </label>

        <button
            type="submit"
            class="w-full min-h-[44px] bg-primary text-on-primary text-sm font-semibold tracking-wide py-3 rounded-lg hover:bg-primary-container transition-colors mt-1 flex items-center justify-center gap-2 cursor-pointer"
        >
            Entrar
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
            Ainda não tem um diário?
            <a class="text-primary font-semibold hover:text-primary-container transition-colors" href="{{ route('register') }}">
                Criar conta
            </a>
        </p>
    </div>
</x-layouts.guest>
