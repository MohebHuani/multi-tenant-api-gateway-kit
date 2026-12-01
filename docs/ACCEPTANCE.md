# Acceptance record — 2026-11-28

| Gate | Baseline result | Evidence |
|---|---|---|
| Hosted CI | PASS | [run 46155690620](https://github.com/MohebHuani/multi-tenant-api-gateway-kit/actions/runs/46155690620) |
| SQLite / MySQL | PASS each | 11 tests / 121 assertions |
| SQLite app statement coverage | 60/72 (83.33%) | Clover artifact |
| Redis integration | PASS | Four independent processes submitted 160 quota middleware requests; exactly 60 accepted and 20 throttled per tenant. This is a shared quota test, not an HTTP load test. |
| Docker build, health, migrations, loopback /up, non-root runtime | PASS | CI logs |
| Locked Composer advisory audit | PASS at run date | CI logs |
| Container HIGH/CRITICAL scan | NOT RUN on baseline | Historical baseline; see V8 result below |
| New resilience acceptance | NOT RUN on baseline | Closure branch adds malformed/failed Redis admission handling and five local regressions (16 tests / 155 assertions, 76/81 statements = 93.83%), a failed-job migration, plus real Redis expiry, cached-role revocation and connection-refusal checks. Hosted validation passed on the V8 closure commit; see the V8 acceptance record. |
| Independent penetration assessment / production / CD | NOT RUN | Out of verified scope |

Baseline commit: `d6b6bca0be9b3316ae2fd9fda3505a2c8de2d7b6`. A subsequent green V8 run is documented below; release review remains separate. Preserve old artifacts. The owner-approved MIT license is present; publication remains conditional on rights verification. Private source only.

## V8 acceptance — 28 November 2026

- [Successful manual CI run 46194477325](https://github.com/MohebHuani/multi-tenant-api-gateway-kit/actions/runs/46194477325) on exact closure commit `a73533108308685e7b8481585cca1f456b0d830b`.
- SQLite: 16 tests / 155 assertions. MySQL: 16 tests / 155 assertions; total 32 tests / 310 assertions.
- Job and recorded steps succeeded: lockfile/source hygiene, SQLite, real MySQL and Redis, isolated image build and upload. Strict Trivy HIGH/CRITICAL exit gate passed for five service images at the run date. Logs contain five OS detection entries. Scanner JSON and JUnit artifacts are currently unavailable through the artifact API; raw logs and job metadata were retained privately on 1 December.
- Main contains the V8 code and subsequent MIT LICENSE addition; these results apply to the tested closure commit, not a new execution on this documentation candidate.
- No production, independent penetration assessment, fresh vulnerability guarantee or general backup/restore claim. Release remains subject to owner approval and publication checks.
