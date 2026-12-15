<?php

namespace Tests\Feature;

use App\Enums\GroupInvitationStatus;
use App\Models\User;
use App\Services\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase1ViewsTest extends TestCase
{
    use RefreshDatabase;

    private GroupService $groupService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
    }

    public function test_guest_authentication_views_render_successfully(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('login'), false)
            ->assertSee(route('auth.google.redirect'), false)
            ->assertSee('Entrar com Google')
            ->assertSee('viewBox="0 0 24 24"', false)
            ->assertSee(route('register'), false)
            ->assertSee(route('password.request'), false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('register'), false)
            ->assertSee('password_confirmation', false)
            ->assertSee('data-password-validation', false)
            ->assertSee('Entrar com Google')
            ->assertSee(route('auth.google.redirect'), false);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee(route('password.email'), false);

        $this->get('/reset-password/sample-token?email=joao@example.com')
            ->assertOk()
            ->assertSee(route('password.update'), false)
            ->assertSee('sample-token', false)
            ->assertSee('joao@example.com', false);
    }

    public function test_unverified_user_sees_email_verification_screen(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'joao@example.com']);

        $this->actingAs($user)
            ->get(route('home'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('joao@example.com')
            ->assertSee(route('verification.send'), false);
    }

    public function test_verified_user_sees_authenticated_home_and_profile_screens(): void
    {
        $localUser = User::factory()->create([
            'name' => 'João Silva',
            'email' => 'joao@example.com',
        ]);
        $this->groupService->createPersonalGroup($localUser);

        $this->actingAs($localUser)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Quero conhecer')
            ->assertSee(route('partner.index'), false);

        $this->actingAs($localUser)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('João Silva')
            ->assertSee('joao@example.com')
            ->assertSee('Parceiro e convites')
            ->assertSee('Alterar senha');

        $googleOnlyUser = User::factory()->create([
            'name' => 'Maria Google',
            'email' => 'maria@example.com',
            'password' => null,
            'google_id' => 'google-999',
        ]);
        $this->groupService->createPersonalGroup($googleOnlyUser);

        $this->actingAs($googleOnlyUser)
            ->get(route('profile.index'))
            ->assertOk()
            ->assertSee('Maria Google')
            ->assertDontSee('Alterar senha');
    }

    public function test_user_can_update_profile_with_normalized_email_and_max_120_name(): void
    {
        $user = User::factory()->create([
            'name' => 'João Antigo',
            'email' => 'joao@example.com',
        ]);
        $this->groupService->createPersonalGroup($user);

        $this->actingAs($user)
            ->put(route('user-profile-information.update'), [
                'name' => 'João Atualizado',
                'email' => '  JOAO@EXAMPLE.COM  ',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('João Atualizado', $user->name);
        $this->assertSame('joao@example.com', $user->email);
        $this->assertTrue($user->hasVerifiedEmail());

        $this->actingAs($user)
            ->put(route('user-profile-information.update'), [
                'name' => str_repeat('x', 121),
                'email' => 'joao@example.com',
            ])
            ->assertSessionHasErrors('name', errorBag: 'updateProfileInformation');
    }

    public function test_partner_screen_renders_sent_and_received_invitations_and_accepts_by_id(): void
    {
        $userA = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@example.com']);
        $userB = User::factory()->create(['name' => 'Maria Souza', 'email' => 'maria@example.com']);
        $outsider = User::factory()->create(['email' => 'intruso@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);
        $this->groupService->createPersonalGroup($outsider);

        $inviteResult = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $invitation = $inviteResult['invitation'];

        $this->actingAs($userA)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertSee('Convites enviados pendentes')
            ->assertSee('maria@example.com');

        $this->actingAs($userB)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertSee('Convites recebidos')
            ->assertSee('João Silva')
            ->assertSee(route('partner.invitations.accept', $invitation), false);

        $this->actingAs($outsider)
            ->post(route('partner.invitations.accept', $invitation))
            ->assertForbidden();

        $this->actingAs($userB)
            ->post(route('partner.invitations.accept', $invitation))
            ->assertRedirect('/');

        $this->assertSame($groupA->id, $userB->activeGroup()?->id);

        $this->actingAs($userA)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertSee('Vínculo ativo')
            ->assertSee('Maria Souza')
            ->assertSee('Desvincular parceiro(a)');
    }

    public function test_recipient_can_decline_invitation_from_partner_screen(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $userB = User::factory()->create(['email' => 'maria@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);

        $inviteResult = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $invitation = $inviteResult['invitation'];

        $this->actingAs($userB)
            ->post(route('partner.invitations.decline', $invitation))
            ->assertRedirect(route('partner.index'));

        $this->assertDatabaseHas('group_invitations', [
            'id' => $invitation->id,
            'status' => GroupInvitationStatus::DECLINED->value,
        ]);
    }

    public function test_invitation_link_page_renders_inviter_and_action_forms(): void
    {
        $userA = User::factory()->create(['name' => 'João Silva', 'email' => 'joao@example.com']);
        $userB = User::factory()->create(['email' => 'maria@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);

        $inviteResult = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $token = $inviteResult['token'];

        $this->actingAs($userB)
            ->get(route('invitations.show', ['token' => $token]))
            ->assertOk()
            ->assertSee('João Silva')
            ->assertSee(route('invitations.accept', ['token' => $token]), false)
            ->assertSee(route('invitations.decline', ['token' => $token]), false);
    }
}
