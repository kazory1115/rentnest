<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\LookupNameRequest;
use App\Models\Amenity;
use Illuminate\Http\JsonResponse;

class AmenityController extends LookupController
{
    protected const MODEL_CLASS = Amenity::class;

    protected const RESOURCE_KEY = 'amenity';

    protected const CREATED_MESSAGE = 'Amenity created successfully';

    protected const UPDATED_MESSAGE = 'Amenity updated successfully';

    protected const DELETED_MESSAGE = '設備刪除成功';

    public function show(Amenity $amenity): JsonResponse
    {
        return $this->showLookup($amenity);
    }

    public function update(LookupNameRequest $request, Amenity $amenity): JsonResponse
    {
        return $this->updateLookup($request, $amenity);
    }

    public function destroy(Amenity $amenity): JsonResponse
    {
        return $this->destroyLookup($amenity);
    }
}
