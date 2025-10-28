<?php

namespace App\Application\Users\Handlers;

use App\Application\Users\Commands\UploadAvatarCommand;
use App\Application\Users\Contracts\UserRepositoryInterface;
use App\Application\Users\DTOs\UserDTO;
use App\Application\Users\Services\AvatarService;
use App\Domain\Users\Events\AvatarUploaded;
use App\Domain\Users\Exceptions\UserNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class UploadAvatarHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository,
        private readonly AvatarService $avatarService
    ) {}

    public function handle(UploadAvatarCommand $command): UserDTO
    {
        $user = $this->userRepository->findById($command->userId);
        
        if (!$user) {
            throw new UserNotFoundException($command->userId);
        }

        Log::info('Uploading avatar', [
            'user_id' => $command->userId,
        ]);

        if (!($command->file instanceof UploadedFile)) {
            throw new \InvalidArgumentException('Invalid file provided');
        }

        $avatar = $this->avatarService->uploadAvatar($command->userId, $command->file);

        $user = $this->userRepository->update($user, [
            'avatar' => $avatar,
        ]);

        // Dispatch domain event
        Event::dispatch(new AvatarUploaded(
            userId: $user->id,
            avatarUrl: $avatar->url,
            thumbnailUrl: $avatar->thumbnailUrl,
            metadata: $command->metadata
        ));

        // Log activity
        $user->logActivity(
            'avatar_uploaded',
            'Avatar uploaded successfully',
            ['avatar_url' => $avatar->url]
        );

        Log::info('Avatar uploaded successfully', [
            'user_id' => $user->id,
            'avatar_url' => $avatar->url,
        ]);

        return UserDTO::fromModel($user);
    }
}
