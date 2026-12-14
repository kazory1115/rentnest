<?php

namespace App\Repositories\Eloquent;

use App\Models\Property;
use App\Models\User;
use App\Repositories\Contracts\PropertyRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class EloquentPropertyRepository implements PropertyRepository
{
    /**
     * Contact fields are intentionally whitelisted. Public property APIs need
     * the landlord's contact data, but must not expose email, role or tokens.
     *
     * @var array<int, string>
     */
    private const DETAIL_RELATIONS = [
        'user:id,name,phone_number,line_id,introduction',
        'category',
        'type',
        'images',
        'features',
        'furniture',
        'amenities',
        'livingConveniences',
        'transportationOptions',
        'identityRequirements',
    ];

    /** @var array<string, string> */
    private const RELATION_FILTERS = [
        'amenities' => 'amenities',
        'furniture' => 'furniture',
        'features' => 'features',
        'living_conveniences' => 'livingConveniences',
        'transportation_options' => 'transportationOptions',
        'identity_requirement_ids' => 'identityRequirements',
    ];

    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = Property::query();
        if (($filters['view'] ?? null) === 'card') {
            $this->selectCardFields($query);
        } else {
            $query->with(self::DETAIL_RELATIONS);
        }

        $this->applyFilters($query, $filters);

        return $query
            ->latest()
            ->paginate((int) ($filters['limit'] ?? 12))
            ->withQueryString();
    }

    public function paginateForUser(User $user, int $perPage = 10): LengthAwarePaginator
    {
        return Property::query()
            ->with(self::DETAIL_RELATIONS)
            ->whereBelongsTo($user)
            ->latest()
            ->paginate(max(1, min($perPage, 100)))
            ->withQueryString();
    }

    public function loadDetails(Property $property): Property
    {
        return $property->load(self::DETAIL_RELATIONS);
    }

    public function loadAfterWrite(Property $property): Property
    {
        return $property->load([
            'images',
            'features',
            'furniture',
            'amenities',
            'livingConveniences',
            'transportationOptions',
            'identityRequirements',
            'type',
        ]);
    }

    public function popular(int $limit = 6, bool $cardView = false): Collection
    {
        $query = Property::query();
        if ($cardView) {
            $this->selectCardFields($query);
        } else {
            $query->with([
                'user:id,name,phone_number,line_id,introduction',
                'category',
                'images',
                'type',
            ]);
        }

        return $query->orderByDesc('view_count')
            ->limit(max(1, min($limit, 50)))
            ->get();
    }

    private function selectCardFields(Builder $query): void
    {
        $query->select([
            'id', 'title', 'city', 'district', 'bedrooms', 'bathrooms', 'size',
            'price', 'view_count', 'created_at', 'category_id',
        ])->with([
            'category:id,name,slug',
            'images' => fn ($images) => $images->select(['property_id', 'image_path'])
                ->orderBy('id')
                ->limit(1),
        ]);
    }

    public function create(User $owner, array $attributes): Property
    {
        return $owner->properties()->create($attributes);
    }

    public function lock(Property $property): Property
    {
        return Property::query()->lockForUpdate()->findOrFail($property->getKey());
    }

    public function update(Property $property, array $attributes): void
    {
        $property->update($attributes);
    }

    public function delete(Property $property): void
    {
        $property->delete();
    }

    public function incrementViews(Property $property): int
    {
        $property->increment('view_count');

        return (int) $property->refresh()->view_count;
    }

    public function syncRelation(Property $property, string $relation, array $ids): void
    {
        $property->{$relation}()->sync($ids);
    }

    public function detachRelation(Property $property, string $relation): void
    {
        $property->{$relation}()->detach();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function (Builder $nested) use ($keyword): void {
                $nested->where('title', 'like', "%{$keyword}%")
                    ->orWhere('address', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        foreach (['cities' => 'city', 'districts' => 'district'] as $key => $column) {
            if (! empty($filters[$key])) {
                $values = $filters[$key];
                if ($column === 'city') {
                    // Locations in the form use 臺 while existing listings may use 台.
                    foreach ($filters[$key] as $city) {
                        $values[] = strtr($city, ['臺' => '台', '台' => '臺']);
                    }
                }
                $query->whereIn($column, array_unique($values));
            }
        }

        foreach (['type_id', 'category_id', 'lease_type', 'gender_requirement'] as $column) {
            if (array_key_exists($column, $filters) && $filters[$column] !== null) {
                $query->where($column, $filters[$column]);
            }
        }

        if (isset($filters['price_range'])) {
            $query->whereBetween('price', $filters['price_range']);
        }

        foreach (['bedrooms', 'bathrooms'] as $column) {
            if (array_key_exists($column, $filters) && $filters[$column] !== null) {
                $query->where($column, '>=', $filters[$column]);
            }
        }

        foreach (
            [
                'construction_year_min' => ['construction_year', '>='],
                'construction_year_max' => ['construction_year', '<='],
                'floor_min' => ['floor', '>='],
                'floor_max' => ['floor', '<='],
            ] as $key => [$column, $operator]
        ) {
            if (array_key_exists($key, $filters) && $filters[$key] !== null) {
                $query->where($column, $operator, $filters[$key]);
            }
        }

        if (! empty($filters['move_in_date'])) {
            $query->whereDate('move_in_date', '<=', $filters['move_in_date']);
        }

        if (! empty($filters['area_range'])) {
            [$minimum, $maximum] = explode('-', $filters['area_range'], 2);

            if ($minimum !== '') {
                $query->where('size', '>=', $minimum);
            }

            if ($maximum !== '') {
                $query->where('size', '<=', $maximum);
            }
        }

        foreach (self::RELATION_FILTERS as $key => $relation) {
            $ids = $filters[$key] ?? [];

            if ($ids === []) {
                continue;
            }

            $query->whereHas($relation, function (Builder $relationQuery) use ($ids): void {
                $table = $relationQuery->getModel()->getTable();
                $relationQuery->whereIn("{$table}.id", $ids);
            });
        }
    }
}
