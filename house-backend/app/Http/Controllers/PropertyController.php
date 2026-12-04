<?php

namespace App\Http\Controllers;

use App\Http\Requests\Property\ListOwnedPropertiesRequest;
use App\Http\Requests\Property\ListPropertiesRequest;
use App\Http\Requests\Property\ManagePropertyRequest;
use App\Http\Requests\Property\StorePropertyRequest;
use App\Http\Requests\Property\UpdatePropertyRequest;
use App\Http\Requests\Property\UploadPropertyImagesRequest;
use App\Models\Property;
use App\Services\Property\PropertyQueryService;
use App\Services\Property\PropertyService;
use Illuminate\Http\JsonResponse;

class PropertyController extends Controller
{
    public function __construct(
        private readonly PropertyQueryService $queries,
        private readonly PropertyService $properties,
    ) {}

    public function index(ListPropertiesRequest $request): JsonResponse
    {
        return response()->json($this->queries->paginate($request->validated()));
    }

    public function myProperties(ListOwnedPropertiesRequest $request): JsonResponse
    {
        $perPage = (int) ($request->validated('limit') ?? 10);

        return response()->json($this->queries->paginateForUser($request->user(), $perPage));
    }

    public function show(Property $property): JsonResponse
    {
        return response()->json($this->queries->loadDetails($property));
    }

    public function store(StorePropertyRequest $request): JsonResponse
    {
        $property = $this->properties->create($request->user(), $request->validated());

        return response()->json([
            'message' => 'Property created successfully',
            'property' => $property,
        ], 201);
    }

    public function update(UpdatePropertyRequest $request, Property $property): JsonResponse
    {
        $property = $this->properties->update($request->user(), $property, $request->validated());

        return response()->json([
            'message' => 'Property updated successfully',
            'property' => $property,
        ]);
    }

    public function destroy(ManagePropertyRequest $request, Property $property): JsonResponse
    {
        $this->properties->delete($request->user(), $property);

        return response()->json(['message' => 'Property deleted successfully']);
    }

    public function uploadImages(UploadPropertyImagesRequest $request, Property $property): JsonResponse
    {
        $images = $this->properties->uploadImages(
            $request->user(),
            $property,
            $request->file('images', []),
        );

        return response()->json([
            'message' => '圖片上傳成功',
            'images' => $images,
        ], 201);
    }

    public function recordView(Property $property): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'View count recorded.',
            'view_count' => $this->properties->recordView($property),
        ]);
    }

    public function popular(): JsonResponse
    {
        return response()->json($this->queries->popular());
    }
}
