# Security and acceptance scope

Personal reference implementation; report findings privately to the owner. Use unique secrets, TLS, least-privileged DB access, restricted Redis access, private storage, debug disabled, and explicit rotation. Do not expose private payloads or exception logs. The successful [hosted run](https://github.com/MohebHuani/multi-tenant-api-gateway-kit/actions/runs/46155690620) verifies functional contracts, Composer audit, source hygiene and isolated service/container behavior for commit `d6b6bca0be9b3316ae2fd9fda3505a2c8de2d7b6`, not a comprehensive independent penetration test.

Four independent processes submitted 160 quota middleware requests; exactly 60 accepted and 20 throttled per tenant. This is a shared quota test, not an HTTP load test.

Closure branch adds malformed/failed Redis admission handling and five local regressions (16 tests / 155 assertions, 76/81 statements = 93.83%), a failed-job migration, plus real Redis expiry, cached-role revocation and connection-refusal checks. Hosted validation of these changes is pending.

Container scan configured on closure branch, not yet passed. Failed-job payloads and exception details are sensitive operational records; restrict access and define retention. No OWASP certification, production data or public release. See [threat model](THREAT-MODEL.md), [acceptance](ACCEPTANCE.md) and [operations](OPERATIONS-RUNBOOK.md).
