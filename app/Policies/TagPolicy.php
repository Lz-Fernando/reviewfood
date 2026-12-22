<?php

namespace App\Policies;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\Tag;
use App\Models\User;

class TagPolicy
{
    public function update(User $user, Tag $tag): bool
    {
        return $this->canManageTag($user, $tag);
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $this->canManageTag($user, $tag);
    }

    private function canManageTag(User $user, Tag $tag): bool
    {
        $group = $tag->group;

        if ($group === null || $group->status !== GroupStatus::ACTIVE) {
            return false;
        }

        return $group->memberships()
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::ACTIVE)
            ->exists();
    }
}
