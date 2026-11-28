<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\TenantResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TenantResourceController
{
    public function index(): JsonResponse
    {
        return response()->json(TenantResource::query()->orderByDesc('id')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'tenant_id' => ['prohibited']]);

        return response()->json(['data' => TenantResource::query()->create(['title' => $data['title'], 'status' => 'active'])], 201);
    }
}
