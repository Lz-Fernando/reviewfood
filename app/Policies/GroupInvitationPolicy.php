<?php

namespace App\Policies;

use App\Enums\GroupInvitationStatus;
use App\Models\GroupInvitation;
use App\Models\User;

class GroupInvitationPolicy
{
    public function respond(User $user, GroupInvitation $groupInvitation): bool
    {
        return $groupInvitation->status === GroupInvitationStatus::PENDING
            && $groupInvitation->expires_at->isFuture()
            && mb_strtolower(trim($groupInvitation->invited_email)) === mb_strtolower(trim($user->email));
    }
}
