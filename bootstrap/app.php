<?php

use App\Http\Middleware\RequestId;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(api: __DIR__.'/../routes/api.php', health: '/up')
    ->withMiddleware(function (Middleware $m): void {
        $m->append(RequestId::class);
    })
    ->withExceptions(function (Exceptions $e): void {
        $e->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson());
        $e->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if (! $request->is('api/*')) {
                return $response;
            }
            $status = $response->getStatusCode();
            $id = $request->attributes->get('request_id');
            $body = ['error' => Response::$statusTexts[$status] ?? 'Request failed', 'request_id' => $id];
            if ($exception instanceof ValidationException) {
                $body['fields'] = $exception->errors();
            }
            $safe = array_intersect_key($response->headers->all(), array_flip(['retry-after', 'x-ratelimit-limit', 'x-ratelimit-remaining', 'allow', 'www-authenticate']));

            return response()->json($body, $status, $safe);
        });
    })
    ->withSingletons([TenantContext::class => TenantContext::class])->withCommands()->create();
