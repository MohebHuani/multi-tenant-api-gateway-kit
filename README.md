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

Read [architecture](ARCHITECTURE.md), [decision record](docs/adr/0001-consistency-boundary.md), [OpenAPI](docs/openapi.yaml), [Postman requests](docs/postman.collection.json), [test instructions](docs/TESTING.md) and the [license proposal](docs/LICENSE-PROPOSAL.md). Supply tokens in a private local Postman environment. 
