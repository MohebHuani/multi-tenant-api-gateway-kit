# Unreleased â€” engineering review candidate

- Sanctum authenticates the bearer token. ResolveTenant checks the active tenant, current membership, token ability and role-derived permission before entering TenantContext. Resource queries inherit the scope; writes derive the tenant server-side. Quotas run after membership checks.
- Added a reproducible local acceptance path: `php benchmarks/local-sqlite.php` measures local request handling and verifies scoped responses. Record the cache driver, DB driver, warmup and sample count when comparing results.
- Public deployment and hosted CI are not represented by this changelog.