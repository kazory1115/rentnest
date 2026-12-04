<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OwnerMiddleware
{
    /**
     * 處理傳入的請求。
     *
     * 此中介層用於驗證使用者是否為屋主 (owner) 或管理員 (admin)。
     * 只有這兩種角色才能繼續處理請求，否則返回 403 未授權錯誤。
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasAnyRole(UserRole::Owner, UserRole::Admin) !== true) {
            // 如果不是屋主也不是管理員，則返回 JSON 錯誤訊息
            return response()->json(['message' => '未授權，只有屋主才能執行此操作。'], 403);
        }

        // 如果是屋主或管理員，則繼續處理請求
        return $next($request);
    }
}
