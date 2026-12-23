<?php

namespace App\Models;

use App\Enums\GroupMemberStatus;
use App\Enums\GroupStatus;
use App\Services\StorageService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Fillable(['name', 'email', 'password', 'google_id', 'avatar_disk', 'avatar_path'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members', 'user_id', 'group_id')
            ->withPivot(['status', 'joined_at', 'left_at']);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(GroupMember::class);
    }

    public function restaurantPreferences(): HasMany
    {
        return $this->hasMany(RestaurantPreference::class);
    }

    public function visitParticipations(): HasMany
    {
        return $this->hasMany(VisitParticipant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function activeGroup(): ?Group
    {
        return $this->groups()->wherePivot('status', GroupMemberStatus::ACTIVE)->where('groups.status', GroupStatus::ACTIVE)->first();
    }

    public function hasAvatar(): bool
    {
        return $this->avatar_disk !== null && $this->avatar_path !== null;
    }

    public function avatarUrl(int $ttlMinutes = 15): ?string
    {
        if (! $this->hasAvatar()) {
            return null;
        }

        return app(StorageService::class)->temporaryUrl(
            $this->avatar_disk,
            $this->avatar_path,
            $ttlMinutes
        );
    }

    public function sendEmailVerificationNotification(): void
    {
        try {
            parent::sendEmailVerificationNotification();
        } catch (Throwable $exception) {
            Log::error('Failed to send email verification notification.', [
                'user_id' => $this->id,
                'error' => $exception->getMessage(),
            ]);

            if (app()->bound('session')) {
                session()->flash(
                    'mail_warning',
                    'Sua conta foi criada, mas não foi possível entregar o e-mail de verificação agora. Toque em "Reenviar e-mail de verificação" em instantes.'
                );
            }
        }
    }
}
