<?php

namespace App\Models;

use App\Services\StorageService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['visit_id', 'uploaded_by_user_id', 'disk', 'path', 'mime_type', 'size_bytes'])]
class VisitPhoto extends Model
{
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function photoUrl(int $ttlMinutes = 15): ?string
    {
        return app(StorageService::class)->temporaryUrl($this->disk, $this->path, $ttlMinutes);
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(Visit::class);
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
