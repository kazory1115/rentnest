<?php

namespace App\Services\Property;

use App\Models\Property;
use App\Models\User;
use App\Repositories\Contracts\PropertyRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class PropertyQueryService
{
    public function __construct(private readonly PropertyRepository $properties) {}

    public function paginate(array $filters): LengthAwarePaginator
    {
        return $this->properties->paginate($filters);
    }

    public function paginateForUser(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return $this->properties->paginateForUser($user, $perPage);
    }

    public function loadDetails(Property $property): Property
    {
        return $this->properties->loadDetails($property);
    }

    public function loadAfterWrite(Property $property): Property
    {
        return $this->properties->loadAfterWrite($property);
    }

    public function popular(int $limit = 6, bool $cardView = false): Collection
    {
        return $this->properties->popular($limit, $cardView);
    }
}
