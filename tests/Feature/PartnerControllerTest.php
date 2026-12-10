<?php

namespace Tests\Feature;

use App\Enums\GroupInvitationStatus;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Mail\GroupInvitationMail;
use App\Models\User;
use App\Services\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PartnerControllerTest extends TestCase
{
    use RefreshDatabase;

    private GroupService $groupService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->groupService = app(GroupService::class);
    }

    public function test_guest_is_redirected_to_login_from_partner_routes(): void
    {
        $this->get(route('partner.index'))->assertRedirect('/login');
        $this->post(route('partner.invitations.store'), ['email' => 'maria@example.com'])->assertRedirect('/login');
    }

    public function test_unverified_user_cannot_send_invitation(): void
    {
        $user = User::factory()->unverified()->create();
        $this->groupService->createPersonalGroup($user);

        $response = $this->actingAs($user)->post(route('partner.invitations.store'), [
            'email' => 'maria@example.com',
        ]);

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_verified_member_can_send_invitation_and_email_renders_invitation_link(): void
    {
        Mail::fake();

        $inviter = User::factory()->create([
            'name' => 'João Silva',
            'email' => 'joao@example.com',
        ]);
        $group = $this->groupService->createPersonalGroup($inviter);

        $response = $this->actingAs($inviter)->post(route('partner.invitations.store'), [
            'email' => '  Maria@Example.COM  ',
        ]);

        $response->assertRedirect(route('partner.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('group_invitations', [
            'group_id' => $group->id,
            'invited_by_user_id' => $inviter->id,
            'invited_email' => 'maria@example.com',
            'status' => GroupInvitationStatus::PENDING->value,
        ]);

        Mail::assertSent(GroupInvitationMail::class, function (GroupInvitationMail $mail) use ($inviter): bool {
            $mail->assertTo('maria@example.com');
            $mail->assertSeeInHtml($inviter->name);
            $mail->assertSeeInHtml(route('invitations.show', ['token' => $mail->plainToken]));

            return hash('sha256', $mail->plainToken) === $mail->invitation->token_hash;
        });
    }

    public function test_sending_invitation_validates_email_and_handles_self_invite_error(): void
    {
        Mail::fake();

        $inviter = User::factory()->create(['email' => 'joao@example.com']);
        $this->groupService->createPersonalGroup($inviter);

        $this->actingAs($inviter)
            ->post(route('partner.invitations.store'), ['email' => 'not-an-email'])
            ->assertSessionHasErrors('email');

        $this->actingAs($inviter)
            ->post(route('partner.invitations.store'), ['email' => 'JOAO@example.com'])
            ->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }

    public function test_recipient_can_view_and_accept_invitation_via_http(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $userB = User::factory()->create(['email' => 'maria@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $personalGroupB = $this->groupService->createPersonalGroup($userB);

        $inviteResult = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $token = $inviteResult['token'];

        $this->actingAs($userB)
            ->get(route('invitations.show', ['token' => $token]))
            ->assertOk();

        $response = $this->actingAs($userB)
            ->post(route('invitations.accept', ['token' => $token]));

        $response->assertRedirect('/');
        $response->assertSessionHas('status');

        $this->assertSame($groupA->id, $userB->activeGroup()?->id);
        $this->assertDatabaseHas('groups', [
            'id' => $personalGroupB->id,
            'status' => GroupStatus::INACTIVE->value,
        ]);
        $this->assertDatabaseHas('group_invitations', [
            'id' => $inviteResult['invitation']->id,
            'status' => GroupInvitationStatus::ACCEPTED->value,
        ]);
        $this->assertSame(2, $groupA->memberships()->where('status', GroupMemberStatus::ACTIVE)->count());
    }

    public function test_recipient_can_decline_invitation_via_http(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $userB = User::factory()->create(['email' => 'maria@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $personalGroupB = $this->groupService->createPersonalGroup($userB);

        $inviteResult = $this->groupService->invite($groupA, $userA, 'maria@example.com');

        $response = $this->actingAs($userB)
            ->post(route('invitations.decline', ['token' => $inviteResult['token']]));

        $response->assertRedirect('/');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('group_invitations', [
            'id' => $inviteResult['invitation']->id,
            'status' => GroupInvitationStatus::DECLINED->value,
        ]);
        $this->assertSame($personalGroupB->id, $userB->activeGroup()?->id);
    }

    public function test_wrong_user_gets_403_and_invalid_token_gets_404(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $outsider = User::factory()->create(['email' => 'intruso@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($outsider);

        $inviteResult = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $token = $inviteResult['token'];

        $this->actingAs($outsider)
            ->get(route('invitations.show', ['token' => $token]))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post(route('invitations.accept', ['token' => $token]))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post(route('invitations.decline', ['token' => $token]))
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post(route('invitations.accept', ['token' => 'token-inexistente']))
            ->assertNotFound();
    }

    public function test_couple_member_can_unlink_via_http_and_single_member_gets_403(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $userB = User::factory()->create(['email' => 'maria@example.com']);

        $groupA = $this->groupService->createPersonalGroup($userA);
        $this->groupService->createPersonalGroup($userB);

        $this->actingAs($userA)
            ->post(route('partner.unlink'))
            ->assertForbidden();

        $invite = $this->groupService->invite($groupA, $userA, 'maria@example.com');
        $this->groupService->acceptInvitation($invite['invitation'], $userB);

        $response = $this->actingAs($userA)->post(route('partner.unlink'));

        $response->assertRedirect(route('partner.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('groups', [
            'id' => $groupA->id,
            'status' => GroupStatus::INACTIVE->value,
        ]);

        $newGroupA = $userA->activeGroup();
        $newGroupB = $userB->activeGroup();

        $this->assertNotNull($newGroupA);
        $this->assertNotNull($newGroupB);
        $this->assertNotSame($groupA->id, $newGroupA->id);
        $this->assertNotSame($groupA->id, $newGroupB->id);
        $this->assertNotSame($newGroupA->id, $newGroupB->id);
    }
}
