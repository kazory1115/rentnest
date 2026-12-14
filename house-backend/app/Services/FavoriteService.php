<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use App\Repositories\Contracts\FavoriteRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class FavoriteService
{
    public function __construct(private readonly FavoriteRepository $favorites) {}

    public function add(User $user, Property $property): void
    {
        $this->favorites->add($user, $property);
    }

    public function remove(User $user, Property $property): void
    {
        $this->favorites->remove($user, $property);
    }

    public function forUser(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return $this->favorites->paginateForUser($user, $perPage);
    }

    /** @return list<int> */
    public function idsForUser(User $user): array
    {
        return $this->favorites->idsForUser($user);
    }
}
