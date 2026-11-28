<?php

use App\Models\TenantResource;
use App\Tenancy\RunTenantJob;
use App\Tenancy\TenantContext;

it('fails closed for creation without a context and restores the scope after exceptions', function () {
    expect(fn () => TenantResource::query()->create(['title' => 'Orphan']))->toThrow(LogicException::class);
    $ctx = app(TenantContext::class);
    expect(fn () => $ctx->run(2, fn () => throw new RuntimeException('fixture')))->toThrow(RuntimeException::class);
    expect($ctx->id())->toBeNull();
});
it('restores context between trusted queued callbacks including failed work', function () {
    tenantSeed(1);
    tenantSeed(2);
    $job = new stdClass;
    expect(fn () => (new RunTenantJob(1))->handle($job, fn () => throw new RuntimeException('fixture')))->toThrow(RuntimeException::class);
    expect((new RunTenantJob(2))->handle($job, fn () => app(TenantContext::class)->id()))->toBe(2);
    expect(app(TenantContext::class)->id())->toBeNull();
    expect(fn () => (new RunTenantJob(999))->handle($job, fn () => true))->toThrow(DomainException::class);
});
