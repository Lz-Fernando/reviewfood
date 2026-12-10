<?php

namespace App\Http\Controllers;

use App\Http\Requests\GroupInvitation\StoreGroupInvitationRequest;
use App\Mail\GroupInvitationMail;
use App\Models\GroupInvitation;
use App\Services\GroupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;

class PartnerController extends Controller
{
    public function __construct(private GroupService $groupService) {}

    public function storeInvitation(StoreGroupInvitationRequest $request)
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        Gate::authorize('invite', $group);

        try {
            $result = $this->groupService->invite($group, $request->user(), $request->validated('email'));

            Mail::to($result['invitation']->invited_email)->send(new GroupInvitationMail($result['invitation'], $result['token'], $request->user()));

            return redirect()->route('partner.index')->with('status', 'convite enviado com sucesso!');
        } catch (\DomainException $e) {
            return back()->withErrors(['email' => $e->getMessage()])->withInput();
        }
    }

    public function acceptInvitation(Request $request, string $token)
    {
        $invitation = GroupInvitation::query()->where('token_hash', hash('sha256', $token))->firstOrFail();

        Gate::authorize('respond', $invitation);

        try {
            $this->groupService->acceptInvitation($invitation, $request->user());

            return redirect('/')->with('status', 'Vínculo ativado com sucesso!');
        } catch (\DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }
    }

    public function declineInvitation(Request $request, string $token)
    {
        $invitation = GroupInvitation::query()->where('token_hash', hash('sha256', $token))->firstOrFail();

        Gate::authorize('respond', $invitation);

        try {
            $this->groupService->declineInvitation($invitation, $request->user());

            return redirect('/')->with('status', 'Convite recusado!');
        } catch (\DomainException $e) {
            return back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    public function unlink(Request $request)
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        Gate::authorize('unlink', $group);

        try {
            $this->groupService->unlinkCouple($group, $request->user());

            return redirect()->route('partner.index')->with('status', 'Vínculo encerrado.');
        } catch (\DomainException $e) {
            return back()->withErrors(['invitation' => $e->getMessage()]);
        }
    }

    public function index()
    {
        return response()->json([]);
    }

    public function show(string $token)
    {
        $invitation = GroupInvitation::query()->where('token_hash', hash('sha256', $token))->firstOrFail();

        Gate::authorize('respond', $invitation);

        return response()->json([]);
    }
}
