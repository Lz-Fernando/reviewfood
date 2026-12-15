<?php

namespace App\Http\Controllers;

use App\Enums\GroupInvitationStatus;
use App\Enums\GroupMemberStatus;
use App\Http\Requests\GroupInvitation\StoreGroupInvitationRequest;
use App\Mail\GroupInvitationMail;
use App\Models\GroupInvitation;
use App\Services\GroupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function __construct(private GroupService $groupService) {}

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

        $sentInvitations = $activeGroup
            ? $activeGroup->invitations()
                ->where('status', GroupInvitationStatus::PENDING)
                ->where('expires_at', '>', now())
                ->latest()
                ->get()
            : collect();

        $normalizedEmail = mb_strtolower(trim($user->email));

        $receivedInvitations = GroupInvitation::query()
            ->where('status', GroupInvitationStatus::PENDING)
            ->where('expires_at', '>', now())
            ->whereRaw('LOWER(invited_email) = ?', [$normalizedEmail])
            ->with(['invitedBy', 'group'])
            ->latest()
            ->get();

        return view('partner.index', [
            'user' => $user,
            'activeGroup' => $activeGroup,
            'partner' => $partner,
            'sentInvitations' => $sentInvitations,
            'receivedInvitations' => $receivedInvitations,
        ]);
    }

    public function storeInvitation(StoreGroupInvitationRequest $request): RedirectResponse|JsonResponse
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        Gate::authorize('invite', $group);

        try {
            $result = $this->groupService->invite($group, $request->user(), $request->validated('email'));

            Mail::to($result['invitation']->invited_email)->send(
                new GroupInvitationMail($result['invitation'], $result['token'], $request->user())
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Convite enviado com sucesso!',
                    'redirect' => route('partner.index'),
                ], 201);
            }

            return redirect()->route('partner.index')->with('status', 'Convite enviado com sucesso!');
        } catch (\DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['email' => [$e->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }
    }

    public function show(string $token): View
    {
        $invitation = GroupInvitation::query()
            ->where('token_hash', hash('sha256', $token))
            ->with(['invitedBy', 'group'])
            ->firstOrFail();

        Gate::authorize('respond', $invitation);

        return view('invitations.show', [
            'invitation' => $invitation,
            'token' => $token,
        ]);
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $invitation = GroupInvitation::query()->where('token_hash', hash('sha256', $token))->firstOrFail();

        return $this->acceptInvitationModel($request, $invitation);
    }

    public function acceptById(Request $request, GroupInvitation $invitation): RedirectResponse
    {
        return $this->acceptInvitationModel($request, $invitation);
    }

    public function declineInvitation(Request $request, string $token): RedirectResponse
    {
        $invitation = GroupInvitation::query()->where('token_hash', hash('sha256', $token))->firstOrFail();

        return $this->declineInvitationModel($request, $invitation, '/');
    }

    public function declineById(Request $request, GroupInvitation $invitation): RedirectResponse
    {
        return $this->declineInvitationModel($request, $invitation, route('partner.index'));
    }

    public function unlink(Request $request): RedirectResponse
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        Gate::authorize('unlink', $group);

        try {
            $this->groupService->unlinkCouple($group, $request->user());

            return redirect()->route('partner.index')->with('status', 'Vínculo encerrado. Um novo espaço individual foi criado para você.');
        } catch (\DomainException $e) {
            return back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    private function acceptInvitationModel(Request $request, GroupInvitation $invitation): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        try {
            $this->groupService->acceptInvitation($invitation, $request->user());

            return redirect('/')->with('status', 'Vínculo ativado com sucesso!');
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }
    }

    private function declineInvitationModel(Request $request, GroupInvitation $invitation, string $redirectTo): RedirectResponse
    {
        Gate::authorize('respond', $invitation);

        try {
            $this->groupService->declineInvitation($invitation, $request->user());

            return redirect($redirectTo)->with('status', 'Convite recusado!');
        } catch (\DomainException $e) {
            return back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }
}
