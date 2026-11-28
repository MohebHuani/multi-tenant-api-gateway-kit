<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class RequestId
{
    public function handle(Request $r, Closure $next): Response
    {
        $id = (string) Str::uuid();
        $r->attributes->set('request_id', $id);
        $response = $next($r);
        $response->headers->set('X-Request-ID', $id);
        Log::info('api.request', ['request_id' => $id, 'method' => $r->method(), 'status' => $response->getStatusCode()]);

        return $response;
    }
}
