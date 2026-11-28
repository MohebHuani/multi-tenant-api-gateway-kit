<?php

use App\Http\Controllers\Api\V1\TenantResourceController;
use App\Http\Middleware\TenantQuota;
use App\Tenancy\Middleware\ResolveTenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/ready', function () {
    try {
        DB::table('tenants')->limit(1)->exists();
        Cache::get('readiness:probe');

        return response()->json(['ready' => true]);
    } catch (Throwable) {
        return response()->json(['ready' => false], 503);
    }
});
Route::prefix('v1')->middleware('auth:sanctum')->group(function (): void {
    Route::get('/resources', [TenantResourceController::class, 'index'])->middleware([ResolveTenant::class.':resources:read', TenantQuota::class]);
    Route::post('/resources', [TenantResourceController::class, 'store'])->middleware([ResolveTenant::class.':resources:write', TenantQuota::class]);
});
