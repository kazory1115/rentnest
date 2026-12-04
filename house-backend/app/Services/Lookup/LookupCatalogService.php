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
use Illuminate\Database\Eloquent\Collection;

class LookupCatalogService
{
    /**
     * @return array<string, Collection|array<int, string>>
     */
    public function attributes(): array
    {
        return [
            'amenities' => Amenity::query()->get(['id', 'name']),
            'features' => Feature::query()->get(['id', 'name']),
            'furniture' => Furniture::query()->get(['id', 'name']),
            'living_conveniences' => LivingConvenience::query()->get(['id', 'name']),
            'transportation_options' => TransportationOption::query()->get(['id', 'name']),
            'property_types' => PropertyType::query()->get(['id', 'name']),
            'property_categories' => PropertyCategory::query()->get(['id', 'name', 'slug']),
            'lease_types' => ['short', 'long'],
            'gender_requirements' => ['any', 'male', 'female'],
            'identity_requirements' => IdentityRequirement::query()->get(['id', 'name']),
        ];
    }

    public function propertyCategories(): Collection
    {
        return PropertyCategory::query()->get();
    }
}
