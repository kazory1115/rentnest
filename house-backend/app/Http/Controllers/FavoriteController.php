<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Services\FavoriteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function __construct(private readonly FavoriteService $favoriteService) {}

    public function add(Request $request, Property $property): JsonResponse
    {
        $this->favoriteService->add($request->user(), $property);

        return response()->json(['message' => '物件已成功加入收藏！']);
    }

    public function remove(Request $request, Property $property): JsonResponse
    {
        $this->favoriteService->remove($request->user(), $property);

        return response()->json(['message' => '物件已從收藏移除。']);
    }

    public function myFavorites(Request $request): JsonResponse
    {
        return response()->json(
            $this->favoriteService->forUser($request->user()),
        );
    }

    public function myFavoriteIds(Request $request): JsonResponse
    {
        return response()->json(['ids' => $this->favoriteService->idsForUser($request->user())]);
    }
}
