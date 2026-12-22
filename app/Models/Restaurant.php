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

    public const LAST_VISIT_DATE_SQL = '(SELECT MAX(v.visit_date) FROM visits v WHERE v.restaurant_id = restaurants.id)';

    public const CONSOLIDATED_SCORE_SQL = "(
        SELECT AVG(rv.visit_avg)
        FROM (
            SELECT
                v.id,
                AVG((r.food + r.environment + r.service + r.value_for_money) / 4.0) AS visit_avg
            FROM visits v
            INNER JOIN reviews r ON r.visit_id = v.id AND r.status = 'COMPLETED'
            WHERE v.restaurant_id = restaurants.id
              AND (SELECT COUNT(*) FROM visit_participants vp WHERE vp.visit_id = v.id) > 0
            GROUP BY v.id
            HAVING COUNT(r.id) = (SELECT COUNT(*) FROM visit_participants vp WHERE vp.visit_id = v.id)
        ) rv
    )";

    public const AVERAGE_TICKET_PER_PERSON_SQL = '(
        SELECT
            CASE
                WHEN SUM(fv.participants_count) > 0
                THEN SUM(fv.visit_total) / SUM(fv.participants_count)
                ELSE NULL
            END
        FROM (
            SELECT
                v.id,
                SUM(vi.quantity * vi.unit_price) AS visit_total,
                GREATEST(
                    (SELECT COUNT(*) FROM visit_participants vp WHERE vp.visit_id = v.id),
                    1
                ) AS participants_count
            FROM visits v
            INNER JOIN visit_items vi ON vi.visit_id = v.id
            WHERE v.restaurant_id = restaurants.id
            GROUP BY v.id
        ) fv
    )';

    protected function casts(): array
    {
        return [
            'status' => RestaurantStatus::class,
            'archived_at' => 'datetime',
        ];
    }

    public function scopeWithDerivedMetrics(Builder $query): Builder
    {
        return $query
            ->select('restaurants.*')
            ->withCount('visits')
            ->selectRaw(self::LAST_VISIT_DATE_SQL.' AS last_visit_date')
            ->selectRaw(self::CONSOLIDATED_SCORE_SQL.' AS consolidated_score')
            ->selectRaw(self::AVERAGE_TICKET_PER_PERSON_SQL.' AS average_ticket_per_person');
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
