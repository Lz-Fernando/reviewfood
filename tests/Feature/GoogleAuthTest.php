<?php

namespace Tests\Feature;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\User;
use App\Services\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Contracts\User as SocialiteUser;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(string $id, string $email, string $name = 'Maria Silva'): void
    {
        $socialiteUser = Mockery::mock(SocialiteUser::class);
        $socialiteUser->shouldReceive('getId')->andReturn($id);
        $socialiteUser->shouldReceive('getEmail')->andReturn($email);
        $socialiteUser->shouldReceive('getName')->andReturn($name);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    public function test_google_redirect_returns_friendly_error_when_credentials_are_missing(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors('email');
    }

    public function test_google_redirect_builds_google_oauth_url_with_default_callback_uri(): void
    {
        config([
            'services.google.client_id' => 'fake-google-client-id',
            'services.google.client_secret' => 'fake-google-client-secret',
            'services.google.redirect' => '/auth/google/callback',
        ]);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();
        $targetUrl = $response->headers->get('Location') ?? '';

        $this->assertStringContainsString('accounts.google.com', $targetUrl);
        $this->assertStringContainsString('client_id=fake-google-client-id', $targetUrl);
        $this->assertStringContainsString(urlencode(url('/auth/google/callback')), $targetUrl);
    }

    public function test_google_callback_creates_verified_user_and_personal_group_on_first_login(): void
    {
        $this->mockGoogleUser('google-123', '  Maria@Example.COM  ', 'Maria Silva');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/');

        $user = User::query()->where('email', 'maria@example.com')->first();

        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-123', $user->google_id);
        $this->assertNull($user->password);
        $this->assertTrue($user->hasVerifiedEmail());

        $activeGroup = $user->activeGroup();
        $this->assertNotNull($activeGroup);
        $this->assertSame(GroupStatus::ACTIVE, $activeGroup->status);
        $this->assertDatabaseHas('group_members', [
            'group_id' => $activeGroup->id,
            'user_id' => $user->id,
            'status' => GroupMemberStatus::ACTIVE->value,
        ]);
    }

    public function test_google_callback_logs_in_existing_user_by_google_id_without_duplicating_group(): void
    {
        $user = User::factory()->create([
            'email' => 'maria@example.com',
            'password' => null,
            'google_id' => 'google-123',
        ]);
        $existingGroup = app(GroupService::class)->createPersonalGroup($user);

        $this->mockGoogleUser('google-123', 'maria@example.com', 'Maria Silva');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('groups', 1);
        $this->assertSame($existingGroup->id, $user->activeGroup()?->id);
    }

    public function test_google_callback_links_google_id_and_preserves_password_for_verified_local_account(): void
    {
        $user = User::factory()->create([
            'email' => 'maria@example.com',
            'password' => 'LocalPassword123!',
            'google_id' => null,
        ]);
        $existingGroup = app(GroupService::class)->createPersonalGroup($user);

        $this->mockGoogleUser('google-456', 'MARIA@example.com', 'Maria Silva');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertSame('google-456', $user->google_id);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertNotNull($user->password);
        $this->assertTrue(Hash::check('LocalPassword123!', $user->password));
        $this->assertSame($existingGroup->id, $user->activeGroup()?->id);
    }

    public function test_google_callback_clears_unverified_local_password_and_reset_tokens_ct_017(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'maria@example.com',
            'password' => 'AttackerPassword123!',
            'google_id' => null,
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => 'maria@example.com',
            'token' => Hash::make('fake-reset-token'),
            'created_at' => now(),
        ]);

        $this->mockGoogleUser('google-789', 'Maria@Example.com', 'Maria Real');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNull($user->password);
        $this->assertSame('google-789', $user->google_id);
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertNotNull($user->activeGroup());

        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => 'maria@example.com',
        ]);
    }

    public function test_google_callback_redirects_to_login_when_oauth_fails_or_is_cancelled(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andThrow(new \RuntimeException('Access denied'));

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_google_callback_redirects_to_login_when_google_returns_empty_email(): void
    {
        $this->mockGoogleUser('google-999', '', 'Sem Email');

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }
}
