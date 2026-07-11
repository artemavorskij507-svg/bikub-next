# Customer OS isolated automated-test runbook

Status: PROPOSED / non-production only. This runbook does not authorize package installation or production changes.

## Isolation contract

- Run in CI or a disposable local container/VM, never on the production host/database.
- `APP_ENV=testing`, `APP_DEBUG=false`.
- Dedicated empty PostgreSQL database created for one test job; credentials supplied by CI secret storage, never committed.
- Never import, clone, snapshot, or query production data.
- Disable external payment, payout, SMS, email, push, maps and webhook network calls; use fakes/null adapters.
- Run migrations only inside the disposable testing database.

## Reproducible execution

1. Checkout the exact Git commit under test.
2. Install dependencies from committed lock files in the isolated runner.
3. Create an empty PostgreSQL database owned by a disposable test role.
4. Copy `.env.example` to an ephemeral runner-only environment and set `DB_CONNECTION=pgsql`; do not use production values.
5. Run `php artisan key:generate`, `php artisan migrate --database=pgsql`, then focused tests:

```bash
php artisan test --testsuite=Feature --filter='CustomerWorkerSeparationTest|AccountEvidenceClosureTest'
```

6. Run the full automated suite only after focused access-control tests pass:

```bash
php artisan test
```

7. Drop the database and role even when tests fail; delete test storage/uploads and runner workspace.

## Required access-control cases

- unauthenticated customer routes redirect to login;
- customer A cannot read customer B order or support ticket;
- worker cannot enter Customer Account resources by role confusion;
- internal support tickets remain absent and direct access returns 404;
- closed/resolved ticket rejects customer reply;
- completion proof and customer decision remain separate;
- only customer-owned order context may be attached to a support ticket;
- cancellation and money copy never claims provider refund/release without evidence.

## CI/local cleanup

Use a job-level `finally`/post step to drop the disposable database and delete generated files. A failed cleanup must fail the job. Never point the runner at a host/database name used by production.

## Current evidence boundary

Production runtime UAT is complementary evidence only. It is not a substitute for this automated suite. `pdo_sqlite` remains absent on production and must not be installed there without owner approval.
