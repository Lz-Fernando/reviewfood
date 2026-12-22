<?php

namespace App\Policies;

use App\Enums\CategoryType;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function update(User $user, Category $category): bool
    {
        return $this->canManageCustomCategory($user, $category);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->canManageCustomCategory($user, $category);
    }

    private function canManageCustomCategory(User $user, Category $category): bool
    {
        if ($category->type !== CategoryType::CUSTOM || $category->group_id === null) {
            return false;
        }

        $group = $category->group;

        if ($group === null || $group->status !== GroupStatus::ACTIVE) {
            return false;
        }

        return $group->memberships()
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::ACTIVE)
            ->exists();
    }
}
