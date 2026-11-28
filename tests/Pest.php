<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
function tenantSeed(int $id, string $role = 'editor', ?User $user = null): User
{
    $user ??= User::query()->create(['name' => 'Test user']);
    DB::table('tenants')->insert(['id' => $id, 'name' => 'Fixture '.$id]);
    DB::table('tenant_memberships')->insert(['tenant_id' => $id, 'role' => $role, 'user_id' => $user->getKey()]);

    return $user;
}
function tenantHeaders(string $token, int $id = 1): array
{
    Auth::forgetGuards(); // each call models a fresh HTTP request while retaining app/cache

    return ['Authorization' => 'Bearer '.$token, 'X-Tenant-ID' => (string) $id];
}
