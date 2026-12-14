<?php

namespace App\Repositories\Eloquent;

use App\Models\Property;
use App\Models\User;
use App\Repositories\Contracts\FavoriteRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class EloquentFavoriteRepository implements FavoriteRepository
{
    public function add(User $user, Property $property): void
    {
        $timestamp = now();

        DB::table('user_property_favorites')->insertOrIgnore([
            'user_id' => $user->getKey(),
            'property_id' => $property->getKey(),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ]);
    }

    public function remove(User $user, Property $property): void
    {
        $user->favoriteProperties()->detach($property->getKey());
    }

    public function paginateForUser(User $user, int $perPage): LengthAwarePaginator
    {
        return $user->favoriteProperties()
            ->with(['images', 'category'])
            ->orderBy('properties.id')
            ->paginate($perPage);
    }

    /** @return list<int> */
    public function idsForUser(User $user): array
    {
        return $user->favoriteProperties()
            ->orderBy('properties.id')
            ->pluck('properties.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }
}
