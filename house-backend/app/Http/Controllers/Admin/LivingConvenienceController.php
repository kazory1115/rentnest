<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\LookupNameRequest;
use App\Models\LivingConvenience;
use Illuminate\Http\JsonResponse;

class LivingConvenienceController extends LookupController
{
    protected const MODEL_CLASS = LivingConvenience::class;

    protected const RESOURCE_KEY = 'living_convenience';

    protected const CREATED_MESSAGE = 'Living convenience created successfully';

    protected const UPDATED_MESSAGE = 'Living convenience updated successfully';

    protected const DELETED_MESSAGE = '生活機能刪除成功';

    public function show(LivingConvenience $livingConvenience): JsonResponse
    {
        return $this->showLookup($livingConvenience);
    }

    public function update(LookupNameRequest $request, LivingConvenience $livingConvenience): JsonResponse
    {
        return $this->updateLookup($request, $livingConvenience);
    }

    public function destroy(LivingConvenience $livingConvenience): JsonResponse
    {
        return $this->destroyLookup($livingConvenience);
    }
}
