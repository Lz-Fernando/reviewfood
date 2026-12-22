<?php

namespace App\Http\Controllers;

use App\Http\Requests\Visit\StoreVisitRequest;
use App\Http\Requests\Visit\UpdateVisitRequest;
use App\Models\Restaurant;
use App\Models\Visit;
use App\Services\ReviewService;
use App\Services\VisitService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class VisitController extends Controller
{
    public function __construct(
        private VisitService $visitService,
        private ReviewService $reviewService
    ) {}

    public function store(StoreVisitRequest $request, Restaurant $restaurant): RedirectResponse|JsonResponse
    {
        try {
            $visit = $this->visitService->create(
                $restaurant,
                $request->user(),
                (string) $request->validated('visit_date')
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['visit_date' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $redirectUrl = route('visits.show', $visit);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Visita registrada com sucesso!',
                'redirect' => $redirectUrl,
            ], 201);
        }

        return redirect($redirectUrl)->with('status', 'Visita registrada com sucesso!');
    }

    public function show(Request $request, Visit $visit): View
    {
        Gate::authorize('view', $visit);

        $visit->load([
            'restaurant.category',
            'restaurant.group',
            'participants.user:id,name',
            'items',
            'photos.uploadedBy:id,name',
            'tags',
        ]);

        $restaurant = $visit->restaurant;
        $group = $restaurant->group;
        $canEdit = $request->user()->can('update', $visit);
        $canReview = $request->user()->can('review', $visit);
        $reviewState = $this->reviewService->buildVisitReviewState($visit, $request->user(), $canReview);
        $financialSummary = $this->visitService->buildFinancialSummary($visit);

        $financialSummary['items'] = array_map(
            fn (array $item) => [
                ...$item,
                'update_url' => route('visits.items.update', ['visit' => $visit->id, 'item' => $item['id']]),
                'delete_url' => route('visits.items.destroy', ['visit' => $visit->id, 'item' => $item['id']]),
            ],
            $financialSummary['items']
        );

        $groupTags = $group
            ? $group->tags()->orderByRaw('LOWER(name) ASC')->get()
            : collect();

        $selectedTagIds = $visit->tags->pluck('id')->all();

        $photosPayload = $visit->photos
            ->sortBy('created_at')
            ->values()
            ->map(function ($photo) use ($visit) {
                $firstName = $photo->uploadedBy
                    ? explode(' ', trim($photo->uploadedBy->name))[0]
                    : 'Membro';

                return [
                    'id' => $photo->id,
                    'url' => $photo->photoUrl(),
                    'uploader_name' => $firstName,
                    'delete_url' => route('visits.photos.destroy', ['visit' => $visit->id, 'photo' => $photo->id]),
                ];
            })
            ->all();

        $totalRestaurantVisits = $restaurant->visits()->count();

        return view('visits.show', [
            'visit' => $visit,
            'restaurant' => $restaurant,
            'canEdit' => $canEdit,
            'reviewState' => $reviewState,
            'financialSummary' => $financialSummary,
            'groupTags' => $groupTags,
            'selectedTagIds' => $selectedTagIds,
            'photosPayload' => $photosPayload,
            'todayInAppTz' => Carbon::now(config('app.timezone'))->toDateString(),
            'isOnlyVisitOfRestaurant' => $totalRestaurantVisits <= 1,
        ]);
    }

    public function update(UpdateVisitRequest $request, Visit $visit): RedirectResponse|JsonResponse
    {
        try {
            $updated = $this->visitService->updateDate(
                $visit,
                (string) $request->validated('visit_date')
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['visit_date' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['visit_date' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Data da visita atualizada com sucesso!',
                'visit_date' => $updated->visit_date->format('Y-m-d'),
                'formatted_date' => $updated->visit_date->format('d/m/Y'),
            ]);
        }

        return redirect()->route('visits.show', $visit)->with('status', 'Data da visita atualizada com sucesso!');
    }

    public function destroy(Request $request, Visit $visit): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $visit);

        $restaurant = $visit->restaurant;

        $this->visitService->delete($visit);

        $redirectUrl = route('restaurants.show', $restaurant);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Visita excluída com sucesso!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('status', 'Visita excluída com sucesso!');
    }
}
