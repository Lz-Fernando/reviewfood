<?php

namespace App\Models;

use App\Enums\RestaurantStatus;
use App\Services\StorageService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['group_id', 'category_id', 'created_by_user_id', 'name', 'address', 'notes', 'cover_photo_disk', 'cover_photo_path', 'status', 'archived_at'])]
class Restaurant extends Model
{
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'status' => RestaurantStatus::class,
            'archived_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function hasCoverPhoto(): bool
    {
        return $this->cover_photo_disk !== null && $this->cover_photo_path !== null;
    }

    public function coverPhotoUrl(int $ttlMinutes = 15): ?string
    {
        if (! $this->hasCoverPhoto()) {
            return null;
        }

        return app(StorageService::class)->temporaryUrl(
            $this->cover_photo_disk,
            $this->cover_photo_path,
            $ttlMinutes
        );
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function preferences(): HasMany
    {
        return $this->hasMany(RestaurantPreference::class);
    }
}
