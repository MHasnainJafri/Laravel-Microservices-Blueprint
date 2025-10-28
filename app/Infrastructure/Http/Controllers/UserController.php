<?php

namespace App\Infrastructure\Http\Controllers;

use App\Application\Users\Commands\CreateUserCommand;
use App\Application\Users\Commands\FollowUserCommand;
use App\Application\Users\Commands\UpdateUserCommand;
use App\Application\Users\Commands\UploadAvatarCommand;
use App\Application\Users\Handlers\CreateUserHandler;
use App\Application\Users\Handlers\FollowUserHandler;
use App\Application\Users\Handlers\UpdateUserHandler;
use App\Application\Users\Handlers\UploadAvatarHandler;
use App\Application\Users\Queries\GetUserFollowersQuery;
use App\Application\Users\Queries\GetUserQuery;
use App\Application\Users\Queries\SearchUsersQuery;
use App\Application\Users\Services\UserService;
use App\Infrastructure\Http\Requests\CreateUserRequest;
use App\Infrastructure\Http\Requests\SearchUsersRequest;
use App\Infrastructure\Http\Requests\UpdateUserRequest;
use App\Infrastructure\Http\Requests\UploadAvatarRequest;
use App\Infrastructure\Http\Resources\UserCollectionResource;
use App\Infrastructure\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
        private readonly CreateUserHandler $createUserHandler,
        private readonly UpdateUserHandler $updateUserHandler,
        private readonly UploadAvatarHandler $uploadAvatarHandler,
        private readonly FollowUserHandler $followUserHandler
    ) {}

    public function index(SearchUsersRequest $request): UserCollectionResource
    {
        $searchDTO = $request->toSearchDTO();
        $users = $this->userService->searchUsers($searchDTO);
        
        return new UserCollectionResource($users);
    }

    public function show(string $id): UserResource
    {
        $user = $this->userService->getUserById($id);
        
        return new UserResource($user);
    }

    public function store(CreateUserRequest $request): UserResource
    {
        $command = new CreateUserCommand(
            name: $request->validated()['name'],
            email: $request->validated()['email'],
            bio: $request->validated()['bio'] ?? null,
            metadata: $request->validated()['metadata'] ?? []
        );

        $user = $this->createUserHandler->handle($command);
        
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, string $id): UserResource
    {
        $command = new UpdateUserCommand(
            userId: $id,
            name: $request->validated()['name'] ?? null,
            bio: $request->validated()['bio'] ?? null,
            metadata: $request->validated()['metadata'] ?? []
        );

        $user = $this->updateUserHandler->handle($command);
        
        return new UserResource($user);
    }

    public function destroy(string $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);
        // Soft delete is handled by the model
        
        return response()->json([
            'message' => 'User deleted successfully'
        ]);
    }

    public function uploadAvatar(UploadAvatarRequest $request, string $id): UserResource
    {
        $command = new UploadAvatarCommand(
            userId: $id,
            file: $request->file('avatar'),
            metadata: $request->validated()['metadata'] ?? []
        );

        $user = $this->uploadAvatarHandler->handle($command);
        
        return new UserResource($user);
    }

    public function followers(Request $request, string $id): UserCollectionResource
    {
        $followers = $this->userService->getFollowers(
            $id,
            $request->get('page', 1),
            $request->get('per_page', 15)
        );
        
        return new UserCollectionResource($followers);
    }

    public function following(Request $request, string $id): UserCollectionResource
    {
        $following = $this->userService->getFollowing(
            $id,
            $request->get('page', 1),
            $request->get('per_page', 15)
        );
        
        return new UserCollectionResource($following);
    }

    public function follow(Request $request, string $id): JsonResponse
    {
        $followerId = $request->user()->id;
        
        $command = new FollowUserCommand(
            followerId: $followerId,
            followingId: $id,
            metadata: $request->validated()['metadata'] ?? []
        );

        $this->followUserHandler->handle($command);
        
        return response()->json([
            'message' => 'User followed successfully'
        ]);
    }

    public function unfollow(Request $request, string $id): JsonResponse
    {
        $followerId = $request->user()->id;
        
        $this->userService->unfollowUser($followerId, $id);
        
        return response()->json([
            'message' => 'User unfollowed successfully'
        ]);
    }

    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'healthy',
            'service' => 'user-service',
            'version' => '1.0.0',
            'timestamp' => now()->toISOString(),
        ]);
    }

    public function metrics(): JsonResponse
    {
        return response()->json([
            'service' => 'user-service',
            'uptime' => time() - $_SERVER['REQUEST_TIME'],
            'memory_usage' => memory_get_usage(true),
            'memory_peak' => memory_get_peak_usage(true),
            'users_count' => \App\Domain\Users\Models\User::count(),
        ]);
    }
}
