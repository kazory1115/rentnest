<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LookupNameRequest;
use App\Services\Lookup\LookupCrudService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

abstract class LookupController extends Controller
{
    /** @var class-string<Model> */
    protected const MODEL_CLASS = Model::class;

    protected const RESOURCE_KEY = 'lookup';

    protected const CREATED_MESSAGE = 'Lookup created successfully';

    protected const UPDATED_MESSAGE = 'Lookup updated successfully';

    protected const DELETED_MESSAGE = 'Lookup deleted successfully';

    public function __construct(private readonly LookupCrudService $lookupService) {}

    public function index(): JsonResponse
    {
        return response()->json($this->lookupService->all($this->modelClass()));
    }

    public function store(LookupNameRequest $request): JsonResponse
    {
        $lookup = $this->lookupService->create(
            $this->modelClass(),
            $request->validated(),
        );

        return response()->json([
            'message' => static::CREATED_MESSAGE,
            static::RESOURCE_KEY => $lookup,
        ], 201);
    }

    /**
     * Exposed for LookupNameRequest so validation always uses the model's real table.
     *
     * @return class-string<Model>
     */
    final public function modelClass(): string
    {
        return static::MODEL_CLASS;
    }

    final protected function showLookup(Model $lookup): JsonResponse
    {
        return response()->json($lookup);
    }

    final protected function updateLookup(LookupNameRequest $request, Model $lookup): JsonResponse
    {
        $lookup = $this->lookupService->update($lookup, $request->validated());

        return response()->json([
            'message' => static::UPDATED_MESSAGE,
            static::RESOURCE_KEY => $lookup,
        ]);
    }

    final protected function destroyLookup(Model $lookup): JsonResponse
    {
        $this->lookupService->delete($lookup);

        return response()->json(['message' => static::DELETED_MESSAGE]);
    }
}
