# Rewards queue foundation: event, queue, lock, and rollback map

**Activation state:** foundation only. Nothing in this document or its companion classes is registered in `routes/console.php`, `bootstrap/app.php`, a provider, cron, systemd, Supervisor, Horizon, or production environment. No Rewards worker or scheduler is enabled by this change.

## Exact event and queue map

| Intended minute scan | Due row | Job payload | Queue | Execution-time operation | Existing lifecycle call | Economic event on success |
|---|---|---|---|---|---|---|
| `* * * * *` maturity | pending grant with `matures_at <= now()` | `ProcessRewardGrantMaturity(grant_id)` | `rewards` | `pending_maturity` | `RewardGrantLifecycleService::mature(grant_id)` | balance debt/credit, earn ledger, grant `available` |
| `* * * * *` expiry | available grant with `expires_at <= now()` | `ProcessRewardGrantExpiry(grant_id)` | `rewards` | `expiry_accounting` | `RewardGrantLifecycleService::expire(grant_id)` | balance debit/expired total, expire ledger, grant `expired` when unreserved |

The schedule is represented only by `RewardsScheduleDefinition::entries()`. It does not scan or dispatch. A later activation change must supply a bounded, idempotent due-row dispatcher and register it explicitly under separate approval.

## Execution gate map

Before either lifecycle service is invoked, the worker re-reads all state and fails closed unless:

1. the grant exists;
2. its policy exists and is currently `active`;
3. `effective_from` is present and not in the future;
4. `program_enabled` is exactly `true`;
5. maturity additionally requires `earning_enabled` exactly `true`;
6. frozen policy provenance exists on the grant;
7. `RewardSafetyOperationGate` validates the frozen contract checksum and persisted safety state;
8. the current operation is allowed by the current kill-switch generation.

A denied gate returns without calling the lifecycle service. Therefore it creates no balance, ledger, grant-state, redemption, counter, or budget mutation. Safety-gate denial telemetry already owned by `RewardSafetyOperationGate` remains permitted.

## Deterministic transport identity

| Transition | Unique/overlap key |
|---|---|
| maturity | `rewards:v1:grant:{grant_id}:maturity` |
| expiry | `rewards:v1:grant:{grant_id}:expiry` |

Each job uses both `ShouldBeUnique` (120-second uniqueness lease) and `WithoutOverlapping` (30-second release, 90-second stale-lock expiry). These are transport controls, not substitutes for lifecycle transaction locks or ledger idempotency.

## Explicit lock order

The queue middleware lock is acquired before application code. Inside existing lifecycle transactions, lock acquisition order is intentionally:

1. queue overlap lock (`rewards:v1:grant:{id}:{transition}`);
2. safety-state row lock in `RewardSafetyOperationGate`;
3. transaction begins in `RewardGrantLifecycleService`;
4. candidate grant is read for due/state checks;
5. loyalty balance row is inserted-if-missing, then locked `FOR UPDATE`;
6. grant row is locked `FOR UPDATE`;
7. redemption/reservation rows are read only after balance and grant locks;
8. balance, ledger, and grant writes occur; transaction commits;
9. queue overlap lock is released.

Do not invert balance/grant locking in another lifecycle path. Cross-grant work for one user must sort by user ID and then grant ID before acquiring locks.

## Retry, failure, and dead-letter map

- Attempts: `5`
- Maximum exceptions: `3`
- Timeout: `60s`, fail on timeout
- Backoff: `10s`, `30s`, `120s`, `300s`
- Unhandled lifecycle exceptions escape `handle()` so Laravel owns retry accounting.
- On terminal failure Laravel's configured failed-job provider inserts the payload into `failed_jobs`; `failed()` only emits the structured message `Rewards queue job exhausted retries` with queue, job, transition, grant, identity, and exception fields.
- Operators must inspect/retry/delete dead letters through standard Laravel queue operations. This foundation adds no automatic replay.

## Transaction and rollback map

| Failure point | Rollback boundary | Result |
|---|---|---|
| Gate denied before lifecycle | no economic transaction entered | no economics; job completes as blocked |
| Exception before lifecycle writes | lifecycle DB transaction | no economic writes; job retries |
| Exception during balance/ledger/grant writes | lifecycle DB transaction | all lifecycle writes roll back together; job retries |
| Deadlock/serialization failure | lifecycle transaction retries up to its existing transaction retry count; then job retry policy | no partial commit |
| Attempts/max exceptions exhausted | Laravel worker failure boundary | payload persisted to `failed_jobs`, structured failure log emitted |

## Exact rollback / disable action

Because this foundation is unregistered, rollback is preserving that absence: do not register the descriptor, do not start a worker consuming `rewards`, and do not add an external timer. If a future activation is rolled back, remove/disable only that separately approved dispatcher registration and stop the dedicated `rewards` worker; queued payloads remain inert until explicitly drained or deleted under an operator decision.
