<?php

use App\Models\TenantResource;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;

it('rejects tenant selectors without real credentials', function () {
    $this->getJson('/api/v1/resources', ['X-Tenant-ID' => '1'])->assertUnauthorized();
    $this->getJson('/api/v1/resources', tenantHeaders('invalid'))->assertUnauthorized();
});
it('selects only active memberships for reads and writes', function () {
    $u = tenantSeed(1);
    tenantSeed(2);
    $t = $u->createToken('test')->plainTextToken;
    DB::table('tenant_resources')->insert([['title' => 'One', 'tenant_id' => 1], ['title' => 'Two', 'tenant_id' => 2]]);
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'One')->assertHeader('X-Request-ID');
    $this->postJson('/api/v1/resources', ['title' => 'New'], tenantHeaders($t))->assertCreated()->assertJsonPath('data.tenant_id', 1);
    $this->postJson('/api/v1/resources', ['title' => 'Wrong', 'tenant_id' => 2], tenantHeaders($t))->assertUnprocessable();
    $this->postJson('/api/v1/resources', ['title' => 'Denied'], tenantHeaders($t, 2))->assertNotFound();
    $this->getJson('/api/v1/resources', tenantHeaders($t, 2))->assertNotFound();
    $this->getJson('/api/v1/resources', tenantHeaders($t, 999))->assertNotFound();
    $this->getJson('/api/v1/resources', tenantHeaders($t, 0))->assertBadRequest();
    DB::table('tenants')->where('id', 1)->update(['is_active' => false]);
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertNotFound();
    expect(TenantResource::query()->count())->toBe(0);
});
it('enforces cached role and token scope independently across tenants and role changes', function () {
    $u = tenantSeed(1);
    tenantSeed(2, 'viewer', $u);
    $t = $u->createToken('test')->plainTextToken;
    $post = fn ($id, $token) => $this->postJson('/api/v1/resources', ['title' => 'Unit'], tenantHeaders($token, $id));
    $post(1, $t)->assertCreated();
    $post(2, $t)->assertForbidden();
    DB::table('tenant_memberships')->where('tenant_id', 1)->update(['role' => 'viewer']);
    $post(1, $t)->assertForbidden();
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertOk();
    DB::table('tenant_memberships')->where('tenant_id', 1)->delete();
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertNotFound();
    $ro = $u->createToken('limited', ['resources:write'])->plainTextToken;
    $this->getJson('/api/v1/resources', tenantHeaders($ro, 2))->assertForbidden();
});
it('rejects expired and revoked personal access tokens', function () {
    $u = tenantSeed(1);
    $t = $u->createToken('expired', ['*'], now()->subMinute())->plainTextToken;
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertUnauthorized();
    $new = $u->createToken('revoked');
    $new->accessToken->delete();
    $this->getJson('/api/v1/resources', tenantHeaders($new->plainTextToken))->assertUnauthorized();
});
it('enforces a shared tenant quota independent of other tenants', function () {
    $u = tenantSeed(1);
    tenantSeed(2, 'editor', $u);
    $t = $u->createToken('test')->plainTextToken;
    for ($i = 0; $i < 60; $i++) {
        $this->getJson('/api/v1/resources', tenantHeaders($t))->assertOk();
    }
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertStatus(429);
    $this->getJson('/api/v1/resources', tenantHeaders($t, 2))->assertOk();
});
it('remains scoped when handling sequential requests after a validation error', function () {
    $u = tenantSeed(1);
    tenantSeed(2, 'editor', $u);
    $t = $u->createToken('test')->plainTextToken;
    $this->postJson('/api/v1/resources', [], tenantHeaders($t))->assertUnprocessable();
    expect(app(TenantContext::class)->id())->toBeNull();
    $this->postJson('/api/v1/resources', ['title' => 'second'], tenantHeaders($t, 2))->assertCreated()->assertJsonPath('data.tenant_id', 2);
});
