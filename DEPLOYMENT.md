# Auracle Tutorials deployment runbook

This application is the central assessment hub for school users and independent learners. School applications remain isolated; they exchange short-lived signed launch assertions with this service.

## Production prerequisites

- PHP 8.2 or newer with the Laravel-required extensions
- MySQL 8+ or PostgreSQL 15+
- Redis for cache, rate limiting and queue coordination (database queue is acceptable for a small pilot)
- HTTPS for `mytest.auracle.ng`
- A process supervisor for queue workers and a one-minute scheduler cron
- Encrypted daily database backups and off-host backup verification
- Separate staging and production ALOC credentials
- Auracle-owned Flutterwave credentials for public subscriptions

The API key disclosed during planning must never be deployed. Revoke it in the ALOC dashboard and create new staging and production keys.

## First deployment

1. Provision an empty database and least-privilege database user.
2. Copy `.env.example` to `.env` in the release directory and set production values through the host secret manager.
3. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://mytest.auracle.ng`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`, and a restrictive session domain.
4. Start with `PAST_QUESTIONS_PROVIDER_ENABLED=false`, `PAST_QUESTIONS_PUBLIC_REGISTRATION=false` and every tenant feature flag disabled.
5. Install production dependencies and build assets:

   ```bash
   composer install --no-dev --prefer-dist --optimize-autoloader
   npm ci
   npm run build
   php artisan key:generate --force
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```

6. Install the worker definition from `ops/supervisor/tutorials-hub-worker.conf` and the scheduler from `ops/cron.txt`.
7. Create the first-party operator using `php artisan assessment:create-operator you@example.com "Your Name"`; enter its password at the hidden prompt.
8. Sign in at `/operator/login`, open **Integrations**, and save the ALOC and Flutterwave credentials. Stored secrets are encrypted and never rendered back.
9. In Flutterwave, set the webhook URL to `https://mytest.auracle.ng/api/v1/webhooks/flutterwave` and use the identical secret hash.
10. Verify `/up`, database connectivity, queue processing and sanitized ALOC/Flutterwave contract tests in test mode.
11. Register one pilot tenant and exchange a unique signing secret out of band. Never reuse the ALOC key as a launch secret.
12. Enable provider calls in staging, then production for the pilot tenant only.

## Release procedure

Use versioned release directories and an atomic `current` symlink. Never deploy from a dirty working tree.

```bash
php artisan down --render="errors::503" --retry=60
php artisan migrate --force
php artisan optimize
php artisan queue:restart
php artisan up
```

Additive migrations should normally be run before switching the `current` symlink. Destructive or locking migrations require a separate maintenance plan and a verified backup.

## Required scheduled work

- Every minute: Laravel scheduler
- Every five minutes: provider credit/rate health check
- Hourly: expired launch nonce, session and provider-content cache purge
- Daily: topic mastery aggregation, usage/invoice reconciliation and backup verification
- Monthly: immutable school invoice finalisation after reconciliation

## Health and alert thresholds

- Availability objective: 99.9% monthly
- Application p95: under 500 ms, excluding initial ALOC session creation
- Session start p95: under 2.5 seconds
- RPO: 15 minutes; RTO: 2 hours
- Alert immediately on ALOC 401/403
- Alert when ALOC 429 exceeds 1%, provider 5xx exceeds 2%, queue age exceeds 120 seconds, or credits fall below the configured threshold
- Alert on duplicate invoice idempotency keys, failed Flutterwave verification checks and usage/invoice reconciliation differences

## Pilot activation checklist

- [ ] Exposed ALOC key revoked; staging and production keys separated
- [ ] Written multi-school/public commercial permission recorded
- [ ] DPIA vetted by an accredited DPO and the immediate-access guardian-notice model has an approved, documented lawful basis
- [ ] Tenant signing secret is unique, random and stored encrypted
- [ ] Cross-tenant, parent-child and teacher-class authorization tests pass
- [ ] Browser responses contain no `correctAnswer` field
- [ ] Question content cache expires within 48 hours and is purgeable
- [ ] School price, seat cap and delegated-approval policy accepted
- [ ] Provider credit cap and operator alerts tested
- [ ] Backup restore, feature-flag disable and rollback rehearsed

## Rollback

1. Disable the affected tenant and stop new assessment sessions.
2. Set `PAST_QUESTIONS_PROVIDER_ENABLED=false` if the provider adapter is unsafe.
3. Switch the `current` symlink to the prior release and restart workers.
4. Do not roll back a migration by deleting attempts, approvals, invoices or audit evidence.
5. Purge cached ALOC question content while retaining provider IDs, response correctness and aggregate telemetry.
6. Reconcile provider credits and invoice lines before re-enabling service.

See `ops/rollback-checklist.md` for the incident checklist.
