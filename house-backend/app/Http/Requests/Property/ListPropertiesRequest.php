<?php

namespace App\Http\Requests\Property;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ListPropertiesRequest extends FormRequest
{
    private const ARRAY_FILTERS = [
        'cities',
        'districts',
        'amenities',
        'furniture',
        'features',
        'living_conveniences',
        'transportation_options',
        'identity_requirement_ids',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (self::ARRAY_FILTERS as $key) {
            $value = $this->input($key);

            if (is_string($value)) {
                $normalized[$key] = array_values(array_filter(
                    array_map('trim', explode(',', $value)),
                    static fn (string $item): bool => $item !== '',
                ));
            }
        }

        if (! $this->has('cities') && $this->filled('city')) {
            $normalized['cities'] = [$this->input('city')];
        }

        if (! $this->has('districts') && $this->filled('district')) {
            $normalized['districts'] = [$this->input('district')];
        }

        if (! $this->has('price_range') && ($this->filled('min_price') || $this->filled('max_price'))) {
            $normalized['price_range'] = [
                $this->input('min_price', 0),
                $this->input('max_price', PHP_INT_MAX),
            ];
        } elseif (is_string($this->input('price_range'))) {
            $normalized['price_range'] = array_map('trim', explode(',', $this->input('price_range')));
        }

        $this->merge($normalized);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'keyword' => ['nullable', 'string', 'max:100'],
            'cities' => ['sometimes', 'array', 'max:25'],
            'cities.*' => ['string', 'distinct', 'max:100'],
            'districts' => ['sometimes', 'array', 'max:100'],
            'districts.*' => ['string', 'distinct', 'max:100'],
            'type_id' => ['nullable', 'integer', 'exists:property_types,id'],
            'category_id' => ['nullable', 'integer', 'exists:property_categories,id'],
            'price_range' => ['sometimes', 'array', 'size:2'],
            'price_range.0' => ['numeric', 'min:0'],
            'price_range.1' => ['numeric', 'gte:price_range.0'],
            'bedrooms' => ['nullable', 'integer', 'min:0'],
            'bathrooms' => ['nullable', 'integer', 'min:0'],
            'construction_year_min' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'construction_year_max' => ['nullable', 'integer', 'between:1900,'.now()->year, 'gte:construction_year_min'],
            'floor_min' => ['nullable', 'integer'],
            'floor_max' => ['nullable', 'integer', 'gte:floor_min'],
            'lease_type' => ['nullable', 'string', 'in:short,long'],
            'move_in_date' => ['nullable', 'date'],
            'gender_requirement' => ['nullable', 'string', 'in:any,male,female'],
            'area_range' => ['nullable', 'string', 'max:50', 'regex:/^(?:\d+(?:\.\d+)?)?-(?:\d+(?:\.\d+)?)?$/'],
            'amenities' => ['sometimes', 'array', 'max:100'],
            'amenities.*' => ['integer', 'distinct', 'exists:amenities,id'],
            'furniture' => ['sometimes', 'array', 'max:100'],
            'furniture.*' => ['integer', 'distinct', 'exists:furniture,id'],
            'features' => ['sometimes', 'array', 'max:100'],
            'features.*' => ['integer', 'distinct', 'exists:features,id'],
            'living_conveniences' => ['sometimes', 'array', 'max:100'],
            'living_conveniences.*' => ['integer', 'distinct', 'exists:living_conveniences,id'],
            'transportation_options' => ['sometimes', 'array', 'max:100'],
            'transportation_options.*' => ['integer', 'distinct', 'exists:transportation_options,id'],
            'identity_requirement_ids' => ['sometimes', 'array', 'max:100'],
            'identity_requirement_ids.*' => ['integer', 'distinct', 'exists:identity_requirements,id'],
            'limit' => ['nullable', 'integer', 'between:1,100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $range = $this->input('area_range');

                if (! is_string($range) || ! str_contains($range, '-')) {
                    return;
                }

                [$minimum, $maximum] = explode('-', $range, 2);

                if ($minimum === '' && $maximum === '') {
                    $validator->errors()->add('area_range', '坪數範圍至少需要一個界線。');
                } elseif ($minimum !== '' && $maximum !== '' && (float) $minimum > (float) $maximum) {
                    $validator->errors()->add('area_range', '坪數範圍的最小值不可大於最大值。');
                }
            },
        ];
    }
}
