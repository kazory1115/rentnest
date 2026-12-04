<?php

namespace App\Services\Lookup;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class LookupCrudService
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    public function all(string $modelClass): Collection
    {
        return $modelClass::query()->get();
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array{name: string}  $attributes
     */
    public function create(string $modelClass, array $attributes): Model
    {
        return $modelClass::query()->create($this->onlyAllowedAttributes($attributes));
    }

    /**
     * @param  array{name: string}  $attributes
     */
    public function update(Model $lookup, array $attributes): Model
    {
        $lookup->update($this->onlyAllowedAttributes($attributes));

        return $lookup;
    }

    public function delete(Model $lookup): void
    {
        $lookup->delete();
    }

    /**
     * Keep the service boundary safe even when it is called outside an HTTP request.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{name: string}
     */
    private function onlyAllowedAttributes(array $attributes): array
    {
        return ['name' => $attributes['name']];
    }
}
