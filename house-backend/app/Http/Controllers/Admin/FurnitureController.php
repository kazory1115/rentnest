<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\LookupNameRequest;
use App\Models\Furniture;
use Illuminate\Http\JsonResponse;

class FurnitureController extends LookupController
{
    protected const MODEL_CLASS = Furniture::class;

    protected const RESOURCE_KEY = 'furniture';

    protected const CREATED_MESSAGE = 'Furniture created successfully';

    protected const UPDATED_MESSAGE = 'Furniture updated successfully';

    protected const DELETED_MESSAGE = '傢俱刪除成功';

    public function show(Furniture $furniture): JsonResponse
    {
        return $this->showLookup($furniture);
    }

    public function update(LookupNameRequest $request, Furniture $furniture): JsonResponse
    {
        return $this->updateLookup($request, $furniture);
    }

    public function destroy(Furniture $furniture): JsonResponse
    {
        return $this->destroyLookup($furniture);
    }
}
