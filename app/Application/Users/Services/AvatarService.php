<?php

namespace App\Application\Users\Services;

use App\Domain\Users\Exceptions\InvalidAvatarException;
use App\Domain\Users\ValueObjects\Avatar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class AvatarService
{
    private const AVATAR_SIZES = [
        'thumbnail' => [150, 150],
        'medium' => [300, 300],
        'original' => [800, 800],
    ];

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    private const MAX_FILE_SIZE = 5 * 1024 * 1024; // 5MB

    public function __construct(
        private readonly ImageManager $imageManager = new ImageManager(new Driver())
    ) {}

    public function uploadAvatar(string $userId, UploadedFile $file): Avatar
    {
        $this->validateFile($file);

        $originalPath = $this->storeOriginal($userId, $file);
        $thumbnailPath = $this->createThumbnail($userId, $file);

        return new Avatar(
            url: Storage::url($thumbnailPath),
            thumbnailUrl: Storage::url($thumbnailPath),
            originalUrl: Storage::url($originalPath)
        );
    }

    private function validateFile(UploadedFile $file): void
    {
        if (!$file->isValid()) {
            throw new InvalidAvatarException('Invalid file upload');
        }

        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new InvalidAvatarException('File size exceeds maximum allowed size');
        }

        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
            throw new InvalidAvatarException('File type not allowed');
        }

        // Validate image
        try {
            $this->imageManager->read($file->getPathname());
        } catch (\Exception $e) {
            throw new InvalidAvatarException('Invalid image file');
        }
    }

    private function storeOriginal(string $userId, UploadedFile $file): string
    {
        $filename = "avatars/{$userId}/original_" . time() . '.' . $file->getClientOriginalExtension();
        
        return Storage::putFileAs('public', $file, $filename);
    }

    private function createThumbnail(string $userId, UploadedFile $file): string
    {
        $image = $this->imageManager->read($file->getPathname());
        
        // Resize to thumbnail size
        $image->resize(self::AVATAR_SIZES['thumbnail'][0], self::AVATAR_SIZES['thumbnail'][1]);
        
        // Crop to square
        $image->cover(self::AVATAR_SIZES['thumbnail'][0], self::AVATAR_SIZES['thumbnail'][1]);
        
        $filename = "avatars/{$userId}/thumbnail_" . time() . '.jpg';
        $path = storage_path('app/public/' . $filename);
        
        $image->toJpeg(90)->save($path);
        
        return $filename;
    }

    public function deleteAvatar(string $userId): void
    {
        $avatarDir = "avatars/{$userId}";
        
        if (Storage::exists("public/{$avatarDir}")) {
            Storage::deleteDirectory("public/{$avatarDir}");
        }
    }

    public function getDefaultAvatar(): Avatar
    {
        return new Avatar(
            url: '/images/default-avatar.png',
            thumbnailUrl: '/images/default-avatar-thumb.png'
        );
    }
}
