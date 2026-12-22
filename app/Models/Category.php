<?php

namespace App\Models;

use App\Enums\CategoryType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['group_id', 'created_by_user_id', 'name', 'type'])]
class Category extends Model
{
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'type' => CategoryType::class,
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function restaurants(): HasMany
    {
        return $this->hasMany(Restaurant::class);
    }

    public function scopeAvailableForGroup(Builder $query, Group $group): Builder
    {
        return $query->where(function (Builder $subQuery) use ($group): void {
            $subQuery->where('type', CategoryType::DEFAULT)
                ->orWhere(function (Builder $customQuery) use ($group): void {
                    $customQuery->where('type', CategoryType::CUSTOM)
                        ->where('group_id', $group->id);
                });
        });
    }
}
