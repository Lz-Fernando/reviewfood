<x-layouts.guest title="Verifique seu e-mail - Diário Gastronômico">
    <div class="text-center mb-6">
        <div class="w-12 h-12 rounded-full bg-primary-fixed text-primary mx-auto mb-3 flex items-center justify-center">
            <span class="material-symbols-outlined text-[24px]">mark_email_unread</span>
        </div>
        <h1 class="font-display text-2xl font-bold text-on-surface mb-2">
            Confirme seu e-mail
        </h1>
        <p class="text-sm text-on-surface-variant">
            Enviamos um link de confirmação para <strong>{{ auth()->user()->email }}</strong>. Clique no link para liberar o acesso completo ao diário.
        </p>
    </div>

    @if (session('mail_warning'))
        <div role="alert" class="mb-5 rounded-lg bg-error-container border border-error/30 px-4 py-3 text-sm text-on-error-container text-left">
            {{ session('mail_warning') }}
        </div>
    @elseif (session('status') === 'verification-link-sent')
        <div role="status" class="mb-5 rounded-lg bg-primary-fixed/60 border border-primary/20 px-4 py-3 text-sm text-on-primary-fixed text-left">
            Um novo link de verificação foi enviado para o seu e-mail.
        </div>
    @endif

    <div class="flex flex-col gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button
                type="submit"
                class="w-full min-h-[44px] bg-primary text-on-primary text-sm font-semibold tracking-wide py-3 rounded-lg hover:bg-primary-container transition-colors cursor-pointer"
            >
                Reenviar e-mail de verificação
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="w-full min-h-[44px] bg-surface-container text-on-surface-variant text-sm font-medium py-3 rounded-lg border border-outline-variant hover:bg-surface-container-high transition-colors cursor-pointer"
            >
                Sair da conta
            </button>
        </form>
    </div>
</x-layouts.guest>
