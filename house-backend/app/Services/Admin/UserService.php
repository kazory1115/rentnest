<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Repositories\Contracts\PropertyImageRepository;
use App\Repositories\Contracts\UserRepository;
use App\Services\Property\PropertyImageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PropertyImageRepository $images,
        private readonly PropertyImageService $propertyImageService,
    ) {}

    /**
     * @return Collection<int, User>
     */
    public function all(): Collection
    {
        return $this->users->all();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User
    {
        return $this->users->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User
    {
        if (($attributes['password'] ?? null) === null) {
            unset($attributes['password']);
        }

        return $this->users->update($user, $attributes);
    }

    public function delete(User $user): void
    {
        $imagePaths = DB::transaction(function () use ($user): array {
            $lockedUser = $this->users->lock($user);
            $paths = $this->images->storedPathsForUser($lockedUser);
            $queuedPaths = $this->propertyImageService->queueStoredValuesForDeletion($paths);

            $this->users->revokeTokens($lockedUser);
            $this->users->delete($lockedUser);

            return $queuedPaths;
        });

        $this->propertyImageService->deleteRelativePaths($imagePaths);
    }
}
