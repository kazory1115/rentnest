<?php

namespace App\Services\Lookup;

use App\Repositories\Contracts\LookupRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class LookupCrudService
{
    public function __construct(private readonly LookupRepository $lookups) {}

    /**
     * @param  class-string<Model>  $modelClass
     */
    public function all(string $modelClass): Collection
    {
        return $this->lookups->all($modelClass);
    }

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array{name: string}  $attributes
     */
    public function create(string $modelClass, array $attributes): Model
    {
        return $this->lookups->create($modelClass, $this->onlyAllowedAttributes($attributes));
    }

    /**
     * @param  array{name: string}  $attributes
     */
    public function update(Model $lookup, array $attributes): Model
    {
        return $this->lookups->update($lookup, $this->onlyAllowedAttributes($attributes));
    }

    public function delete(Model $lookup): void
    {
        $this->lookups->delete($lookup);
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
