<?php

namespace App\Http\Controllers;

use App\Enums\GroupStatus;
use App\Enums\ReviewStatus;
use App\Models\Category;
use App\Models\Visit;
use App\Services\ReviewService;
use App\Services\VisitService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PastHistoryController extends Controller
{
    public function __construct(
        private VisitService $visitService,
        private ReviewService $reviewService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $selectedCategoryId = trim((string) $request->query('category', ''));

        $baseQuery = fn (): Builder => Visit::query()
            ->whereHas('participants', fn (Builder $query) => $query->where('user_id', $user->id))
            ->whereHas('restaurant.group', fn (Builder $query) => $query->where('status', GroupStatus::INACTIVE));

        $totalHistoricalVisitsCount = $baseQuery()->count();

        // Lista apenas categorias efetivamente presentes nas visitas históricas do usuário
        $categoryIds = Visit::query()
            ->whereHas('participants', fn (Builder $query) => $query->where('user_id', $user->id))
            ->whereHas('restaurant.group', fn (Builder $query) => $query->where('status', GroupStatus::INACTIVE))
            ->join('restaurants', 'restaurants.id', '=', 'visits.restaurant_id')
            ->distinct()
            ->pluck('restaurants.category_id');

        $categories = $categoryIds->isNotEmpty()
            ? Category::query()
                ->whereIn('id', $categoryIds->all())
                ->orderByRaw('LOWER(name) ASC')
                ->get()
            : collect();

        if ($selectedCategoryId !== '' && ! $categories->contains('id', $selectedCategoryId)) {
            $selectedCategoryId = '';
        }

        $visitsQuery = $baseQuery()->with([
            'restaurant.category',
            'items',
            'participants',
            'photos',
            'tags',
            'reviews',
        ]);

        if ($search !== '') {
            $escapedSearch = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($search));
            $visitsQuery->whereHas(
                'restaurant',
                fn (Builder $query) => $query->whereRaw("LOWER(restaurants.name) LIKE ? ESCAPE '\\'", ["%{$escapedSearch}%"])
            );
        }

        if ($selectedCategoryId !== '') {
            $visitsQuery->whereHas(
                'restaurant',
                fn (Builder $query) => $query->where('restaurants.category_id', $selectedCategoryId)
            );
        }

        $visits = $visitsQuery
            ->orderByDesc('visit_date')
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        // Calcula metadados seguros para os cards e remove reviews brutas antes da view (RF-AVA-005 / RN-026)
        $visitSummaries = [];
        foreach ($visits as $visit) {
            $participantsCount = $visit->participants->count();
            $completedReviews = $visit->reviews->where('status', ReviewStatus::COMPLETED);
            $isRevealed = $participantsCount > 0 && $completedReviews->count() === $participantsCount;

            $revealedScore = null;
            if ($isRevealed) {
                $avg = (float) $completedReviews
                    ->map(fn ($r) => ((int) $r->food + (int) $r->environment + (int) $r->service + (int) $r->value_for_money) / 4)
                    ->avg();
                $revealedScore = number_format($avg, 1, ',', '.');
            }

            $financial = $this->visitService->buildFinancialSummary($visit);

            $visitSummaries[$visit->id] = [
                'is_revealed' => $isRevealed,
                'formatted_score' => $revealedScore,
                'formatted_total' => $financial['formatted_total'],
                'formatted_per_person' => $financial['formatted_per_person'],
                'photos_count' => $visit->photos->count(),
            ];

            $visit->unsetRelation('reviews');
        }

        return view('profile.history.index', [
            'totalHistoricalVisitsCount' => $totalHistoricalVisitsCount,
            'visits' => $visits,
            'visitSummaries' => $visitSummaries,
            'categories' => $categories,
            'search' => $search,
            'selectedCategoryId' => $selectedCategoryId,
        ]);
    }

    public function show(Request $request, Visit $visit): View
    {
        Gate::authorize('viewPastHistory', $visit);

        $visit->load([
            'restaurant.category',
            'restaurant.group',
            'participants.user:id,name',
            'items',
            'photos.uploadedBy:id,name',
            'tags',
        ]);

        $financialSummary = $this->visitService->buildFinancialSummary($visit);
        $reviewState = $this->reviewService->buildVisitReviewState($visit, $request->user(), false);

        return view('profile.history.show', [
            'visit' => $visit,
            'restaurant' => $visit->restaurant,
            'coverPhotoUrl' => $visit->restaurant->coverPhotoUrl(),
            'financialSummary' => $financialSummary,
            'reviewState' => $reviewState,
        ]);
    }
}
