<?php

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface LookupRepository
{
    /** @param class-string<Model> $modelClass */
    public function all(string $modelClass, array $columns = ['*']): Collection;

    /** @param class-string<Model> $modelClass */
    public function create(string $modelClass, array $attributes): Model;

    public function update(Model $lookup, array $attributes): Model;

    public function delete(Model $lookup): void;
}
