<?php

namespace App\Services\Lookup;

use App\Models\Amenity;
use App\Models\Feature;
use App\Models\Furniture;
use App\Models\IdentityRequirement;
use App\Models\LivingConvenience;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\TransportationOption;
use App\Repositories\Contracts\LookupRepository;
use Illuminate\Database\Eloquent\Collection;

class LookupCatalogService
{
    public function __construct(private readonly LookupRepository $lookups) {}

    /**
     * @return array<string, Collection|array<int, string>>
     */
    public function attributes(): array
    {
        return [
            'amenities' => $this->lookups->all(Amenity::class, ['id', 'name']),
            'features' => $this->lookups->all(Feature::class, ['id', 'name']),
            'furniture' => $this->lookups->all(Furniture::class, ['id', 'name']),
            'living_conveniences' => $this->lookups->all(LivingConvenience::class, ['id', 'name']),
            'transportation_options' => $this->lookups->all(TransportationOption::class, ['id', 'name']),
            'property_types' => $this->lookups->all(PropertyType::class, ['id', 'name']),
            'property_categories' => $this->lookups->all(PropertyCategory::class, ['id', 'name', 'slug']),
            'lease_types' => ['short', 'long'],
            'gender_requirements' => ['any', 'male', 'female'],
            'identity_requirements' => $this->lookups->all(IdentityRequirement::class, ['id', 'name']),
        ];
    }

    public function propertyCategories(): Collection
    {
        return $this->lookups->all(PropertyCategory::class);
    }
}
