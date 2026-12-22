<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\GroupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse;

class GoogleAuthController extends Controller
{
    public function __construct(
        private GroupService $groupService,
    ) {}

    public function redirect(): RedirectResponse
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()
                ->route('login')
                ->withErrors(['email' => 'O login com Google ainda não está configurado neste ambiente.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect('/login')->withErrors(['email' => 'Não foi possível autenticar com o Google.']);
        }

        $googleId = $googleUser->getId();
        $email = mb_strtolower(trim((string) $googleUser->getEmail()));
        $name = Str::limit(trim((string) $googleUser->getName()) ?: 'Usuário', 120, '');

        if (empty($googleId) || $email === '') {
            return redirect('/login')->withErrors(['email' => 'Não foi possível obter os dados da conta Google.']);
        }

        $user = DB::transaction(function () use ($googleId, $email, $name): User {
            $user = User::query()->where('google_id', $googleId)->first() ?? User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

            if ($user !== null) {
                if (! $user->hasVerifiedEmail()) {
                    $user->forceFill([
                        'password' => null,
                        'google_id' => $googleId,
                        'email_verified_at' => now(),
                    ])->save();

                    DB::table('password_reset_tokens')->whereRaw('LOWER(email) = ?', [$email])->delete();
                } else {
                    $user->update([
                        'google_id' => $googleId,
                    ]);
                }
            } else {
                $user = User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => null,
                    'google_id' => $googleId,
                ]);

                $user->forceFill([
                    'email_verified_at' => now(),
                ])->save();
            }

            if ($user->activeGroup() === null) {
                $this->groupService->createPersonalGroup($user);
            }

            return $user;
        });

        Auth::login($user, true);

        $request->session()->regenerate();

        return redirect()->intended(config('fortify.home', '/'));
    }
}
