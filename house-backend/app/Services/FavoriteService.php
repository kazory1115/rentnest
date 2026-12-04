<?php

namespace App\Services;

use App\Models\Property;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FavoriteService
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

    public function forUser(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return $user->favoriteProperties()
            ->with(['images', 'category'])
            ->paginate($perPage);
    }
}
