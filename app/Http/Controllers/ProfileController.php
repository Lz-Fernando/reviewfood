<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\GroupInvitationStatus;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Models\GroupInvitation;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $activeGroup = $user->activeGroup();

        $partner = $activeGroup
            ? $activeGroup->memberships()
                ->where('status', GroupMemberStatus::ACTIVE)
                ->where('user_id', '!=', $user->id)
                ->with('user')
                ->first()?->user
            : null;

        $normalizedEmail = mb_strtolower(trim($user->email));

        $pendingReceivedCount = GroupInvitation::query()
            ->where('status', GroupInvitationStatus::PENDING)
            ->where('expires_at', '>', now())
            ->whereRaw('LOWER(invited_email) = ?', [$normalizedEmail])
            ->count();

        $pendingSentCount = $activeGroup
            ? $activeGroup->invitations()
                ->where('status', GroupInvitationStatus::PENDING)
                ->where('expires_at', '>', now())
                ->count()
            : 0;

        $customCategoriesCount = $activeGroup
            ? $activeGroup->categories()->where('type', CategoryType::CUSTOM)->count()
            : 0;

        $tagsCount = $activeGroup
            ? $activeGroup->tags()->count()
            : 0;

        $archivedRestaurantsCount = $activeGroup
            ? $activeGroup->restaurants()->archived()->count()
            : 0;

        $pastHistoryVisitsCount = Visit::query()
            ->whereHas('participants', fn ($query) => $query->where('user_id', $user->id))
            ->whereHas('restaurant.group', fn ($query) => $query->where('status', GroupStatus::INACTIVE))
            ->count();

        return view('profile.index', [
            'user' => $user,
            'activeGroup' => $activeGroup,
            'partner' => $partner,
            'pendingReceivedCount' => $pendingReceivedCount,
            'pendingSentCount' => $pendingSentCount,
            'customCategoriesCount' => $customCategoriesCount,
            'tagsCount' => $tagsCount,
            'archivedRestaurantsCount' => $archivedRestaurantsCount,
            'pastHistoryVisitsCount' => $pastHistoryVisitsCount,
        ]);
    }
}
