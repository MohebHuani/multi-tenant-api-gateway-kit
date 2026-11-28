<?php

use Illuminate\Support\Facades\DB;

it('bounds a populated list including cold token and membership lookup', function () {
    $u = tenantSeed(1);
    $t = $u->createToken('test', ['resources:read'])->plainTextToken;
    foreach (range(1, 35) as $i) {
        DB::table('tenant_resources')->insert(['tenant_id' => 1, 'title' => 'Resource '.$i]);
    }
    DB::enableQueryLog();
    DB::flushQueryLog();
    $this->getJson('/api/v1/resources', tenantHeaders($t))->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('total', 35);
    $count = count(DB::getQueryLog());
    expect($count)->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(8);
});
