<x-layouts.guest title="Recuperar senha - Diário Gastronômico">
    <div class="text-center mb-6">
        <h1 class="font-display text-2xl font-bold text-on-surface mb-2">
            Esqueceu sua senha?
        </h1>
        <p class="text-sm text-on-surface-variant">
            Informe seu e-mail cadastrado e enviaremos um link para você escolher uma nova senha.
        </p>
    </div>

    <form
        class="w-full flex flex-col gap-4"
        method="POST"
        action="{{ route('password.email') }}"
        novalidate
        autocomplete="off"
        data-ajax-form
        data-success-message="Enviamos o link de redefinição de senha para o seu e-mail."
    >
        @csrf

        <div data-form-status role="status" class="hidden rounded-lg bg-secondary-container border border-outline-variant/60 px-4 py-3 text-sm text-on-surface text-left"></div>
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

        <button
            type="submit"
            class="w-full min-h-[44px] bg-primary text-on-primary text-sm font-semibold tracking-wide py-3 rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
        >
            Enviar link de recuperação
        </button>
    </form>

    <div class="mt-6 text-center">
        <a class="text-sm text-primary font-semibold hover:text-primary-container transition-colors" href="{{ route('login') }}">
            Voltar para o login
        </a>
    </div>
</x-layouts.guest>
