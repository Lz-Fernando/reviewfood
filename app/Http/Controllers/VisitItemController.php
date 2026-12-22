<?php

namespace App\Http\Controllers;

use App\Http\Requests\Visit\StoreVisitItemRequest;
use App\Http\Requests\Visit\UpdateVisitItemRequest;
use App\Models\Visit;
use App\Models\VisitItem;
use App\Services\VisitService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VisitItemController extends Controller
{
    public function __construct(private VisitService $visitService) {}

    public function store(StoreVisitItemRequest $request, Visit $visit): RedirectResponse|JsonResponse
    {
        $item = $this->visitService->addItem(
            $visit,
            $request->user(),
            $request->safe()->only(['name', 'quantity', 'unit_price'])
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item adicionado à visita.',
                'item_id' => $item->id,
                'summary' => $this->buildSummaryWithUrls($visit),
            ], 201);
        }

        return redirect()->route('visits.show', $visit)->with('status', 'Item adicionado à visita.');
    }

    public function update(UpdateVisitItemRequest $request, Visit $visit, VisitItem $item): RedirectResponse|JsonResponse
    {
        abort_unless($item->visit_id === $visit->id, 404);

        $this->visitService->updateItem(
            $item,
            $request->safe()->only(['name', 'quantity', 'unit_price'])
        );

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item atualizado com sucesso.',
                'item_id' => $item->id,
                'summary' => $this->buildSummaryWithUrls($visit),
            ]);
        }

        return redirect()->route('visits.show', $visit)->with('status', 'Item atualizado com sucesso.');
    }

    public function destroy(Request $request, Visit $visit, VisitItem $item): RedirectResponse|JsonResponse
    {
        Gate::authorize('manageItems', $visit);
        abort_unless($item->visit_id === $visit->id, 404);

        $this->visitService->deleteItem($item);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Item removido da visita.',
                'summary' => $this->buildSummaryWithUrls($visit),
            ]);
        }

        return redirect()->route('visits.show', $visit)->with('status', 'Item removido da visita.');
    }

    private function buildSummaryWithUrls(Visit $visit): array
    {
        $visit->unsetRelation('items');
        $visit->load(['items', 'participants']);

        $summary = $this->visitService->buildFinancialSummary($visit);

        $summary['items'] = array_map(
            fn (array $entry) => [
                ...$entry,
                'update_url' => route('visits.items.update', ['visit' => $visit->id, 'item' => $entry['id']]),
                'delete_url' => route('visits.items.destroy', ['visit' => $visit->id, 'item' => $entry['id']]),
            ],
            $summary['items']
        );

        return $summary;
    }
}
