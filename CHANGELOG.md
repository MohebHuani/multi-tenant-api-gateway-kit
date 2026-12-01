# Unreleased — v1.0.0 review candidate

- Sanctum authenticates the bearer token. ResolveTenant checks the active tenant, current membership, token ability and role-derived permission before entering TenantContext. Resource queries inherit the scope; writes derive the tenant server-side. Quotas run after membership checks.
- Added a reproducible local acceptance path: `php benchmarks/local-sqlite.php` measures local request handling and verifies scoped responses. Record the cache driver, DB driver, warmup and sample count when comparing results.
- No public or production deployment is claimed.
## V8 review scope
- Added resilience acceptance gates and remediated container dependencies without relaxing HIGH/CRITICAL thresholds.
- Recorded the successful V8 hosted run 46194477325 (32 tests / 310 assertions across SQLite and MySQL).
- MIT license added after V8 merge. No v1.0.0 tag or publication yet.
