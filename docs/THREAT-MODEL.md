# Tenant API: threat model

**Assets:** tenant resources, membership roles, Sanctum credential digests, tenant context, permission cache and quota counters.

**Boundaries:** the client may suggest a tenant ID but cannot authorize it. The server verifies the bearer credential, DB membership and tenant activity, token ability and role. A request-scoped callback owns context until completion. Trusted queued callbacks are a separate entry point.

| Threat | Design control | Evidence |
|---|---|---|
| Forged tenant selector, privilege escalation or revoked credentials | Authenticated membership query on every request; active tenant, role and token ability are independent checks. Cache key includes tenant, user and current DB role. Unknown roles deny. | ResourceIsolationTest |
| Cross-tenant read/write | Eloquent scope denies all rows without context. Server supplies tenant ID on creation; API rejects client tenant_id. | TenantIsolationTest, ResourceIsolationTest |
| Stale identity between requests/jobs | Context callback restores previous state even after errors. Never accept an external serialized tenant context as authorization. | TenantIsolationTest, ResponseContractTest |
| Resource exhaustion | Bounded 20-row pagination, per-plan quota; Redis branch consumes a slot and sets expiry in Lua. Local array cache is not distributed. | QueryCountBudgetTest; real Redis acceptance is a separate gate |
| Sensitive errors/logs | Readiness exposes boolean status, not exception text. Request logs contain generated request ID, method and status rather than bodies or tokens. | RequestId middleware, ResponseContractTest |

**Residual risk:** privileged query-builder/raw SQL paths bypass model scopes and need explicit review; especially review any future bulk/export endpoint. Protect Redis from untrusted writers; do not deploy with process-local quotas for a distributed API. Treat Redis client compatibility and outage behavior as unverified unless separately tested on that actual client/server.