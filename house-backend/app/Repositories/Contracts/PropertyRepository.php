<?php

namespace App\Repositories\Contracts;

use App\Models\Property;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface PropertyRepository
{
    public function paginate(array $filters): LengthAwarePaginator;

    public function paginateForUser(User $user, int $perPage = 10): LengthAwarePaginator;

    public function loadDetails(Property $property): Property;

    public function loadAfterWrite(Property $property): Property;

    /** @return Collection<int, Property> */
    public function popular(int $limit = 6, bool $cardView = false): Collection;

    public function create(User $owner, array $attributes): Property;

    /** Must be called inside the service's transaction. */
    public function lock(Property $property): Property;

    public function update(Property $property, array $attributes): void;

    public function delete(Property $property): void;

    public function incrementViews(Property $property): int;

    public function syncRelation(Property $property, string $relation, array $ids): void;

    public function detachRelation(Property $property, string $relation): void;
}
