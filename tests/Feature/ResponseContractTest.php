<?php

use Illuminate\Support\Facades\DB;

it('advertises readiness and does not echo client supplied correlation identifiers', function () {
    $this->getJson('/api/ready', ['X-Request-ID' => 'client-value'])->assertOk()->assertJsonPath('ready', true)->assertHeader('X-Request-ID');
    $r = $this->getJson('/api/v1/resources', ['X-Request-ID' => 'client-value'])->assertUnauthorized();
    expect($r->json('request_id'))->toBe($r->headers->get('X-Request-ID'))->not->toBe('client-value');
    $r->assertJsonPath('error', 'Unauthorized')->assertJsonMissingPath('trace');
});
it('returns safe field errors and tier metadata even when a role is downgraded', function () {
    $u = tenantSeed(1);
    DB::table('tenants')->where('id', 1)->update(['plan' => 'pro']);
    $t = $u->createToken('test')->plainTextToken;
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertOk()->assertHeader('X-RateLimit-Limit', 240);
    $this->postJson('/api/v1/resources', [], tenantHeaders($t))->assertUnprocessable()->assertJsonStructure(['error', 'fields' => ['title'], 'request_id']);
    DB::table('tenant_memberships')->where('tenant_id', 1)->update(['role' => 'viewer']);
    $this->postJson('/api/v1/resources', ['title' => 'no'], tenantHeaders($t))->assertForbidden()->assertJsonPath('error', 'Forbidden');
});
