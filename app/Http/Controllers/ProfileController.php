<?php

namespace App\Http\Controllers;

use App\Enums\CategoryType;
use App\Enums\GroupInvitationStatus;
use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Http\Requests\Profile\UpdateAvatarRequest;
use App\Models\GroupInvitation;
use App\Models\Visit;
use App\Services\StorageService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class ProfileController extends Controller
{
    public function __construct(private StorageService $storageService) {}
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
            'avatarUrl' => $user->avatarUrl(),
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

    public function updateAvatar(UpdateAvatarRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $oldDisk = $user->avatar_disk;
        $oldPath = $user->avatar_path;

        try {
            $stored = $this->storageService->storePhoto(
                $request->file('avatar'),
                "users/{$user->id}/avatars"
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['avatar' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['avatar' => $exception->getMessage()]);
        }

        try {
            DB::transaction(function () use ($user, $stored, $oldDisk, $oldPath): void {
                $user->update([
                    'avatar_disk' => $stored['disk'],
                    'avatar_path' => $stored['path'],
                ]);

                if ($oldDisk !== null && $oldPath !== null) {
                    $this->storageService->deleteAfterCommit($oldDisk, $oldPath);
                }
            });
        } catch (Throwable $exception) {
            $this->storageService->deleteNow($stored['disk'], $stored['path']);

            throw $exception;
        }

        $redirectUrl = route('profile.index');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Foto de perfil atualizada com sucesso!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('status', 'Foto de perfil atualizada com sucesso!');
    }

    public function destroyAvatar(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user): void {
            $oldDisk = $user->avatar_disk;
            $oldPath = $user->avatar_path;

            $user->update([
                'avatar_disk' => null,
                'avatar_path' => null,
            ]);

            if ($oldDisk !== null && $oldPath !== null) {
                $this->storageService->deleteAfterCommit($oldDisk, $oldPath);
            }
        });

        $redirectUrl = route('profile.index');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Foto de perfil removida com sucesso!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('status', 'Foto de perfil removida com sucesso!');
    }
}
