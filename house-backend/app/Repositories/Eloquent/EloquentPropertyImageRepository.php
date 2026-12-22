<?php

namespace App\Repositories\Eloquent;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use App\Repositories\Contracts\PropertyImageRepository;
use Illuminate\Database\Eloquent\Collection;

class EloquentPropertyImageRepository implements PropertyImageRepository
{
    public function countForPropertyWithLock(Property $property): int
    {
        // Lock the individual rows before counting, since aggregate queries cannot use FOR UPDATE on every driver.
        $lockedIds = $property->images()->lockForUpdate()->pluck('id');

        return $lockedIds->count();
    }

    public function lockForProperty(Property $property, array $ids): Collection
    {
        return $ids === []
            ? new Collection
            : $property->images()->whereKey($ids)->lockForUpdate()->get();
    }

    public function create(Property $property, array $attributes): PropertyImage
    {
        return $property->images()->create($attributes);
    }

    public function deleteMany(Collection $images): void
    {
        // Keep model events, including any registered cleanup listeners.
        $images->each->delete();
    }

    public function storedPathsForProperty(Property $property): array
    {
        return $property->images()->pluck('image_path')->all();
    }

    public function storedPathsForUser(User $user): array
    {
        return $user->properties()
            ->with('images:id,property_id,image_path')
            ->get(['id'])
            ->flatMap(fn (Property $property) => $property->images->pluck('image_path'))
            ->values()
            ->all();
    }
}
