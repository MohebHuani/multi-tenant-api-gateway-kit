# multi-tenant-api-gateway-kit

Personal engineering reference project using Laravel 12 and PHP 8.3. Sanctum-authenticated tenant resources, membership and role checks, tenant-scoped queries and quota enforcement.

## Local development (isolated SQLite)

Install PHP 8.3 with PDO SQLite, mbstring, XML and Composer; media additionally requires GD with WebP and EXIF.

1. Run composer install --no-interaction --prefer-dist.
2. Copy .env.example to .env and run php artisan key:generate.
3. Create an empty database/database.sqlite file and set DB_DATABASE to its absolute path.
4. Run php artisan migrate against that new local database only.
5. Run php artisan serve for local development.

## Quality gates

Run vendor/bin/pest --fail-on-warning, vendor/bin/pint --test, and vendor/bin/phpstan analyse app --level=6. Local tests use SQLite and synchronous queues by default. See the release matrix for the results on each backend; local defaults do not exercise Redis or container networking.

## Operations

Provision users, tenants, memberships and scoped tokens through a trusted administrative workflow; no public provisioning API is supplied.

See docs/openapi.yaml for the API contract and docs/OPERATIONS-RUNBOOK.md for recovery. Do not expose the development server publicly. No production deployment is claimed.
## Engineering scope

A valid token identifies a caller, but the tenant named in a header need not belong to that caller. A reusable application worker also must not retain tenant state after a failed request.

Membership is re-read from SQL before cached role permissions can be applied. Scoped callbacks restore context across returns and exceptions. This is application infrastructure: it does not forward traffic to upstream services or act as a reverse proxy.

A local SQLite and array-cache sample checked 440 scoped pages over two tenants, with five to six queries per request. Each permission state had 200 measured samples; the warm median (3.365 ms) should not be extrapolated to a distributed deployment.

**Reproduce:** `php benchmarks/local-sqlite.php` measures local request handling and verifies scoped responses. Record the cache driver, DB driver, warmup and sample count when comparing results.

Read [architecture](ARCHITECTURE.md), [decision record](docs/adr/0001-consistency-boundary.md), [OpenAPI](docs/openapi.yaml), [Postman requests](docs/postman.collection.json), [test instructions](docs/TESTING.md) and the [MIT license](LICENSE). Supply tokens in a private local Postman environment.

## Verified engineering evidence — 28 November 2026

The private hosted [CI run](https://github.com/MohebHuani/multi-tenant-api-gateway-kit/actions/runs/46155690620) succeeded for commit `d6b6bca0be9b3316ae2fd9fda3505a2c8de2d7b6` on Ubuntu 24.04 with PHP 8.3 / Laravel 12.74.0. SQLite and MySQL each passed 11 tests / 121 assertions; SQLite application statement coverage 60/72 (83.33%). Composer audit reported no known advisories at the time. Docker Compose build, migrations, loopback /up, service health and non-root application execution succeeded.

Four independent processes submitted 160 quota middleware requests; exactly 60 accepted and 20 throttled per tenant. This is a shared quota test, not an HTTP load test.

Closure branch adds malformed/failed Redis admission handling and five local regressions (16 tests / 155 assertions, 76/81 statements = 93.83%), a failed-job migration, plus real Redis expiry, cached-role revocation and connection-refusal checks. Hosted validation passed on the V8 closure commit; see the V8 acceptance record. See [acceptance scope](docs/ACCEPTANCE.md). No production deployment, CD pipeline, independent penetration test or universal security guarantee is claimed.

## V8 verified acceptance

[Manual CI run 46194477325](https://github.com/MohebHuani/multi-tenant-api-gateway-kit/actions/runs/46194477325) completed successfully on 28 November 2026 at the exact V8 commit. Each of SQLite and MySQL passed 16 tests / 155 assertions. The real Redis, isolated image build and strict Trivy HIGH/CRITICAL gates passed at the run date. See [acceptance record](docs/ACCEPTANCE.md) for evidence limitations and scope. This is a personal engineering reference, not a deployed production service.
