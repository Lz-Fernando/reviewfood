<?php

namespace App\Http\Controllers;

use App\Http\Requests\Restaurant\UpdateRestaurantPreferenceRequest;
use App\Models\Restaurant;
use App\Services\RestaurantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class RestaurantPreferenceController extends Controller
{
    public function __construct(private RestaurantService $restaurantService) {}

    public function update(UpdateRestaurantPreferenceRequest $request, Restaurant $restaurant): RedirectResponse|JsonResponse
    {
        $preferenceParam = $request->validated('preference');

        $preference = $this->restaurantService->updatePreference(
            $restaurant,
            $request->user(),
            is_string($preferenceParam) ? $preferenceParam : null,
            $request->has('favorite') ? $request->boolean('favorite') : null,
            $request->has('would_not_return') ? $request->boolean('would_not_return') : null,
        );

        $message = match (true) {
            $preference->favorite => 'Marcado como Favorito!',
            $preference->would_not_return => 'Marcado como Não voltaria.',
            default => 'Preferência removida.',
        };

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'favorite' => $preference->favorite,
                'would_not_return' => $preference->would_not_return,
            ]);
        }

        return back()->with('status', $message);
    }
}
