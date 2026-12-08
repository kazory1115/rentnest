<?php

namespace App\Services\Property;

use App\Models\Property;
use App\Repositories\Contracts\PropertyRepository;

class PropertyRelationshipService
{
    public function __construct(private readonly PropertyRepository $properties) {}

    /** @var array<string, string> */
    private const RELATION_KEYS = [
        'feature_ids' => 'features',
        'furniture_ids' => 'furniture',
        'amenity_ids' => 'amenities',
        'living_convenience_ids' => 'livingConveniences',
        'transportation_option_ids' => 'transportationOptions',
        'identity_requirement_ids' => 'identityRequirements',
    ];

    /**
     * Synchronize all submitted relationships. Updates retain the historical
     * full-form behavior: a missing key means the corresponding selection was
     * cleared by the multipart frontend.
     */
    public function sync(Property $property, array $data, bool $clearMissing = false): void
    {
        foreach (self::RELATION_KEYS as $requestKey => $relation) {
            if (array_key_exists($requestKey, $data)) {
                $this->properties->syncRelation($property, $relation, $data[$requestKey] ?? []);
            } elseif ($clearMissing) {
                $this->properties->detachRelation($property, $relation);
            }
        }
    }
}
