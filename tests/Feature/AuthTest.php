<?php

namespace Tests\Feature;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_user_with_normalized_email_and_personal_active_group(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'João Silva',
            'email' => '  Joao@Example.COM  ',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'joao@example.com')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->hasVerifiedEmail());

        $activeGroup = $user->activeGroup();
        $this->assertNotNull($activeGroup);
        $this->assertSame(GroupStatus::ACTIVE, $activeGroup->status);

        $this->assertDatabaseHas('group_members', [
            'group_id' => $activeGroup->id,
            'user_id' => $user->id,
            'status' => GroupMemberStatus::ACTIVE->value,
            'left_at' => null,
        ]);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_duplicate_email_case_insensitively(): void
    {
        User::factory()->create(['email' => 'joao@example.com']);

        $response = $this->post('/register', [
            'name' => 'Outro João',
            'email' => '  JOAO@EXAMPLE.COM ',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_rejects_name_longer_than_120_characters(): void
    {
        $response = $this->post('/register', [
            'name' => str_repeat('a', 121),
            'email' => 'joao@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_enforces_strong_password_policy(): void
    {
        $weakPasswords = [
            'Ab1!abc',       // menos de 8 caracteres
            'password123!',  // sem maiúscula
            'PASSWORD123!',  // sem minúscula
            'Password!!!',   // sem número
            'Password123',   // sem caractere especial
        ];

        foreach ($weakPasswords as $weakPassword) {
            $this->post('/register', [
                'name' => 'João Silva',
                'email' => 'joao@example.com',
                'password' => $weakPassword,
                'password_confirmation' => $weakPassword,
            ])->assertSessionHasErrors('password');
        }

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_user_can_login_with_uppercase_email_and_logout(): void
    {
        $user = User::factory()->create([
            'email' => 'joao@example.com',
            'password' => 'Password123!',
        ]);

        $loginResponse = $this->post('/login', [
            'email' => 'JOAO@EXAMPLE.COM',
            'password' => 'Password123!',
        ]);

        $loginResponse->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $logoutResponse = $this->post('/logout');

        $logoutResponse->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'joao@example.com',
            'password' => 'Password123!',
        ]);

        $response = $this->post('/login', [
            'email' => 'joao@example.com',
            'password' => 'WrongPassword!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_ajax_login_returns_portuguese_validation_errors_without_redirect(): void
    {
        $this->postJson('/login', [
            'email' => '',
            'password' => '',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'O campo e-mail é obrigatório.')
            ->assertJsonPath('errors.password.0', 'O campo senha é obrigatório.');

        User::factory()->create([
            'email' => 'joao@example.com',
            'password' => 'Password123!',
        ]);

        $this->postJson('/login', [
            'email' => 'joao@example.com',
            'password' => 'WrongPass123!',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.email.0', 'E-mail ou senha inválidos.');
    }

    public function test_user_can_verify_email_with_signed_url(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertRedirect('/?verified=1');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_user_can_verify_email_from_another_device_without_session_and_with_email_tracker_params(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        // Simula clique vindo do celular (sem sessão autenticada) com parâmetros extras de tracking (Brevo/Outlook)
        $trackedUrl = $verificationUrl.'&_se=brevo_tracker_123&utm_source=transactional';

        $this->get($trackedUrl)
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        // Assinatura adulterada continua sendo bloqueada com 403
        $otherUnverified = User::factory()->unverified()->create();
        $tamperedUrl = route('verification.verify', [
            'id' => $otherUnverified->id,
            'hash' => sha1($otherUnverified->email),
            'expires' => now()->addMinutes(60)->getTimestamp(),
            'signature' => 'assinatura-invalida',
        ]);

        $this->get($tamperedUrl)->assertForbidden();
        $this->assertFalse($otherUnverified->fresh()->hasVerifiedEmail());
    }
}
