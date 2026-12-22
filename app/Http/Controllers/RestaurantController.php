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
use Illuminate\Support\Carbon;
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
            ->with([
                'category',
                'preferences' => fn ($query) => $query->where('user_id', $user->id),
            ]);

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

    public function visited(Request $request): View
    {
        $user = $request->user();
        $group = $user->activeGroup();

        $search = trim((string) $request->query('q', ''));
        $selectedCategoryId = trim((string) $request->query('category', ''));
        $minScore = trim((string) $request->query('min_score', ''));
        $selectedTagId = trim((string) $request->query('tag', ''));
        $ticketRange = trim((string) $request->query('ticket', ''));
        $preferenceFilter = trim((string) $request->query('preference', ''));
        $sort = in_array($request->query('sort'), ['latest', 'oldest', 'best_rated'], true)
            ? (string) $request->query('sort')
            : 'latest';

        if (! in_array($minScore, ['9', '8', '7', '5'], true)) {
            $minScore = '';
        }

        if (! in_array($ticketRange, ['up_to_80', '80_to_150', '150_to_250', 'above_250'], true)) {
            $ticketRange = '';
        }

        if (! in_array($preferenceFilter, ['favorite', 'would_not_return'], true)) {
            $preferenceFilter = '';
        }

        if ($group === null) {
            return view('restaurants.visited', [
                'totalVisitedCount' => 0,
                'restaurants' => null,
                'categories' => collect(),
                'tags' => collect(),
                'search' => $search,
                'selectedCategoryId' => '',
                'minScore' => '',
                'selectedTagId' => '',
                'ticketRange' => '',
                'preferenceFilter' => '',
                'sort' => $sort,
            ]);
        }

        $categories = Category::query()
            ->availableForGroup($group)
            ->orderByRaw('LOWER(name) ASC')
            ->get();

        $tags = $group->tags()
            ->orderByRaw('LOWER(name) ASC')
            ->get();

        if ($selectedCategoryId !== '' && ! $categories->contains('id', $selectedCategoryId)) {
            $selectedCategoryId = '';
        }

        if ($selectedTagId !== '' && ! $tags->contains('id', $selectedTagId)) {
            $selectedTagId = '';
        }

        $totalVisitedCount = $group->restaurants()
            ->active()
            ->where('status', RestaurantStatus::VISITED)
            ->count();

        $restaurantsQuery = $group->restaurants()
            ->active()
            ->where('status', RestaurantStatus::VISITED)
            ->withDerivedMetrics()
            ->with([
                'category',
                'preferences' => fn ($query) => $query->where('user_id', $user->id),
            ]);

        if ($search !== '') {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $restaurantsQuery->whereRaw("LOWER(restaurants.name) LIKE ? ESCAPE '\\'", ["%{$escapedSearch}%"]);
        }

        if ($selectedCategoryId !== '') {
            $restaurantsQuery->where('restaurants.category_id', $selectedCategoryId);
        }

        if ($minScore !== '') {
            $restaurantsQuery->whereRaw(Restaurant::CONSOLIDATED_SCORE_SQL.' >= ?', [(float) $minScore]);
        }

        if ($selectedTagId !== '') {
            $restaurantsQuery->whereHas('visits.tags', fn ($query) => $query->where('tags.id', $selectedTagId));
        }

        if ($ticketRange !== '') {
            match ($ticketRange) {
                'up_to_80' => $restaurantsQuery->whereRaw(Restaurant::AVERAGE_TICKET_PER_PERSON_SQL.' <= ?', [80]),
                '80_to_150' => $restaurantsQuery->whereRaw(Restaurant::AVERAGE_TICKET_PER_PERSON_SQL.' BETWEEN ? AND ?', [80, 150]),
                '150_to_250' => $restaurantsQuery->whereRaw(Restaurant::AVERAGE_TICKET_PER_PERSON_SQL.' BETWEEN ? AND ?', [150, 250]),
                'above_250' => $restaurantsQuery->whereRaw(Restaurant::AVERAGE_TICKET_PER_PERSON_SQL.' > ?', [250]),
            };
        }

        if ($preferenceFilter === 'favorite') {
            $restaurantsQuery->whereHas(
                'preferences',
                fn ($query) => $query->where('user_id', $user->id)->where('favorite', true)
            );
        } elseif ($preferenceFilter === 'would_not_return') {
            $restaurantsQuery->whereHas(
                'preferences',
                fn ($query) => $query->where('user_id', $user->id)->where('would_not_return', true)
            );
        }

        match ($sort) {
            'oldest' => $restaurantsQuery
                ->orderByRaw('last_visit_date ASC NULLS LAST')
                ->orderBy('restaurants.created_at')
                ->orderBy('restaurants.name'),
            'best_rated' => $restaurantsQuery
                ->orderByRaw('consolidated_score DESC NULLS LAST')
                ->orderByRaw('last_visit_date DESC NULLS LAST')
                ->orderBy('restaurants.name'),
            default => $restaurantsQuery
                ->orderByRaw('last_visit_date DESC NULLS LAST')
                ->orderByDesc('restaurants.created_at')
                ->orderBy('restaurants.name'),
        };

        return view('restaurants.visited', [
            'totalVisitedCount' => $totalVisitedCount,
            'restaurants' => $restaurantsQuery->paginate(20)->withQueryString(),
            'categories' => $categories,
            'tags' => $tags,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
            'minScore' => $minScore,
            'selectedTagId' => $selectedTagId,
            'ticketRange' => $ticketRange,
            'preferenceFilter' => $preferenceFilter,
            'sort' => $sort,
        ]);
    }

    public function favorites(Request $request): View
    {
        $user = $request->user();
        $group = $user->activeGroup();

        $search = trim((string) $request->query('q', ''));
        $selectedCategoryId = trim((string) $request->query('category', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $sort = $request->query('sort') === 'best_rated' ? 'best_rated' : 'latest';

        if (! in_array($statusFilter, [RestaurantStatus::TO_VISIT->value, RestaurantStatus::VISITED->value], true)) {
            $statusFilter = '';
        }

        if ($group === null) {
            return view('restaurants.favorites', [
                'totalFavoritesCount' => 0,
                'restaurants' => null,
                'categories' => collect(),
                'search' => $search,
                'selectedCategoryId' => '',
                'statusFilter' => '',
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

        $baseFavoritesQuery = fn () => $group->restaurants()
            ->active()
            ->whereHas(
                'preferences',
                fn ($query) => $query->where('user_id', $user->id)->where('favorite', true)
            );

        $totalFavoritesCount = $baseFavoritesQuery()->count();

        $restaurantsQuery = $baseFavoritesQuery()
            ->withDerivedMetrics()
            ->with('category');

        if ($search !== '') {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $restaurantsQuery->whereRaw("LOWER(restaurants.name) LIKE ? ESCAPE '\\'", ["%{$escapedSearch}%"]);
        }

        if ($selectedCategoryId !== '') {
            $restaurantsQuery->where('restaurants.category_id', $selectedCategoryId);
        }

        if ($statusFilter !== '') {
            $restaurantsQuery->where('restaurants.status', $statusFilter);
        }

        if ($sort === 'best_rated') {
            $restaurantsQuery
                ->orderByRaw('consolidated_score DESC NULLS LAST')
                ->orderByDesc('restaurants.created_at')
                ->orderBy('restaurants.name');
        } else {
            $restaurantsQuery
                ->orderByDesc('restaurants.created_at')
                ->orderBy('restaurants.name');
        }

        return view('restaurants.favorites', [
            'totalFavoritesCount' => $totalFavoritesCount,
            'restaurants' => $restaurantsQuery->paginate(20)->withQueryString(),
            'categories' => $categories,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
            'statusFilter' => $statusFilter,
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
        $visitReviewBadges = $this->buildSafeVisitReviewBadges($restaurant, $user->id);

        // Remove a relação bruta de avaliações antes de enviar à view para blindagem extra de sigilo (RF-AVA-005)
        $restaurant->visits->each(fn (Visit $visit) => $visit->unsetRelation('reviews'));

        $activeMemberCount = $restaurant->group
            ? $restaurant->group->memberships()->where('status', GroupMemberStatus::ACTIVE)->count()
            : 0;

        return view('restaurants.show', [
            'restaurant' => $restaurant,
            'coverPhotoUrl' => $restaurant->coverPhotoUrl(),
            'userPreference' => $userPreference,
            'indicators' => $indicators,
            'visitReviewBadges' => $visitReviewBadges,
            'activeMemberCount' => $activeMemberCount,
            'todayInAppTz' => Carbon::now(config('app.timezone'))->toDateString(),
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

    /**
     * Deriva apenas o status seguro de avaliação de cada visita para exibição na linha do tempo (TEL-05),
     * expondo a média somente quando todos os participantes concluíram (RN-017 / RF-AVA-005).
     *
     * @return array<string, array{state: 'REVEALED'|'WAITING_PARTNER'|'PENDING', formatted_score: string|null}>
     */
    private function buildSafeVisitReviewBadges(Restaurant $restaurant, string $viewerUserId): array
    {
        $badges = [];

        foreach ($restaurant->visits as $visit) {
            $participantsCount = $visit->participants->count();
            $completedReviews = $visit->reviews->where('status', ReviewStatus::COMPLETED);
            $isRevealed = $participantsCount > 0 && $completedReviews->count() === $participantsCount;

            if ($isRevealed) {
                $avg = (float) $completedReviews
                    ->map(fn ($r) => ((int) $r->food + (int) $r->environment + (int) $r->service + (int) $r->value_for_money) / 4)
                    ->avg();

                $badges[$visit->id] = [
                    'state' => 'REVEALED',
                    'formatted_score' => number_format($avg, 1, ',', '.'),
                ];
            } else {
                $myCompleted = $completedReviews->contains('user_id', $viewerUserId);
                $badges[$visit->id] = [
                    'state' => $myCompleted ? 'WAITING_PARTNER' : 'PENDING',
                    'formatted_score' => null,
                ];
            }
        }

        return $badges;
    }
}
