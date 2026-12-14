<?php

namespace App\Http\Resources;

use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Property */
class PropertyDetailResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Preserve the unwrapped detail DTO and restrict even an already-loaded owner.
        $details = $this->resource->toArray();
        if (isset($details['user'])) {
            $details['user'] = array_intersect_key($details['user'], array_flip([
                'id', 'name', 'phone_number', 'line_id', 'introduction',
            ]));
        }

        return $details;
    }
}
