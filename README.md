# Auracle MyTest

[![MyTest release gate](https://github.com/KayodeAmusan/mytest/actions/workflows/tests.yml/badge.svg)](https://github.com/KayodeAmusan/mytest/actions/workflows/tests.yml)

Auracle MyTest is the central past-question and learning-intelligence platform for Auracle-managed schools and independent learners. It supports WAEC, JAMB and NECO practice, school approval workflows, learner history, topic mastery, guardian progress, school billing and public Flutterwave subscriptions.

School portals do not share their passwords with MyTest. They exchange short-lived, signed, single-use launch assertions and pairwise learner identifiers. ALOC and Flutterwave credentials are managed only by authorised Auracle operators and are encrypted at rest.

## Product surfaces

- Public SEO/AEO landing page, registration, login and subscription checkout
- Student diagnostics, practice, timed tests, attempt history and study recommendations
- Teacher approval queues and class-scoped learning analytics
- Parent/guardian progress summaries
- School usage, seat and invoice evidence
- Auracle operator pricing, tenant, ALOC and Flutterwave administration

## Technology

- PHP 8.2+ and Laravel 12
- Vite and Tailwind CSS
- SQLite for local/test; MySQL or PostgreSQL for production
- Database or Redis queues
- PHPUnit feature/unit tests and Playwright responsive browser tests

## Local development

```bash
cp .env.example .env
composer install
npm ci
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve
```

For browser tests:

```bash
npx playwright install chromium
npm run test:e2e
```

Run the backend quality gate with:

```bash
vendor/bin/pint --test
php artisan test
```

## Configuration and secrets

Never commit `.env`, database files, ALOC keys, Flutterwave keys, tenant signing secrets or operator credentials. Copy `.env.example` and provide production secrets through the hosting secret store or the authenticated operator integration screen.

The ALOC key disclosed during early planning must be revoked and replaced before provider access is enabled. See [ALOC_INTEGRATION.md](ALOC_INTEGRATION.md) for the provider boundary and feature flags.

## Deployment

Production is served from `https://mytest.auracle.ng`. Follow [DEPLOYMENT.md](DEPLOYMENT.md) for prerequisites, migrations, workers, scheduled jobs, monitoring, backups, pilot activation and rollback.

Supporting operational files are under [`ops/`](ops/):

- Nginx virtual host
- Supervisor queue worker
- Scheduler/queue cron examples
- Rollback checklist

## Data protection

The implementation includes tenant isolation, role and class scoping, short-lived launch tokens, encrypted provider/payment settings, audit records and privacy-safe provider requests. Organisational compliance still requires the controls and approvals listed in [NIGERIA_DATA_PROTECTION.md](NIGERIA_DATA_PROTECTION.md).

## Release gate

Every push to `main` installs dependencies, builds production assets, checks formatting, runs the backend test suite and executes responsive Chromium tests. Do not deploy a commit whose release gate is failing.
