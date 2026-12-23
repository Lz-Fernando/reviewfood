<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmailVerificationController extends Controller
{
    public function notice(Request $request): RedirectResponse|View
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('home'));
        }

        return view('auth.verify-email');
    }

    public function send(Request $request): RedirectResponse|JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $request->wantsJson()
                ? response()->json([], 204)
                : redirect()->intended(route('home'));
        }

        $request->user()->sendEmailVerificationNotification();

        return $request->wantsJson()
            ? response()->json(['message' => 'Link de verificação enviado.'], 202)
            : back()->with('status', 'verification-link-sent');
    }

    /**
     * Confirma o e-mail por URL criptograficamente assinada mesmo quando aberta em outro dispositivo
     * (ex.: cadastro no computador e clique no celular sem sessão autenticada), ignorando parâmetros
     * extras de rastreamento adicionados por provedores de e-mail (Brevo / Outlook SafeLinks).
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $hasValidSig = URL::hasValidSignature(
            $request,
            true,
            fn (string $key): bool => $key !== 'expires'
        );

        if (! $hasValidSig) {
            abort(403, 'Este link de confirmação expirou ou é inválido.');
        }

        if (! Str::isUuid($id)) {
            abort(403);
        }

        $user = User::query()->find($id);

        if ($user === null || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            abort(403);
        }

        if (! $user->hasVerifiedEmail()) {
            if ($user->markEmailAsVerified()) {
                event(new Verified($user));
            }
        }

        if ($request->user()?->id === $user->id) {
            return redirect('/?verified=1')->with('status', 'E-mail confirmado com sucesso!');
        }

        return redirect()
            ->route('login')
            ->with('status', 'E-mail confirmado com sucesso! Agora você já pode entrar na sua conta.');
    }
}
