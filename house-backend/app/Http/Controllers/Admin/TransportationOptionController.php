<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\LookupNameRequest;
use App\Models\TransportationOption;
use Illuminate\Http\JsonResponse;

class TransportationOptionController extends LookupController
{
    protected const MODEL_CLASS = TransportationOption::class;

    protected const RESOURCE_KEY = 'transportation_option';

    protected const CREATED_MESSAGE = 'Transportation option created successfully';

    protected const UPDATED_MESSAGE = 'Transportation option updated successfully';

    protected const DELETED_MESSAGE = '交通選項刪除成功';

    public function show(TransportationOption $transportationOption): JsonResponse
    {
        return $this->showLookup($transportationOption);
    }

    public function update(LookupNameRequest $request, TransportationOption $transportationOption): JsonResponse
    {
        return $this->updateLookup($request, $transportationOption);
    }

    public function destroy(TransportationOption $transportationOption): JsonResponse
    {
        return $this->destroyLookup($transportationOption);
    }
}
