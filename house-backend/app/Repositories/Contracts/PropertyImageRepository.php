<?php

namespace App\Repositories\Contracts;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

interface PropertyImageRepository
{
    public function countForPropertyWithLock(Property $property): int;

    /** @return Collection<int, PropertyImage> */
    public function lockForProperty(Property $property, array $ids): Collection;

    public function create(Property $property, array $attributes): PropertyImage;

    /** @param Collection<int, PropertyImage> $images */
    public function deleteMany(Collection $images): void;

    /** @return array<int, string> */
    public function storedPathsForProperty(Property $property): array;

    /** @return array<int, string> */
    public function storedPathsForUser(User $user): array;
}
