<?php

namespace App\Http\Controllers;

use App\Enums\GroupMemberStatus;
use App\Enums\RestaurantStatus;
use App\Enums\ReviewStatus;
use App\Http\Requests\Restaurant\StoreRestaurantRequest;
use App\Http\Requests\Restaurant\UpdateRestaurantRequest;
use App\Models\Category;
use App\Models\Restaurant;
use App\Models\Visit;
use App\Services\RestaurantService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RestaurantController extends Controller
{
    public function __construct(private RestaurantService $restaurantService) {}

    public function toVisit(Request $request): View
    {
        $user = $request->user();
        $group = $user->activeGroup();

        $memberCount = $group
            ? $group->memberships()->where('status', GroupMemberStatus::ACTIVE)->count()
            : 0;

        $search = trim((string) $request->query('q', ''));
        $selectedCategoryId = trim((string) $request->query('category', ''));
        $sort = $request->query('sort') === 'oldest' ? 'oldest' : 'latest';

        if ($group === null) {
            return view('home', [
                'memberCount' => 0,
                'totalToVisitCount' => 0,
                'restaurants' => null,
                'categories' => collect(),
                'search' => $search,
                'selectedCategoryId' => '',
                'sort' => $sort,
            ]);
        }

        $categories = Category::query()
            ->availableForGroup($group)
            ->orderByRaw('LOWER(name) ASC')
            ->get();

        if ($selectedCategoryId !== '' && ! $categories->contains('id', $selectedCategoryId)) {
            $selectedCategoryId = '';
        }

        $totalToVisitCount = $group->restaurants()
            ->active()
            ->where('status', RestaurantStatus::TO_VISIT)
            ->count();

        $restaurantsQuery = $group->restaurants()
            ->active()
            ->where('status', RestaurantStatus::TO_VISIT)
            ->with('category');

        if ($search !== '') {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $restaurantsQuery->whereRaw("LOWER(name) LIKE ? ESCAPE '\\'", ["%{$escapedSearch}%"]);
        }

        if ($selectedCategoryId !== '') {
            $restaurantsQuery->where('category_id', $selectedCategoryId);
        }

        if ($sort === 'oldest') {
            $restaurantsQuery->orderBy('created_at')->orderBy('name');
        } else {
            $restaurantsQuery->orderByDesc('created_at')->orderBy('name');
        }

        return view('home', [
            'memberCount' => $memberCount,
            'totalToVisitCount' => $totalToVisitCount,
            'restaurants' => $restaurantsQuery->paginate(20)->withQueryString(),
            'categories' => $categories,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
            'sort' => $sort,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Restaurant::class);

        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        return view('restaurants.create', [
            'categories' => Category::query()
                ->availableForGroup($group)
                ->orderByRaw('LOWER(name) ASC')
                ->get(),
        ]);
    }

    public function store(StoreRestaurantRequest $request): RedirectResponse|JsonResponse
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        try {
            $restaurant = $this->restaurantService->create(
                $group,
                $request->user(),
                $request->safe()->only(['name', 'category_id', 'address', 'notes']),
                $request->file('cover_photo')
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['cover_photo' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withInput()->withErrors(['cover_photo' => $exception->getMessage()]);
        }

        $redirectUrl = route('restaurants.show', $restaurant);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Restaurante cadastrado com sucesso!',
                'redirect' => $redirectUrl,
            ], 201);
        }

        return redirect($redirectUrl)->with('status', 'Restaurante cadastrado com sucesso!');
    }

    public function show(Request $request, Restaurant $restaurant): View
    {
        Gate::authorize('view', $restaurant);

        $user = $request->user();

        $restaurant->load([
            'category',
            'createdBy:id,name',
            'preferences' => fn ($query) => $query->where('user_id', $user->id),
            'visits' => fn ($query) => $query
                ->orderByDesc('visit_date')
                ->orderByDesc('created_at')
                ->with(['items', 'participants', 'tags', 'photos', 'reviews']),
        ]);

        $userPreference = $restaurant->preferences->first();
        $indicators = $this->buildDerivedIndicators($restaurant);

        return view('restaurants.show', [
            'restaurant' => $restaurant,
            'coverPhotoUrl' => $restaurant->coverPhotoUrl(),
            'userPreference' => $userPreference,
            'indicators' => $indicators,
        ]);
    }

    public function edit(Request $request, Restaurant $restaurant): View
    {
        Gate::authorize('update', $restaurant);

        $group = $restaurant->group;

        return view('restaurants.edit', [
            'restaurant' => $restaurant,
            'coverPhotoUrl' => $restaurant->coverPhotoUrl(),
            'categories' => Category::query()
                ->availableForGroup($group)
                ->orderByRaw('LOWER(name) ASC')
                ->get(),
        ]);
    }

    public function update(UpdateRestaurantRequest $request, Restaurant $restaurant): RedirectResponse|JsonResponse
    {
        try {
            $this->restaurantService->update(
                $restaurant,
                $request->safe()->only(['name', 'category_id', 'address', 'notes']),
                $request->file('cover_photo'),
                $request->boolean('remove_cover_photo')
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['cover_photo' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withInput()->withErrors(['cover_photo' => $exception->getMessage()]);
        }

        $redirectUrl = route('restaurants.show', $restaurant);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Restaurante atualizado com sucesso!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('status', 'Restaurante atualizado com sucesso!');
    }

    public function destroy(Request $request, Restaurant $restaurant): RedirectResponse|JsonResponse
    {
        Gate::authorize('delete', $restaurant);

        try {
            $this->restaurantService->delete($restaurant);
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['status' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $redirectUrl = route('home');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Restaurante excluído com sucesso!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('status', 'Restaurante excluído com sucesso!');
    }

    /**
     * Calcula indicadores derivados sem persistir métricas redundantes (RN-018, RN-022, RN-023, RN-028).
     *
     * @return array{
     *     visits_count: int,
     *     last_visit_date: string|null,
     *     total_spent: float|null,
     *     average_ticket_per_person: float|null,
     *     overall_score: float|null,
     *     criteria_scores: array{food: float|null, environment: float|null, service: float|null, value_for_money: float|null}
     * }
     */
    private function buildDerivedIndicators(Restaurant $restaurant): array
    {
        $visits = $restaurant->visits;
        $visitsCount = $visits->count();

        $latestVisit = $visits->first();
        $lastVisitDate = $latestVisit?->visit_date?->format('d/m/Y');

        $financialVisits = $visits->filter(fn (Visit $visit) => $visit->items->isNotEmpty());
        $totalSpent = null;
        $averageTicketPerPerson = null;

        if ($financialVisits->isNotEmpty()) {
            $sumTotal = 0.0;
            $sumParticipants = 0;

            foreach ($financialVisits as $visit) {
                $visitTotal = $visit->items->sum(
                    fn ($item) => ((int) $item->quantity) * ((float) $item->unit_price)
                );
                $sumTotal += $visitTotal;
                $sumParticipants += max(1, $visit->participants->count());
            }

            $totalSpent = $sumTotal;
            $averageTicketPerPerson = $sumParticipants > 0 ? ($sumTotal / $sumParticipants) : null;
        }

        // Apenas visitas com todas as avaliações obrigatórias concluídas entram nas médias (RN-018)
        $revealedVisits = $visits->filter(function (Visit $visit): bool {
            $participantsCount = $visit->participants->count();
            if ($participantsCount === 0) {
                return false;
            }

            $completedCount = $visit->reviews
                ->where('status', ReviewStatus::COMPLETED)
                ->count();

            return $completedCount === $participantsCount;
        });

        $overallScore = null;
        $criteriaScores = [
            'food' => null,
            'environment' => null,
            'service' => null,
            'value_for_money' => null,
        ];

        if ($revealedVisits->isNotEmpty()) {
            $visitGeneralAverages = [];
            $criteriaVisitAverages = [
                'food' => [],
                'environment' => [],
                'service' => [],
                'value_for_money' => [],
            ];

            foreach ($revealedVisits as $visit) {
                $completedReviews = $visit->reviews->where('status', ReviewStatus::COMPLETED);

                foreach (array_keys($criteriaVisitAverages) as $criterion) {
                    $criteriaVisitAverages[$criterion][] = (float) $completedReviews->avg($criterion);
                }

                $individualAverages = $completedReviews->map(
                    fn ($review) => ((int) $review->food + (int) $review->environment + (int) $review->service + (int) $review->value_for_money) / 4
                );

                $visitGeneralAverages[] = (float) $individualAverages->avg();
            }

            $overallScore = array_sum($visitGeneralAverages) / count($visitGeneralAverages);

            foreach ($criteriaVisitAverages as $criterion => $averages) {
                $criteriaScores[$criterion] = array_sum($averages) / count($averages);
            }
        }

        return [
            'visits_count' => $visitsCount,
            'last_visit_date' => $lastVisitDate,
            'total_spent' => $totalSpent,
            'average_ticket_per_person' => $averageTicketPerPerson,
            'overall_score' => $overallScore,
            'criteria_scores' => $criteriaScores,
        ];
    }
}
