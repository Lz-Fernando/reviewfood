<?php

namespace App\Services;

use App\Enums\ReviewStatus;
use App\Models\Review;
use App\Models\User;
use App\Models\Visit;
use DomainException;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    private const CRITERIA = ['food', 'environment', 'service', 'value_for_money'];

    /**
     * Salva rascunho da avaliação individual (DRAFT) ou atualiza avaliação já concluída
     * mantendo-a COMPLETED para nunca reativar o sigilo após a revelação (RF-AVA-004, RN-019).
     *
     * @param  array{food?: int|null, environment?: int|null, service?: int|null, value_for_money?: int|null, comment?: string|null}  $data
     */
    public function save(Visit $visit, User $user, array $data): Review
    {
        return DB::transaction(function () use ($visit, $user, $data): Review {
            $lockedVisit = Visit::query()
                ->whereKey($visit->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertUserIsParticipant($lockedVisit, $user);

            $existing = Review::query()
                ->where('visit_id', $lockedVisit->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            // Se a avaliação já estava concluída, editar mantém COMPLETED (RN-019 / ck_reviews_completion)
            if ($existing !== null && $existing->status === ReviewStatus::COMPLETED) {
                $this->assertAllCriteriaPresent($data);

                $existing->update([
                    'food' => (int) $data['food'],
                    'environment' => (int) $data['environment'],
                    'service' => (int) $data['service'],
                    'value_for_money' => (int) $data['value_for_money'],
                    'comment' => $data['comment'] ?? null,
                ]);

                return $existing->refresh();
            }

            $attributes = [
                'food' => isset($data['food']) ? (int) $data['food'] : null,
                'environment' => isset($data['environment']) ? (int) $data['environment'] : null,
                'service' => isset($data['service']) ? (int) $data['service'] : null,
                'value_for_money' => isset($data['value_for_money']) ? (int) $data['value_for_money'] : null,
                'comment' => $data['comment'] ?? null,
                'status' => ReviewStatus::DRAFT,
                'completed_at' => null,
            ];

            if ($existing !== null) {
                $existing->update($attributes);

                return $existing->refresh();
            }

            return Review::create([
                'visit_id' => $lockedVisit->id,
                'user_id' => $user->id,
                ...$attributes,
            ]);
        });
    }

    /**
     * Conclui (ou atualiza uma avaliação concluída) exigindo as 4 notas 0..10 (RF-AVA-004, RF-AVA-007, RF-AVA-010).
     * Serializa a operação com lockForUpdate na visita para revelação simultânea consistente.
     *
     * @param  array{food: int, environment: int, service: int, value_for_money: int, comment?: string|null}  $data
     */
    public function complete(Visit $visit, User $user, array $data): Review
    {
        $this->assertAllCriteriaPresent($data);

        return DB::transaction(function () use ($visit, $user, $data): Review {
            $lockedVisit = Visit::query()
                ->whereKey($visit->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertUserIsParticipant($lockedVisit, $user);

            $existing = Review::query()
                ->where('visit_id', $lockedVisit->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $attributes = [
                'food' => (int) $data['food'],
                'environment' => (int) $data['environment'],
                'service' => (int) $data['service'],
                'value_for_money' => (int) $data['value_for_money'],
                'comment' => $data['comment'] ?? null,
                'status' => ReviewStatus::COMPLETED,
                'completed_at' => $existing?->completed_at ?? now(),
            ];

            if ($existing !== null) {
                $existing->update($attributes);

                return $existing->refresh();
            }

            return Review::create([
                'visit_id' => $lockedVisit->id,
                'user_id' => $user->id,
                ...$attributes,
            ]);
        });
    }

    /**
     * Constrói a visão sanitizada do estado das avaliações da visita para o usuário autenticado.
     * REGRA CRÍTICA DE SIGILO (RF-AVA-005 / RN-017 / CT-006):
     * Enquanto todos os participantes obrigatórios não tiverem status COMPLETED, NUNCA inclui
     * notas, médias ou comentário do parceiro no array retornado (nem no HTML, nem no JSON).
     *
     * @return array{
     *     state: 'PENDING'|'WAITING_PARTNER'|'REVEALED',
     *     is_revealed: bool,
     *     can_review: bool,
     *     save_url: string,
     *     complete_url: string,
     *     my_review: array<string, mixed>,
     *     partner: array<string, mixed>|null,
     *     averages: array<string, mixed>|null
     * }
     */
    public function buildVisitReviewState(Visit $visit, User $viewer, bool $canReview = false): array
    {
        $participants = $visit->participants()
            ->with('user:id,name')
            ->orderBy('added_at')
            ->get();

        $reviewsByUserId = $visit->reviews()
            ->get()
            ->keyBy('user_id');

        $participantsCount = $participants->count();
        $completedParticipantsCount = $participants->filter(
            fn ($participant) => $reviewsByUserId->get($participant->user_id)?->status === ReviewStatus::COMPLETED
        )->count();

        $isRevealed = $participantsCount > 0 && $completedParticipantsCount === $participantsCount;

        $myReview = $reviewsByUserId->get($viewer->id);
        $myStatus = $myReview?->status ?? null;

        $state = match (true) {
            $isRevealed => 'REVEALED',
            $myStatus === ReviewStatus::COMPLETED => 'WAITING_PARTNER',
            default => 'PENDING',
        };

        $myAverage = ($myReview !== null && $myReview->status === ReviewStatus::COMPLETED)
            ? $this->calculateIndividualAverage($myReview)
            : null;

        $myReviewPayload = [
            'exists' => $myReview !== null,
            'status' => $myStatus?->value ?? 'NONE',
            'food' => $myReview?->food,
            'environment' => $myReview?->environment,
            'service' => $myReview?->service,
            'value_for_money' => $myReview?->value_for_money,
            'comment' => $myReview?->comment,
            'individual_average' => $myAverage,
            'formatted_average' => $myAverage !== null ? number_format($myAverage, 1, ',', '.') : null,
            'completed_at' => $myReview?->completed_at?->format('d/m/Y H:i'),
        ];

        $partnerParticipant = $participants->first(fn ($participant) => $participant->user_id !== $viewer->id);
        $partnerPayload = null;

        if ($partnerParticipant !== null) {
            $partnerName = $partnerParticipant->user?->name ?? 'Parceiro(a)';
            $partnerFirstName = explode(' ', trim($partnerName))[0] ?: 'Parceiro(a)';
            $partnerReview = $reviewsByUserId->get($partnerParticipant->user_id);
            $partnerCompleted = $partnerReview?->status === ReviewStatus::COMPLETED;

            if ($isRevealed && $partnerReview !== null) {
                $partnerAvg = $this->calculateIndividualAverage($partnerReview);

                $partnerPayload = [
                    'user_id' => $partnerParticipant->user_id,
                    'name' => $partnerName,
                    'first_name' => $partnerFirstName,
                    'has_completed' => true,
                    'food' => $partnerReview->food,
                    'environment' => $partnerReview->environment,
                    'service' => $partnerReview->service,
                    'value_for_money' => $partnerReview->value_for_money,
                    'comment' => $partnerReview->comment,
                    'individual_average' => $partnerAvg,
                    'formatted_average' => number_format($partnerAvg, 1, ',', '.'),
                    'completed_at' => $partnerReview->completed_at?->format('d/m/Y H:i'),
                ];
            } else {
                // Sigilo absoluto antes da revelação: nenhum valor numérico ou texto é serializado!
                $partnerPayload = [
                    'user_id' => $partnerParticipant->user_id,
                    'name' => $partnerName,
                    'first_name' => $partnerFirstName,
                    'has_completed' => $partnerCompleted,
                ];
            }
        }

        $averagesPayload = null;

        if ($isRevealed) {
            $completedReviews = $participants
                ->map(fn ($participant) => $reviewsByUserId->get($participant->user_id))
                ->filter(fn (?Review $review) => $review !== null && $review->status === ReviewStatus::COMPLETED)
                ->values();

            $individualAverages = $completedReviews->map(
                fn (Review $review) => $this->calculateIndividualAverage($review)
            );

            $overall = (float) $individualAverages->avg();
            $criteriaAverages = [];

            foreach (self::CRITERIA as $criterion) {
                $avgValue = (float) $completedReviews->avg($criterion);
                $criteriaAverages[$criterion] = [
                    'value' => $avgValue,
                    'formatted' => number_format($avgValue, 1, ',', '.'),
                ];
            }

            $averagesPayload = [
                'overall' => $overall,
                'formatted_overall' => number_format($overall, 1, ',', '.'),
                'criteria' => $criteriaAverages,
            ];
        }

        return [
            'state' => $state,
            'is_revealed' => $isRevealed,
            'can_review' => $canReview,
            'save_url' => route('visits.review.save', $visit),
            'complete_url' => route('visits.review.complete', $visit),
            'my_review' => $myReviewPayload,
            'partner' => $partnerPayload,
            'averages' => $averagesPayload,
        ];
    }

    public function calculateIndividualAverage(Review $review): float
    {
        return ((int) $review->food + (int) $review->environment + (int) $review->service + (int) $review->value_for_money) / 4;
    }

    private function assertUserIsParticipant(Visit $visit, User $user): void
    {
        $exists = $visit->participants()
            ->where('user_id', $user->id)
            ->exists();

        if (! $exists) {
            throw new DomainException('Somente participantes desta visita podem registrar avaliação.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertAllCriteriaPresent(array $data): void
    {
        foreach (self::CRITERIA as $criterion) {
            if (! array_key_exists($criterion, $data) || $data[$criterion] === null || $data[$criterion] === '') {
                throw new DomainException('Preencha todas as quatro notas de 0 a 10 para concluir a avaliação.');
            }

            $score = (int) $data[$criterion];
            if ($score < 0 || $score > 10) {
                throw new DomainException('As notas devem ser números inteiros entre 0 e 10.');
            }
        }
    }
}
