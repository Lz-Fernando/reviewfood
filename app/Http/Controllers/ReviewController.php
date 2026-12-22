<?php

namespace App\Http\Controllers;

use App\Http\Requests\Review\CompleteReviewRequest;
use App\Http\Requests\Review\SaveReviewRequest;
use App\Models\Visit;
use App\Services\ReviewService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviewService) {}

    public function save(SaveReviewRequest $request, Visit $visit): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        try {
            $this->reviewService->save(
                $visit,
                $user,
                $request->safe()->only(['food', 'environment', 'service', 'value_for_money', 'comment'])
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['review' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $reviewState = $this->reviewService->buildVisitReviewState(
            $visit,
            $user,
            $user->can('review', $visit)
        );

        $message = $reviewState['my_review']['status'] === 'COMPLETED'
            ? 'Avaliação atualizada com sucesso!'
            : 'Rascunho salvo com sigilo!';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'review_state' => $reviewState,
            ]);
        }

        return redirect()->route('visits.show', $visit)->with('status', $message);
    }

    public function complete(CompleteReviewRequest $request, Visit $visit): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        try {
            $this->reviewService->complete(
                $visit,
                $user,
                $request->safe()->only(['food', 'environment', 'service', 'value_for_money', 'comment'])
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'errors' => ['review' => [$exception->getMessage()]],
                ], 422);
            }

            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $reviewState = $this->reviewService->buildVisitReviewState(
            $visit,
            $user,
            $user->can('review', $visit)
        );

        $message = $reviewState['is_revealed']
            ? 'Avaliações reveladas!'
            : 'Avaliação concluída! Aguardando seu(sua) parceiro(a) para revelar.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'review_state' => $reviewState,
            ]);
        }

        return redirect()->route('visits.show', $visit)->with('status', $message);
    }
}
