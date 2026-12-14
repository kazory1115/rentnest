<?php

use App\Http\Controllers\Admin\AmenityController;
use App\Http\Controllers\Admin\FeatureController;
use App\Http\Controllers\Admin\FurnitureController;
use App\Http\Controllers\Admin\LivingConvenienceController;
use App\Http\Controllers\Admin\TransportationOptionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AttributeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\PropertyCategoryController;
use App\Http\Controllers\PropertyController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public routes
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/attributes', [AttributeController::class, 'index']);
Route::get('/property-categories', [PropertyCategoryController::class, 'index']);
Route::post('/properties/{property}/view', [PropertyController::class, 'recordView'])->middleware('throttle:60,1');
Route::get('/properties/popular', [PropertyController::class, 'popular']); // 熱門

Route::get('/properties/{property}', [PropertyController::class, 'show']);
Route::get('/properties', [PropertyController::class, 'index']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'update']); // 新增更新使用者路由

    // Favorite routes
    Route::post('/properties/{property}/favorite', [FavoriteController::class, 'add']);
    Route::delete('/properties/{property}/favorite', [FavoriteController::class, 'remove']);
    Route::get('/my-favorites', [FavoriteController::class, 'myFavorites']);
    Route::get('/my-favorites/ids', [FavoriteController::class, 'myFavoriteIds']);

    // Property management routes (Owner specific)
    Route::middleware('owner')->group(function () {
        // --- User-specific Property Routes ---
        // 取得當前認證使用者自己的物件列表
        Route::get('/my-properties', [PropertyController::class, 'myProperties']);
        Route::post('/properties', [PropertyController::class, 'store']);
        Route::put('/properties/{property}', [PropertyController::class, 'update']);
        Route::delete('/properties/{property}', [PropertyController::class, 'destroy']);
        Route::post('/properties/{property}/images', [PropertyController::class, 'uploadImages']);
    });

    // Admin routes for managing attributes
    Route::middleware('admin')->group(function () {
        Route::apiResource('/admin/features', FeatureController::class);
        Route::apiResource('/admin/furniture', FurnitureController::class);
        Route::apiResource('/admin/amenities', AmenityController::class);
        Route::apiResource('/admin/living-conveniences', LivingConvenienceController::class);
        Route::apiResource('/admin/transportation-options', TransportationOptionController::class);
        Route::apiResource('/admin/users', UserController::class); // 新增用戶管理路由
    });
});
