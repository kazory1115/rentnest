<?php

namespace App\Http\Requests\Property;

use App\Models\Property;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class PropertyRequest extends FormRequest
{
    /**
     * Only authenticated users that own the property (or administrators) may
     * mutate it. The service layer repeats this guard so non-HTTP callers are
     * protected as well.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $property = $this->route('property');

        if (! $property instanceof Property) {
            return true;
        }

        return $user->isAdmin() || $user->getKey() === $property->user_id;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function propertyRules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:property_categories,id'],
            'type_id' => ['required', 'integer', 'exists:property_types,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'address' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:255'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
            'price' => ['required', 'integer', 'min:0'],
            'size' => ['required', 'numeric', 'min:0'],
            'bedrooms' => ['required', 'integer', 'min:0'],
            'bathrooms' => ['required', 'integer', 'min:0'],
            'construction_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'floor' => ['nullable', 'integer'],
            'total_floors' => ['nullable', 'integer', 'min:1'],
            'lease_type' => ['nullable', 'string', 'in:short,long'],
            'move_in_date' => ['nullable', 'date'],
            'gender_requirement' => ['nullable', 'string', 'in:any,male,female'],
            'price_per_ping' => ['nullable', 'numeric', 'min:0'],
            'monthly_rent' => ['nullable', 'integer', 'min:0'],
            'business_type' => ['nullable', 'string', 'max:255'],
            'included_equipment' => ['nullable', 'string'],
            'reason_for_transfer' => ['nullable', 'string', 'max:255'],
            'feature_ids' => ['sometimes', 'array'],
            'feature_ids.*' => ['integer', 'distinct', 'exists:features,id'],
            'furniture_ids' => ['sometimes', 'array'],
            'furniture_ids.*' => ['integer', 'distinct', 'exists:furniture,id'],
            'amenity_ids' => ['sometimes', 'array'],
            'amenity_ids.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'living_convenience_ids' => ['sometimes', 'array'],
            'living_convenience_ids.*' => ['integer', 'distinct', 'exists:living_conveniences,id'],
            'transportation_option_ids' => ['sometimes', 'array'],
            'transportation_option_ids.*' => ['integer', 'distinct', 'exists:transportation_options,id'],
            'identity_requirement_ids' => ['sometimes', 'array'],
            'identity_requirement_ids.*' => ['integer', 'distinct', 'exists:identity_requirements,id'],
        ];
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function optionalImageRules(): array
    {
        return [
            'images' => ['sometimes', 'array', 'max:5'],
            'images.*' => $this->imageFileRules(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function imageFileRules(): array
    {
        return [
            'file',
            'mimetypes:image/jpeg,image/png,image/gif,image/bmp,image/x-ms-bmp,image/webp,image/heic,image/heif,image/heic-sequence,image/heif-sequence,image/tiff,image/x-tiff',
            'extensions:jpeg,jpg,png,gif,bmp,webp,heic,heif,tif,tiff',
            'max:5120',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->filled('floor') && $this->filled('total_floors')
                    && $this->integer('floor') > $this->integer('total_floors')) {
                    $validator->errors()->add('floor', '所在樓層不可高於總樓層。');
                }
            },
        ];
    }
}
