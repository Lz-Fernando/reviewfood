<?php

namespace App\Http\Controllers;

use App\Http\Requests\Visit\SyncVisitTagsRequest;
use App\Models\Visit;
use App\Services\VisitService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class VisitTagController extends Controller
{
    public function __construct(private VisitService $visitService) {}

    public function sync(SyncVisitTagsRequest $request, Visit $visit): RedirectResponse|JsonResponse
    {
        try {
            $attachedTags = $this->visitService->syncTags(
                $visit,
                $request->user(),
                $request->validated('tag_ids', []),
                $request->validated('new_tag_name')
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['tag_ids' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['tag_ids' => $exception->getMessage()]);
        }

        $selectedIds = $attachedTags->pluck('id')->all();
        $groupTags = $visit->restaurant->group->tags()
            ->orderByRaw('LOWER(name) ASC')
            ->get()
            ->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'selected' => in_array($tag->id, $selectedIds, true),
            ])
            ->values()
            ->all();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Tags da visita atualizadas.',
                'selected_tag_ids' => $selectedIds,
                'group_tags' => $groupTags,
            ]);
        }

        return redirect()->route('visits.show', $visit)->with('status', 'Tags da visita atualizadas.');
    }
}
