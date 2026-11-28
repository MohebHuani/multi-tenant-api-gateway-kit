# Container deployment — isolated reference topology

Verified on hosted Linux at commit `d6b6bca0be9b3316ae2fd9fda3505a2c8de2d7b6` in [CI](https://github.com/MohebHuani/multi-tenant-api-gateway-kit/actions/runs/46155690620). PHP-FPM, queue worker, MySQL, Redis and Nginx loopback HTTP (127.0.0.1:8080 by default). The application runs non-root. Database and cache are not published to the host. Container health checks and /up passed; these are smoke checks, not production availability or backup certification.

Use a disposable isolated environment and supply unique APP_KEY, DB_PASSWORD and DB_ROOT_PASSWORD through a private environment file or secret manager. Do not commit it. Validate Compose, start MySQL and Redis, wait for authenticated TCP readiness, migrate before starting workers, then start remaining services. Use TLS ingress and restrict access before external exposure.

The closure branch uses pinned image digests and adds a strict Trivy HIGH/CRITICAL vulnerability gate for the built app and MySQL/Redis/Nginx images. New gate results pending. No external deployment or hosted CD is configured. See [security](SECURITY.md) and [operations](OPERATIONS-RUNBOOK.md).
