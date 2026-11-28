# Decision 0001: authorize before binding tenant context

Status: implemented in this personal reference application.

**Context.** A valid token identifies a caller, but the tenant named in a header need not belong to that caller. A reusable application worker also must not retain tenant state after a failed request.

**Decision.** Membership is re-read from SQL before cached role permissions can be applied. Scoped callbacks restore context across returns and exceptions. This is application infrastructure: it does not forward traffic to upstream services or act as a reverse proxy.

**Alternative considered in this analysis.** Trusting the tenant header would confuse a routing hint with authorization.

**Verification.** `php benchmarks/local-sqlite.php` measures local request handling and verifies scoped responses. Record the cache driver, DB driver, warmup and sample count when comparing results.