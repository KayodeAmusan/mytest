# Incident and rollback checklist

## Contain

- [ ] Disable new sessions globally or for the affected tenant.
- [ ] Revoke a leaked ALOC, tenant-signing or Flutterwave secret immediately.
- [ ] Stop the affected queue and preserve failed-job evidence.
- [ ] Record the incident start time, affected tenants and operator.

## Preserve

- [ ] Snapshot the database and application logs before code rollback.
- [ ] Preserve approvals, price versions, entitlements, attempts, invoices and audit events.
- [ ] Redact secrets, raw question payloads and child PII from shared incident notes.

## Restore

- [ ] Switch to the last known-good release.
- [ ] Restart PHP-FPM and queue workers.
- [ ] Run health, database, cache, queue and authorization smoke tests.
- [ ] Purge ALOC content cache if the subscription is inactive or content handling is suspect.

## Reconcile

- [ ] Match ALOC credit headers against provider request records.
- [ ] Match active entitlement-months against invoice lines.
- [ ] Match Flutterwave events using verified transaction IDs and idempotency keys.
- [ ] Confirm no cross-tenant or cross-child data was returned.

## Communicate

- [ ] Notify affected schools with verified facts and a recovery estimate.
- [ ] Escalate personal-data breaches through the DPO/incident plan within the applicable statutory timeline.
- [ ] Complete a blameless post-incident review within 48 hours.
