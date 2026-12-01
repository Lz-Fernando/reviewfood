<?php

namespace App\Policies;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\Group;
use App\Models\User;

class GroupPolicy
{
    public function view(User $user, Group $group): bool
    {
        return $this->isActiveMember($user, $group);
    }

    public function invite(User $user, Group $group): bool
    {
        return $this->isActiveMember($user, $group)
            && $user->hasVerifiedEmail()
            && $group->memberships()->where('status', GroupMemberStatus::ACTIVE)->count() < 2;
    }

    public function unlink(User $user, Group $group): bool
    {
        return $this->isActiveMember($user, $group)
            && $group->memberships()->where('status', GroupMemberStatus::ACTIVE)->count() === 2;
    }

    private function isActiveMember(User $user, Group $group): bool
    {
        return $group->status === GroupStatus::ACTIVE
            && $group->memberships()->where('user_id', $user->id)->where('status', GroupMemberStatus::ACTIVE)->exists();
    }
}
