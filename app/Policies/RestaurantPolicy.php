<?php

namespace App\Policies;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\Restaurant;
use App\Models\User;

class RestaurantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->activeGroup() !== null;
    }

    public function create(User $user): bool
    {
        return $user->activeGroup() !== null;
    }

    public function view(User $user, Restaurant $restaurant): bool
    {
        return $this->isActiveMemberOfRestaurantGroup($user, $restaurant);
    }

    /**
     * Leitura restrita de dados básicos do restaurante em "Perfil > Histórico anterior" (TEL-15),
     * autorizada apenas quando o usuário foi participante de alguma visita nesse restaurante.
     */
    public function viewHistorical(User $user, Restaurant $restaurant): bool
    {
        if ($this->isActiveMemberOfRestaurantGroup($user, $restaurant)) {
            return true;
        }

        return $restaurant->visits()
            ->whereHas('participants', fn ($query) => $query->where('user_id', $user->id))
            ->exists();
    }

    public function update(User $user, Restaurant $restaurant): bool
    {
        return $this->isActiveMemberOfRestaurantGroup($user, $restaurant);
    }

    public function delete(User $user, Restaurant $restaurant): bool
    {
        return $this->isActiveMemberOfRestaurantGroup($user, $restaurant);
    }

    public function archive(User $user, Restaurant $restaurant): bool
    {
        return $this->isActiveMemberOfRestaurantGroup($user, $restaurant);
    }

    public function restore(User $user, Restaurant $restaurant): bool
    {
        return $this->isActiveMemberOfRestaurantGroup($user, $restaurant);
    }

    public function setPreference(User $user, Restaurant $restaurant): bool
    {
        return $this->isActiveMemberOfRestaurantGroup($user, $restaurant);
    }

    private function isActiveMemberOfRestaurantGroup(User $user, Restaurant $restaurant): bool
    {
        $group = $restaurant->group;

        if ($group === null || $group->status !== GroupStatus::ACTIVE) {
            return false;
        }

        return $group->memberships()
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::ACTIVE)
            ->exists();
    }
}
