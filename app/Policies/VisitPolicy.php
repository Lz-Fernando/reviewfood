<?php

namespace App\Policies;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\Visit;

class VisitPolicy
{
    /**
     * Criar visita exige que o usuário seja membro ativo do grupo ativo do restaurante (RN-003, RN-032).
     * A regra de exigir 2 membros ativos e restaurante não arquivado é validada no VisitService/Request.
     */
    public function create(User $user, Restaurant $restaurant): bool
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

    /**
     * Visualizar visita aceita membro ativo do grupo ativo OU participante histórico de grupo encerrado (Seção 10.4).
     */
    public function view(User $user, Visit $visit): bool
    {
        if ($this->isActiveMemberOfVisitGroup($user, $visit)) {
            return true;
        }

        $group = $visit->restaurant?->group;

        if ($group !== null && $group->status === GroupStatus::INACTIVE) {
            return $visit->participants()
                ->where('user_id', $user->id)
                ->exists();
        }

        return false;
    }

    /**
     * Autoriza consulta estritamente somente leitura em "Perfil > Histórico anterior" (TEL-15),
     * exigindo grupo encerrado (INACTIVE) e participação registrada em VisitParticipant (RN-026, RNF-SEG-010).
     */
    public function viewPastHistory(User $user, Visit $visit): bool
    {
        $group = $visit->restaurant?->group;

        if ($group === null || $group->status !== GroupStatus::INACTIVE) {
            return false;
        }

        return $visit->participants()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function update(User $user, Visit $visit): bool
    {
        return $this->isActiveMemberOfVisitGroup($user, $visit);
    }

    public function delete(User $user, Visit $visit): bool
    {
        return $this->isActiveMemberOfVisitGroup($user, $visit);
    }

    public function manageItems(User $user, Visit $visit): bool
    {
        return $this->isActiveMemberOfVisitGroup($user, $visit);
    }

    public function manageTags(User $user, Visit $visit): bool
    {
        return $this->isActiveMemberOfVisitGroup($user, $visit);
    }

    public function uploadPhoto(User $user, Visit $visit): bool
    {
        if (! $this->isActiveMemberOfVisitGroup($user, $visit)) {
            return false;
        }

        return $visit->participants()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function deletePhoto(User $user, Visit $visit): bool
    {
        return $this->isActiveMemberOfVisitGroup($user, $visit);
    }

    public function review(User $user, Visit $visit): bool
    {
        if (! $this->isActiveMemberOfVisitGroup($user, $visit)) {
            return false;
        }

        return $visit->participants()
            ->where('user_id', $user->id)
            ->exists();
    }

    private function isActiveMemberOfVisitGroup(User $user, Visit $visit): bool
    {
        $restaurant = $visit->restaurant;
        $group = $restaurant?->group;

        if ($restaurant === null || $group === null || $group->status !== GroupStatus::ACTIVE) {
            return false;
        }

        return $group->memberships()
            ->where('user_id', $user->id)
            ->where('status', GroupMemberStatus::ACTIVE)
            ->exists();
    }
}
