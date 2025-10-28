<?php

namespace App\Domain\Users\Enums;

enum ActivityType: string
{
    case PROFILE_UPDATED = 'profile_updated';
    case AVATAR_UPLOADED = 'avatar_uploaded';
    case FOLLOWED_USER = 'followed_user';
    case UNFOLLOWED_USER = 'unfollowed_user';
    case VERIFICATION_COMPLETED = 'verification_completed';
    case PREFERENCES_UPDATED = 'preferences_updated';
    case LOGIN = 'login';
    case LOGOUT = 'logout';

    public function label(): string
    {
        return match ($this) {
            self::PROFILE_UPDATED => 'Profile Updated',
            self::AVATAR_UPLOADED => 'Avatar Uploaded',
            self::FOLLOWED_USER => 'Followed User',
            self::UNFOLLOWED_USER => 'Unfollowed User',
            self::VERIFICATION_COMPLETED => 'Verification Completed',
            self::PREFERENCES_UPDATED => 'Preferences Updated',
            self::LOGIN => 'Login',
            self::LOGOUT => 'Logout',
        };
    }

    public function isPublic(): bool
    {
        return match ($this) {
            self::PROFILE_UPDATED, self::AVATAR_UPLOADED, self::FOLLOWED_USER, 
            self::UNFOLLOWED_USER, self::VERIFICATION_COMPLETED => true,
            self::PREFERENCES_UPDATED, self::LOGIN, self::LOGOUT => false,
        };
    }
}
