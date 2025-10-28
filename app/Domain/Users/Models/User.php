<?php

namespace App\Domain\Users\Models;

use App\Domain\Users\Enums\UserStatus;
use App\Domain\Users\ValueObjects\Avatar;
use App\Domain\Users\ValueObjects\Bio;
use App\Domain\Users\ValueObjects\UserMetadata;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'bio',
        'avatar_url',
        'avatar_thumbnail_url',
        'avatar_original_url',
        'status',
        'metadata',
    ];

    protected $casts = [
        'status' => UserStatus::class,
        'metadata' => 'array',
        'email_verified_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    protected $hidden = [
        'remember_token',
    ];

    // Accessors
    public function getAvatarAttribute(): ?Avatar
    {
        if (!$this->avatar_url) {
            return null;
        }

        return new Avatar(
            url: $this->avatar_url,
            thumbnailUrl: $this->avatar_thumbnail_url,
            originalUrl: $this->avatar_original_url
        );
    }

    public function getBioAttribute($value): ?Bio
    {
        if (!$value) {
            return null;
        }

        return new Bio($value);
    }

    public function getUserMetadataAttribute($value): UserMetadata
    {
        return new UserMetadata($value ?: []);
    }

    // Mutators
    public function setBioAttribute($value): void
    {
        $this->attributes['bio'] = $value instanceof Bio ? $value->value : $value;
    }

    public function setUserMetadataAttribute($value): void
    {
        $this->attributes['metadata'] = $value instanceof UserMetadata 
            ? $value->toArray() 
            : $value;
    }

    public function setAvatarAttribute(Avatar $avatar): void
    {
        $this->attributes['avatar_url'] = $avatar->url;
        $this->attributes['avatar_thumbnail_url'] = $avatar->thumbnailUrl;
        $this->attributes['avatar_original_url'] = $avatar->originalUrl;
    }

    // Relationships
    public function preferences(): HasMany
    {
        return $this->hasMany(UserPreference::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(UserActivity::class);
    }

    public function followers(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'following_id');
    }

    public function following(): HasMany
    {
        return $this->hasMany(UserFollow::class, 'follower_id');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(UserVerification::class);
    }

    // Business Logic Methods
    public function isActive(): bool
    {
        return $this->status->isActive();
    }

    public function canLogin(): bool
    {
        return $this->status->canLogin();
    }

    public function isFollowing(User $user): bool
    {
        return $this->following()
            ->where('following_id', $user->id)
            ->exists();
    }

    public function follow(User $user): void
    {
        if ($this->id === $user->id) {
            throw new \App\Domain\Users\Exceptions\CannotFollowSelfException();
        }

        if (!$this->isFollowing($user)) {
            $this->following()->create([
                'following_id' => $user->id,
            ]);
        }
    }

    public function unfollow(User $user): void
    {
        $this->following()
            ->where('following_id', $user->id)
            ->delete();
    }

    public function updateBio(Bio $bio): void
    {
        $this->bio = $bio;
        $this->save();
    }

    public function updateAvatar(Avatar $avatar): void
    {
        $this->avatar = $avatar;
        $this->save();
    }

    public function updateMetadata(UserMetadata $metadata): void
    {
        $this->user_metadata = $metadata;
        $this->save();
    }

    public function addPreference(string $key, string $value): void
    {
        $this->preferences()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    public function getPreference(string $key, ?string $default = null): ?string
    {
        $preference = $this->preferences()->where('key', $key)->first();
        return $preference ? $preference->value : $default;
    }

    public function removePreference(string $key): void
    {
        $this->preferences()->where('key', $key)->delete();
    }

    public function logActivity(string $type, string $description, array $metadata = []): void
    {
        $this->activities()->create([
            'type' => $type,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }

    public function verify(string $type): void
    {
        $this->verifications()->updateOrCreate(
            ['type' => $type],
            ['verified_at' => now()]
        );
    }

    public function isVerified(string $type): bool
    {
        return $this->verifications()
            ->where('type', $type)
            ->whereNotNull('verified_at')
            ->exists();
    }

    public function getFollowersCount(): int
    {
        return $this->followers()->count();
    }

    public function getFollowingCount(): int
    {
        return $this->following()->count();
    }
}
