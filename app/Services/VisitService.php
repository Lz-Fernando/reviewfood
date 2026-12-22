<?php

namespace App\Services;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Enums\RestaurantStatus;
use App\Models\Group;
use App\Models\Restaurant;
use App\Models\Tag;
use App\Models\User;
use App\Models\Visit;
use App\Models\VisitItem;
use App\Models\VisitParticipant;
use App\Models\VisitPhoto;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class VisitService
{
    public function __construct(private StorageService $storageService) {}

    /**
     * Registra uma nova visita em transação:
     * - valida restaurante não arquivado e grupo ativo com 2 membros ativos (RN-012);
     * - bloqueia data futura no fuso APP_TIMEZONE (RN-035);
     * - vincula automaticamente os 2 membros em visit_participants (RF-VIS-004);
     * - promove o restaurante para VISITED se estivesse em TO_VISIT (RN-010, CT-004).
     */
    public function create(Restaurant $restaurant, User $creator, string $visitDate): Visit
    {
        $this->assertDateNotInFuture($visitDate);

        return DB::transaction(function () use ($restaurant, $creator, $visitDate): Visit {
            $lockedGroup = Group::query()
                ->whereKey($restaurant->group_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedGroup->status !== GroupStatus::ACTIVE) {
                throw new DomainException('Não é possível registrar visitas em um grupo encerrado.');
            }

            $lockedRestaurant = Restaurant::query()
                ->whereKey($restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedRestaurant->isArchived()) {
                throw new DomainException('Restaure o restaurante arquivado antes de registrar uma nova visita.');
            }

            $activeMemberIds = $lockedGroup->memberships()
                ->where('status', GroupMemberStatus::ACTIVE)
                ->orderBy('joined_at')
                ->pluck('user_id')
                ->values();

            if ($activeMemberIds->count() !== 2) {
                throw new DomainException('Para registrar uma visita no MVP, o grupo precisa ter os 2 membros do casal vinculados.');
            }

            if (! $activeMemberIds->contains($creator->id)) {
                throw new DomainException('Apenas membros ativos do grupo podem registrar visitas.');
            }

            $visit = Visit::create([
                'restaurant_id' => $lockedRestaurant->id,
                'created_by_user_id' => $creator->id,
                'visit_date' => $visitDate,
            ]);

            $now = now();
            foreach ($activeMemberIds as $memberUserId) {
                VisitParticipant::create([
                    'visit_id' => $visit->id,
                    'user_id' => $memberUserId,
                    'added_at' => $now,
                ]);
            }

            if ($lockedRestaurant->status !== RestaurantStatus::VISITED) {
                $lockedRestaurant->update([
                    'status' => RestaurantStatus::VISITED,
                ]);
            }

            return $visit->load(['participants.user:id,name', 'items', 'photos', 'tags']);
        });
    }

    /**
     * Atualiza a data da visita respeitando o fuso horário da aplicação (RF-VIS-012, RN-035).
     */
    public function updateDate(Visit $visit, string $visitDate): Visit
    {
        $this->assertDateNotInFuture($visitDate);

        $visit->update([
            'visit_date' => $visitDate,
        ]);

        return $visit->refresh();
    }

    /**
     * Exclui a visita em transação, remove arquivos físicos do storage somente após o commit
     * e retorna o restaurante para TO_VISIT caso não restem outras visitas (UC-09, RN-010, RN-034, CT-016).
     */
    public function delete(Visit $visit): void
    {
        DB::transaction(function () use ($visit): void {
            $lockedRestaurant = Restaurant::query()
                ->whereKey($visit->restaurant_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedVisit = Visit::query()
                ->whereKey($visit->id)
                ->lockForUpdate()
                ->firstOrFail();

            $photosToDelete = $lockedVisit->photos()
                ->get(['disk', 'path'])
                ->map(fn (VisitPhoto $photo) => [
                    'disk' => $photo->disk,
                    'path' => $photo->path,
                ])
                ->all();

            $lockedVisit->delete();

            $remainingVisits = $lockedRestaurant->visits()->count();
            if ($remainingVisits === 0) {
                $lockedRestaurant->update([
                    'status' => RestaurantStatus::TO_VISIT,
                    'archived_at' => null,
                ]);
            }

            foreach ($photosToDelete as $photoRef) {
                $this->storageService->deleteAfterCommit($photoRef['disk'], $photoRef['path']);
            }
        });
    }

    /**
     * Adiciona um item financeiro à visita (RF-VIS-006, CT-005).
     *
     * @param  array{name: string, quantity: int, unit_price: float|string}  $data
     */
    public function addItem(Visit $visit, User $creator, array $data): VisitItem
    {
        return VisitItem::create([
            'visit_id' => $visit->id,
            'created_by_user_id' => $creator->id,
            'name' => $data['name'],
            'quantity' => (int) $data['quantity'],
            'unit_price' => number_format((float) $data['unit_price'], 2, '.', ''),
        ]);
    }

    /**
     * Atualiza um item financeiro existente da visita (RF-VIS-007).
     *
     * @param  array{name: string, quantity: int, unit_price: float|string}  $data
     */
    public function updateItem(VisitItem $item, array $data): VisitItem
    {
        $item->update([
            'name' => $data['name'],
            'quantity' => (int) $data['quantity'],
            'unit_price' => number_format((float) $data['unit_price'], 2, '.', ''),
        ]);

        return $item->refresh();
    }

    public function deleteItem(VisitItem $item): void
    {
        $item->delete();
    }

    /**
     * Armazena uma ou várias fotos privadas vinculadas ao participante da visita (RF-VIS-009, RF-VIS-010, RN-013, RN-030).
     *
     * @param  array<int, UploadedFile>  $files
     * @return Collection<int, VisitPhoto>
     */
    public function addPhotos(Visit $visit, User $uploader, array $files): Collection
    {
        $isParticipant = $visit->participants()
            ->where('user_id', $uploader->id)
            ->exists();

        if (! $isParticipant) {
            throw new DomainException('Somente participantes da visita podem enviar fotos.');
        }

        $groupId = $visit->restaurant()->value('group_id');
        $directory = "groups/{$groupId}/visits/{$visit->id}";
        $storedObjects = [];

        try {
            foreach ($files as $file) {
                $storedObjects[] = $this->storageService->storePhoto($file, $directory);
            }

            return DB::transaction(function () use ($visit, $uploader, $storedObjects): Collection {
                $created = collect();

                foreach ($storedObjects as $stored) {
                    $photo = VisitPhoto::create([
                        'visit_id' => $visit->id,
                        'uploaded_by_user_id' => $uploader->id,
                        'disk' => $stored['disk'],
                        'path' => $stored['path'],
                        'mime_type' => $stored['mime_type'],
                        'size_bytes' => $stored['size_bytes'],
                    ]);
                    $created->push($photo->load('uploadedBy:id,name'));
                }

                return $created;
            });
        } catch (Throwable $exception) {
            foreach ($storedObjects as $stored) {
                $this->storageService->deleteNow($stored['disk'], $stored['path']);
            }

            throw $exception;
        }
    }

    public function deletePhoto(VisitPhoto $photo): void
    {
        DB::transaction(function () use ($photo): void {
            $disk = $photo->disk;
            $path = $photo->path;

            $photo->delete();

            $this->storageService->deleteAfterCommit($disk, $path);
        });
    }

    /**
     * Sincroniza tags do grupo na visita e opcionalmente cria/reaproveita uma nova tag case-insensitive (RN-007, RN-008, RN-033).
     *
     * @param  array<int, string>  $tagIds
     * @return Collection<int, Tag>
     */
    public function syncTags(Visit $visit, User $actor, array $tagIds, ?string $newTagName = null): Collection
    {
        return DB::transaction(function () use ($visit, $actor, $tagIds, $newTagName): Collection {
            $group = $visit->restaurant()->firstOrFail()->group()->firstOrFail();

            $finalIds = collect($tagIds)->filter()->unique()->values();

            if ($newTagName !== null && $newTagName !== '') {
                $normalizedLower = mb_strtolower($newTagName);

                $tag = $group->tags()
                    ->whereRaw('LOWER(name) = ?', [$normalizedLower])
                    ->first();

                if ($tag === null) {
                    $tag = $group->tags()->create([
                        'created_by_user_id' => $actor->id,
                        'name' => $newTagName,
                    ]);
                }

                if (! $finalIds->contains($tag->id)) {
                    $finalIds->push($tag->id);
                }
            }

            // Dupla verificação defensiva de integridade cross-group (RN-033)
            if ($finalIds->isNotEmpty()) {
                $validCount = $group->tags()->whereIn('id', $finalIds->all())->count();
                if ($validCount !== $finalIds->count()) {
                    throw new DomainException('Uma ou mais tags informadas não pertencem a este grupo.');
                }
            }

            $visit->tags()->sync($finalIds->all());

            return $visit->tags()->orderByRaw('LOWER(name) ASC')->get();
        });
    }

    /**
     * Calcula subtotais dos itens, total da visita e valor por pessoa com aritmética decimal exata (Seção 5.1, RN-022, RN-023, CT-005).
     *
     * @return array{
     *     has_items: bool,
     *     participants_count: int,
     *     total: float|null,
     *     per_person: float|null,
     *     formatted_total: string,
     *     formatted_per_person: string,
     *     items: array<int, array{
     *         id: string,
     *         name: string,
     *         quantity: int,
     *         unit_price: float,
     *         subtotal: float,
     *         formatted_unit_price: string,
     *         formatted_subtotal: string
     *     }>
     * }
     */
    public function buildFinancialSummary(Visit $visit): array
    {
        $visit->loadMissing(['items', 'participants']);

        $participantsCount = max(1, $visit->participants->count());
        $sortedItems = $visit->items->sortBy('created_at')->values();

        if ($sortedItems->isEmpty()) {
            return [
                'has_items' => false,
                'participants_count' => $participantsCount,
                'total' => null,
                'per_person' => null,
                'formatted_total' => 'Não informado',
                'formatted_per_person' => 'Não informado',
                'items' => [],
            ];
        }

        $totalCentsStr = '0.00';
        $serializedItems = [];

        foreach ($sortedItems as $item) {
            $qtyStr = (string) ((int) $item->quantity);
            $unitStr = number_format((float) $item->unit_price, 2, '.', '');
            $subtotalStr = bcmul($qtyStr, $unitStr, 2);
            $totalCentsStr = bcadd($totalCentsStr, $subtotalStr, 2);

            $unitFloat = (float) $unitStr;
            $subtotalFloat = (float) $subtotalStr;

            $serializedItems[] = [
                'id' => $item->id,
                'name' => $item->name,
                'quantity' => (int) $item->quantity,
                'unit_price' => $unitFloat,
                'subtotal' => $subtotalFloat,
                'formatted_unit_price' => 'R$ '.number_format($unitFloat, 2, ',', '.'),
                'formatted_subtotal' => 'R$ '.number_format($subtotalFloat, 2, ',', '.'),
            ];
        }

        $totalFloat = (float) $totalCentsStr;
        $perPersonFloat = round($totalFloat / $participantsCount, 2);

        return [
            'has_items' => true,
            'participants_count' => $participantsCount,
            'total' => $totalFloat,
            'per_person' => $perPersonFloat,
            'formatted_total' => 'R$ '.number_format($totalFloat, 2, ',', '.'),
            'formatted_per_person' => 'R$ '.number_format($perPersonFloat, 2, ',', '.'),
            'items' => $serializedItems,
        ];
    }

    private function assertDateNotInFuture(string $visitDate): void
    {
        $todayInAppTz = Carbon::now(config('app.timezone'))->toDateString();

        if ($visitDate > $todayInAppTz) {
            throw new DomainException('A data da visita não pode ser uma data futura.');
        }
    }
}
