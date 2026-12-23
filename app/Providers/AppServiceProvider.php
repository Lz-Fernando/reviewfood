<?php

namespace App\Providers;

use App\Mail\Transports\BrevoApiTransport;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', function (array $config = []): BrevoApiTransport {
            $apiKey = (string) ($config['key'] ?? config('services.brevo.key', ''));

            return new BrevoApiTransport($apiKey);
        });

        VerifyEmail::toMailUsing(function (object $notifiable, string $verificationUrl): MailMessage {
            return (new MailMessage)
                ->subject('Confirme seu e-mail - '.config('app.name'))
                ->markdown('emails.verify-email', [
                    'user' => $notifiable,
                    'verificationUrl' => $verificationUrl,
                ]);
        });
    }
}
