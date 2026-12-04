<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Services\Property\PropertyImageService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(private readonly PropertyImageService $propertyImageService) {}

    /**
     * @return Collection<int, User>
     */
    public function all(): Collection
    {
        return User::query()->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(User $user, array $attributes): User
    {
        if (($attributes['password'] ?? null) === null) {
            unset($attributes['password']);
        }

        $user->update($attributes);

        return $user->fresh();
    }

    public function delete(User $user): void
    {
        $imagePaths = DB::transaction(function () use ($user): array {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $properties = $lockedUser->properties()
                ->with('images:id,property_id,image_path')
                ->get(['id']);

            $paths = $properties
                ->flatMap(fn ($property) => $property->images->pluck('image_path'))
                ->values()
                ->all();
            $queuedPaths = $this->propertyImageService->queueStoredValuesForDeletion($paths);

            $lockedUser->tokens()->delete();
            $lockedUser->delete();

            return $queuedPaths;
        });

        $this->propertyImageService->deleteRelativePaths($imagePaths);
    }
}
