# Acceptance record — 2026-11-28

| Gate | Baseline result | Evidence |
|---|---|---|
| Hosted CI | PASS | [run 46155690620](https://github.com/MohebHuani/multi-tenant-api-gateway-kit/actions/runs/46155690620) |
| SQLite / MySQL | PASS each | 11 tests / 121 assertions |
| SQLite app statement coverage | 60/72 (83.33%) | Clover artifact |
| Redis integration | PASS | Four independent processes submitted 160 quota middleware requests; exactly 60 accepted and 20 throttled per tenant. This is a shared quota test, not an HTTP load test. |
| Docker build, health, migrations, loopback /up, non-root runtime | PASS | CI logs |
| Locked Composer advisory audit | PASS at run date | CI logs |
| Container HIGH/CRITICAL scan | NOT RUN on baseline | Closure branch gate pending |
| New resilience acceptance | NOT RUN on baseline | Closure branch adds malformed/failed Redis admission handling and five local regressions (16 tests / 155 assertions, 76/81 statements = 93.83%), a failed-job migration, plus real Redis expiry, cached-role revocation and connection-refusal checks. Hosted validation of these changes is pending. |
| Independent penetration assessment / production / CD | NOT RUN | Out of verified scope |

Baseline commit: `d6b6bca0be9b3316ae2fd9fda3505a2c8de2d7b6`. Require a new green run on the exact closure commit before promoting. Preserve old artifacts. MIT remains conditional on verified ownership; see license proposal. Private source only.
