<?php

namespace App\Services;

use App\Enums\GroupStatus;
use App\Enums\RestaurantStatus;
use App\Models\Group;
use App\Models\Restaurant;
use App\Models\RestaurantPreference;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class RestaurantService
{
    public function __construct(private StorageService $storageService) {}

    /**
     * Cadastra um novo restaurante no grupo ativo iniciando em TO_VISIT (RF-RES-001, RF-RES-002).
     *
     * @param  array{name: string, category_id: string, address?: string|null, notes?: string|null}  $data
     */
    public function create(Group $group, User $creator, array $data, ?UploadedFile $coverPhoto = null): Restaurant
    {
        if ($group->status !== GroupStatus::ACTIVE) {
            throw new DomainException('Não é possível cadastrar restaurantes em um grupo encerrado.');
        }

        $storedPhoto = $coverPhoto !== null
            ? $this->storageService->storePhoto($coverPhoto, "groups/{$group->id}/restaurants")
            : null;

        try {
            return DB::transaction(function () use ($group, $creator, $data, $storedPhoto): Restaurant {
                return Restaurant::create([
                    'group_id' => $group->id,
                    'category_id' => $data['category_id'],
                    'created_by_user_id' => $creator->id,
                    'name' => $data['name'],
                    'address' => $data['address'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'cover_photo_disk' => $storedPhoto['disk'] ?? null,
                    'cover_photo_path' => $storedPhoto['path'] ?? null,
                    'status' => RestaurantStatus::TO_VISIT,
                    'archived_at' => null,
                ]);
            });
        } catch (Throwable $exception) {
            if ($storedPhoto !== null) {
                $this->storageService->deleteNow($storedPhoto['disk'], $storedPhoto['path']);
            }

            throw $exception;
        }
    }

    /**
     * Atualiza os dados cadastrais do restaurante e substitui/remove a foto de capa com limpeza pós-commit.
     *
     * @param  array{name: string, category_id: string, address?: string|null, notes?: string|null}  $data
     */
    public function update(
        Restaurant $restaurant,
        array $data,
        ?UploadedFile $coverPhoto = null,
        bool $removeCoverPhoto = false
    ): Restaurant {
        $oldDisk = $restaurant->cover_photo_disk;
        $oldPath = $restaurant->cover_photo_path;

        $storedPhoto = $coverPhoto !== null
            ? $this->storageService->storePhoto($coverPhoto, "groups/{$restaurant->group_id}/restaurants")
            : null;

        try {
            return DB::transaction(function () use ($restaurant, $data, $storedPhoto, $removeCoverPhoto, $oldDisk, $oldPath): Restaurant {
                $attributes = [
                    'category_id' => $data['category_id'],
                    'name' => $data['name'],
                    'address' => $data['address'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ];

                if ($storedPhoto !== null) {
                    $attributes['cover_photo_disk'] = $storedPhoto['disk'];
                    $attributes['cover_photo_path'] = $storedPhoto['path'];

                    if ($oldDisk !== null && $oldPath !== null) {
                        $this->storageService->deleteAfterCommit($oldDisk, $oldPath);
                    }
                } elseif ($removeCoverPhoto) {
                    $attributes['cover_photo_disk'] = null;
                    $attributes['cover_photo_path'] = null;

                    if ($oldDisk !== null && $oldPath !== null) {
                        $this->storageService->deleteAfterCommit($oldDisk, $oldPath);
                    }
                }

                $restaurant->update($attributes);

                return $restaurant->refresh();
            });
        } catch (Throwable $exception) {
            if ($storedPhoto !== null) {
                $this->storageService->deleteNow($storedPhoto['disk'], $storedPhoto['path']);
            }

            throw $exception;
        }
    }

    /**
     * Arquiva restaurante que já possui visitas registradas (RF-RES-010, RN-024).
     */
    public function archive(Restaurant $restaurant): Restaurant
    {
        return DB::transaction(function () use ($restaurant): Restaurant {
            $locked = Restaurant::query()
                ->whereKey($restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->visits()->exists()) {
                throw new DomainException('Restaurantes sem visitas registradas devem ser excluídos em vez de arquivados.');
            }

            if ($locked->archived_at === null) {
                $locked->update(['archived_at' => now()]);
            }

            return $locked->refresh();
        });
    }

    /**
     * Restaura restaurante arquivado sem alterar seu histórico (RF-RES-011).
     */
    public function restore(Restaurant $restaurant): Restaurant
    {
        return DB::transaction(function () use ($restaurant): Restaurant {
            $locked = Restaurant::query()
                ->whereKey($restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->archived_at !== null) {
                $locked->update(['archived_at' => null]);
            }

            return $locked->refresh();
        });
    }

    /**
     * Exclui fisicamente um restaurante somente quando não há visitas vinculadas (RF-RES-009, RN-024, CT-010).
     */
    public function delete(Restaurant $restaurant): void
    {
        DB::transaction(function () use ($restaurant): void {
            $locked = Restaurant::query()
                ->whereKey($restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->visits()->exists()) {
                throw new DomainException('Não é possível excluir um restaurante que já possui visitas registradas. Arquive-o para preservar o histórico.');
            }

            $oldDisk = $locked->cover_photo_disk;
            $oldPath = $locked->cover_photo_path;

            $locked->delete();

            if ($oldDisk !== null && $oldPath !== null) {
                $this->storageService->deleteAfterCommit($oldDisk, $oldPath);
            }
        });
    }

    /**
     * Atualiza ou alterna a preferência individual (Favorito / Não voltaria) do usuário
     * garantindo exclusividade mútua sem afetar o parceiro (RF-RES-005..007, RN-011, CT-009).
     */
    public function updatePreference(
        Restaurant $restaurant,
        User $user,
        ?string $togglePreference = null,
        ?bool $explicitFavorite = null,
        ?bool $explicitWouldNotReturn = null
    ): RestaurantPreference {
        return DB::transaction(function () use (
            $restaurant,
            $user,
            $togglePreference,
            $explicitFavorite,
            $explicitWouldNotReturn
        ): RestaurantPreference {
            $existing = RestaurantPreference::query()
                ->where('restaurant_id', $restaurant->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            $currentFavorite = $existing?->favorite ?? false;
            $currentWouldNotReturn = $existing?->would_not_return ?? false;

            if ($togglePreference !== null) {
                if ($togglePreference === 'favorite') {
                    $newFavorite = ! $currentFavorite;
                    $newWouldNotReturn = false;
                } elseif ($togglePreference === 'would_not_return') {
                    $newWouldNotReturn = ! $currentWouldNotReturn;
                    $newFavorite = false;
                } else {
                    $newFavorite = false;
                    $newWouldNotReturn = false;
                }
            } else {
                if ($explicitFavorite === true && $explicitWouldNotReturn === true) {
                    throw new DomainException('Um restaurante não pode ser marcado como Favorito e Não voltaria ao mesmo tempo.');
                }

                if ($explicitFavorite === true) {
                    $newFavorite = true;
                    $newWouldNotReturn = false;
                } elseif ($explicitWouldNotReturn === true) {
                    $newFavorite = false;
                    $newWouldNotReturn = true;
                } else {
                    $newFavorite = $explicitFavorite ?? $currentFavorite;
                    $newWouldNotReturn = $explicitWouldNotReturn ?? $currentWouldNotReturn;
                }
            }

            if ($existing !== null) {
                $existing->update([
                    'favorite' => $newFavorite,
                    'would_not_return' => $newWouldNotReturn,
                ]);

                return $existing->refresh();
            }

            return RestaurantPreference::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'favorite' => $newFavorite,
                'would_not_return' => $newWouldNotReturn,
            ]);
        });
    }
}
