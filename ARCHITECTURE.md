# Tenant-scoped Laravel API infrastructure

A valid token identifies a caller, but the tenant named in a header need not belong to that caller. A reusable application worker also must not retain tenant state after a failed request.

Sanctum authenticates the bearer token. ResolveTenant checks the active tenant, current membership, token ability and role-derived permission before entering TenantContext. Resource queries inherit the scope; writes derive the tenant server-side. Quotas run after membership checks.

```mermaid
flowchart TD
n00["Caller"] --> n01["Sanctum"] --> n02["Membership and abilities"] --> n03["Tenant context"]
n10["Tenant context"] --> n11["Quota"] --> n12["Scoped model"] --> n13["Context restored"]
```

## Consistency boundary

Membership is re-read from SQL before cached role permissions can be applied. Scoped callbacks restore context across returns and exceptions. This is application infrastructure: it does not forward traffic to upstream services or act as a reverse proxy.

## Evidence and scope

A local SQLite and array-cache sample checked 440 scoped pages over two tenants, with five to six queries per request. Each permission state had 200 measured samples; the warm median (3.365 ms) should not be extrapolated to a distributed deployment.

`php benchmarks/local-sqlite.php` measures local request handling and verifies scoped responses. Record the cache driver, DB driver, warmup and sample count when comparing results.
