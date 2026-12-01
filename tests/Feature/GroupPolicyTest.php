<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\GroupService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupPolicyTest extends TestCase
{
    use RefreshDatabase;

    private GroupService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(GroupService::class);
    }

    public function test_active_group_returns_null_when_user_has_no_group(): void
    {
        $user = User::factory()->create();

        $this->assertNull($user->activeGroup());
    }

    public function test_active_group_returns_current_active_group_and_ignores_inactive_ones(): void
    {
        $userA = User::factory()->create(['email' => 'joao@example.com']);
        $userB = User::factory()->create(['email' => 'maria@example.com']);

        $coupleGroup = $this->service->createPersonalGroup($userA);
        $this->service->createPersonalGroup($userB);

        $invite = $this->service->invite($coupleGroup, $userA, 'maria@example.com');
        $this->service->acceptInvitation($invite['invitation'], $userB);

        $this->assertSame($coupleGroup->id, $userA->activeGroup()?->id);
        $this->assertSame($coupleGroup->id, $userB->activeGroup()?->id);

        $newGroups = $this->service->unlinkCouple($coupleGroup, $userA);

        $this->assertSame($newGroups[$userA->id]->id, $userA->activeGroup()?->id);
        $this->assertSame($newGroups[$userB->id]->id, $userB->activeGroup()?->id);
        $this->assertNotSame($coupleGroup->id, $userA->activeGroup()?->id);
    }

    public function test_group_policy_view_allows_active_member_and_denies_outsider_or_inactive_group(): void
    {
        $member = User::factory()->create(['email' => 'joao@example.com']);
        $partner = User::factory()->create(['email' => 'maria@example.com']);
        $outsider = User::factory()->create();

        $group = $this->service->createPersonalGroup($member);
        $this->service->createPersonalGroup($outsider);

        $this->assertTrue($member->can('view', $group));
        $this->assertTrue($outsider->cannot('view', $group));

        $invite = $this->service->invite($group, $member, 'maria@example.com');
        $this->service->acceptInvitation($invite['invitation'], $partner);
        $this->service->unlinkCouple($group, $member);

        $group->refresh();
        $this->assertTrue($member->cannot('view', $group));
    }

    public function test_group_policy_invite_enforces_verified_email_membership_and_member_limit(): void
    {
        $verifiedMember = User::factory()->create(['email' => 'joao@example.com']);
        $unverifiedMember = User::factory()->unverified()->create();
        $partner = User::factory()->create(['email' => 'maria@example.com']);
        $outsider = User::factory()->create();

        $group = $this->service->createPersonalGroup($verifiedMember);
        $unverifiedGroup = $this->service->createPersonalGroup($unverifiedMember);

        $this->assertTrue($verifiedMember->can('invite', $group));
        $this->assertTrue($unverifiedMember->cannot('invite', $unverifiedGroup));
        $this->assertTrue($outsider->cannot('invite', $group));

        $invite = $this->service->invite($group, $verifiedMember, 'maria@example.com');
        $this->service->acceptInvitation($invite['invitation'], $partner);

        $this->assertTrue($verifiedMember->cannot('invite', $group));
        $this->assertTrue($partner->cannot('invite', $group));
    }

    public function test_group_policy_unlink_allows_couple_members_and_denies_personal_or_outsider(): void
    {
        $memberA = User::factory()->create(['email' => 'joao@example.com']);
        $memberB = User::factory()->create(['email' => 'maria@example.com']);
        $outsider = User::factory()->create();

        $group = $this->service->createPersonalGroup($memberA);

        $this->assertTrue($memberA->cannot('unlink', $group));

        $invite = $this->service->invite($group, $memberA, 'maria@example.com');
        $this->service->acceptInvitation($invite['invitation'], $memberB);

        $this->assertTrue($memberA->can('unlink', $group));
        $this->assertTrue($memberB->can('unlink', $group));
        $this->assertTrue($outsider->cannot('unlink', $group));

        $this->service->unlinkCouple($group, $memberA);

        $group->refresh();
        $this->assertTrue($memberA->cannot('unlink', $group));
    }

    public function test_group_invitation_policy_respond_validates_recipient_status_and_expiration(): void
    {
        $inviter = User::factory()->create(['email' => 'joao@example.com']);
        $recipient = User::factory()->create(['email' => 'Maria@Example.com']);
        $wrongUser = User::factory()->create(['email' => 'outro@example.com']);

        $group = $this->service->createPersonalGroup($inviter);
        $inviteResult = $this->service->invite($group, $inviter, 'maria@example.com');
        $invitation = $inviteResult['invitation'];

        $this->assertTrue($recipient->can('respond', $invitation));
        $this->assertTrue($wrongUser->cannot('respond', $invitation));
        $this->assertTrue($inviter->cannot('respond', $invitation));

        $this->travel(8)->days();
        $this->assertTrue($recipient->cannot('respond', $invitation));

        $this->travelBack();
        $this->service->declineInvitation($invitation, $recipient);
        $invitation->refresh();
        $this->assertTrue($recipient->cannot('respond', $invitation));
    }
}
