# Operations runbook

Provision users, tenants, memberships and scoped tokens through a trusted administrative workflow; no public provisioning API is supplied.

Use only an isolated database and storage namespace. Inspect logs without recording credentials or raw sensitive payloads. Stop intake before recovery, back up database and storage, restore to a separate environment, and verify integrity before resuming. Redis worker recovery and restore drills are not yet verified.
