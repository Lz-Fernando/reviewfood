<?php

namespace App\Http\Controllers;

use App\Models\Restaurant;
use App\Services\RestaurantService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class RestaurantArchiveController extends Controller
{
    public function __construct(private RestaurantService $restaurantService) {}

    public function index(Request $request): View
    {
        $group = $request->user()->activeGroup();

        if ($group === null) {
            abort(403);
        }

        $restaurants = $group->restaurants()
            ->archived()
            ->with('category')
            ->withCount('visits')
            ->orderByDesc('archived_at')
            ->paginate(20);

        return view('restaurants.archived', [
            'restaurants' => $restaurants,
        ]);
    }

    public function archive(Request $request, Restaurant $restaurant): RedirectResponse|JsonResponse
    {
        Gate::authorize('archive', $restaurant);

        try {
            $this->restaurantService->archive($restaurant);
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['status' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $redirectUrl = route('restaurants.archived');

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Restaurante arquivado com sucesso!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('status', 'Restaurante arquivado com sucesso!');
    }

    public function restore(Request $request, Restaurant $restaurant): RedirectResponse|JsonResponse
    {
        Gate::authorize('restore', $restaurant);

        $this->restaurantService->restore($restaurant);

        $redirectUrl = route('restaurants.show', $restaurant);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Restaurante restaurado com sucesso!',
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('status', 'Restaurante restaurado com sucesso!');
    }
}
