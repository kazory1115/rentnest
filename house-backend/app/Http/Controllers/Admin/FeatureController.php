<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\LookupNameRequest;
use App\Models\Feature;
use Illuminate\Http\JsonResponse;

class FeatureController extends LookupController
{
    protected const MODEL_CLASS = Feature::class;

    protected const RESOURCE_KEY = 'feature';

    protected const CREATED_MESSAGE = 'Feature created successfully';

    protected const UPDATED_MESSAGE = 'Feature updated successfully';

    protected const DELETED_MESSAGE = '特色刪除成功';

    public function show(Feature $feature): JsonResponse
    {
        return $this->showLookup($feature);
    }

    public function update(LookupNameRequest $request, Feature $feature): JsonResponse
    {
        return $this->updateLookup($request, $feature);
    }

    public function destroy(Feature $feature): JsonResponse
    {
        return $this->destroyLookup($feature);
    }
}
