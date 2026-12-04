<?php

namespace App\Http\Controllers;

use App\Services\Lookup\LookupCatalogService;
use Illuminate\Http\JsonResponse;

class PropertyCategoryController extends Controller
{
    public function __construct(private readonly LookupCatalogService $lookupCatalogService) {}

    public function index(): JsonResponse
    {
        return response()->json($this->lookupCatalogService->propertyCategories());
    }
}
