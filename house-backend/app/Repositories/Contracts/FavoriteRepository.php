<?php

namespace App\Repositories\Contracts;

use App\Models\Property;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface FavoriteRepository
{
    public function add(User $user, Property $property): void;

    public function remove(User $user, Property $property): void;

    public function paginateForUser(User $user, int $perPage): LengthAwarePaginator;

    /** @return list<int> */
    public function idsForUser(User $user): array;
}
