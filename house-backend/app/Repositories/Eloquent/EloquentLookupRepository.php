<?php

namespace App\Repositories\Eloquent;

use App\Repositories\Contracts\LookupRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class EloquentLookupRepository implements LookupRepository
{
    public function all(string $modelClass, array $columns = ['*']): Collection
    {
        return $modelClass::query()->get($columns);
    }

    public function create(string $modelClass, array $attributes): Model
    {
        return $modelClass::query()->create($attributes);
    }

    public function update(Model $lookup, array $attributes): Model
    {
        $lookup->update($attributes);

        return $lookup;
    }

    public function delete(Model $lookup): void
    {
        $lookup->delete();
    }
}
