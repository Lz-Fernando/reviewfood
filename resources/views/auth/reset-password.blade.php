<x-layouts.guest title="Redefinir senha - Diário Gastronômico">
    <div class="text-center mb-6">
        <h1 class="font-display text-2xl font-bold text-on-surface mb-2">
            Escolha uma nova senha
        </h1>
        <p class="text-sm text-on-surface-variant">
            Defina sua nova senha de acesso para continuar usando o diário.
        </p>
    </div>

    <form
        class="w-full flex flex-col gap-4"
        method="POST"
        action="{{ route('password.update') }}"
        novalidate
        autocomplete="off"
        data-ajax-form
        data-password-validation
        data-success-redirect="{{ route('login') }}"
    >
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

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
                value="{{ old('email', $request->email) }}"
                required
                autocomplete="off"
                @error('email') aria-invalid="true" @enderror
                @class([
                    'w-full min-h-[44px] bg-surface-container-lowest border rounded-lg px-4 py-2.5 text-base text-on-surface focus:outline-none focus:ring-1 transition-colors',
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
                Nova senha
            </label>
            <input
                id="password"
                name="password"
                type="password"
                data-label="nova senha"
                required
                autofocus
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
                Confirmar nova senha
            </label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                data-label="confirmação de senha"
                required
                autocomplete="new-password"
                placeholder="Repita a nova senha"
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
            class="w-full min-h-[44px] bg-primary text-on-primary text-sm font-semibold tracking-wide py-3 rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
        >
            Salvar nova senha
        </button>
    </form>
</x-layouts.guest>
