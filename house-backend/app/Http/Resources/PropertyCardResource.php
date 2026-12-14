<?php

namespace App\Http\Resources;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $category = $this->resource->getRelation('category');
        $firstImage = $this->resource->getRelation('images')->first();

        return [
            'id' => $this->id,
            'title' => $this->title,
            'city' => $this->city,
            'district' => $this->district,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'size' => $this->size,
            'price' => $this->price,
            'view_count' => $this->view_count,
            'is_newly_listed' => $this->is_newly_listed,
            'category' => $category?->only(['id', 'name', 'slug']),
            'images' => $firstImage ? [['image_path' => $firstImage->image_path]] : [],
        ];
    }
}
