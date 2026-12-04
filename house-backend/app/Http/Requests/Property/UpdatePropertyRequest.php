<?php

namespace App\Http\Requests\Property;

use App\Models\Property;
use Illuminate\Validation\Rule;

class UpdatePropertyRequest extends PropertyRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $property = $this->route('property');
        $propertyId = $property instanceof Property ? $property->getKey() : $property;

        return array_merge($this->propertyRules(), $this->optionalImageRules(), [
            'delete_images' => ['sometimes', 'array'],
            'delete_images.*' => [
                'integer',
                'distinct',
                Rule::exists('property_images', 'id')
                    ->where(fn ($query) => $query->where('property_id', $propertyId)),
            ],
        ]);
    }
}
