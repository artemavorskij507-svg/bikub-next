# Production repository reproducibility — 2026-07-11

## Verified state

- Production path: `/var/www/bikube-next`
- Branch: `main`
- Production HEAD before this evidence-closure commit: `ea3ccde81003e261da4c733820d503125fe3084e`
- Local tracking `origin/main`: `bc8d4ccfdc0e7f7d3b6d6f3745081c75ed5f7947`
- Live GitHub `refs/heads/main`: `bc8d4ccfdc0e7f7d3b6d6f3745081c75ed5f7947`
- Ahead count: 110 commits
- Merge base: `bc8d4ccfdc0e7f7d3b6d6f3745081c75ed5f7947`
- Oldest unpublished commit: `1aaa4b2` (2026-07-06, `fix(worker-onboarding): explain what each required document actually is`)
- Latest unpublished commit at inspection: `ea3ccde` (2026-07-11, `feat(customer): harden order truth support and responsive UX`)
- Remote: `git@github.com:artemavorskij507-svg/bikub-next.git`

All 110 subjects are BiKuBe project work in one linear range `origin/main..main`. Git evidence does not prove why they were not pushed or who decided to retain them only on production; that cause is UNKNOWN.

## Current source-of-truth boundary

- Runtime/source actually deployed on this host: production working tree plus local `main`.
- Durable off-host Git source: GitHub `origin/main`, which is 110 commits behind and cannot currently reproduce production.
- Neither location alone is an adequate disaster-recovery source while this divergence remains.

## Recovery today

Before any reconciliation, create and verify an owner-approved off-host backup of:

1. the complete Git repository/bundle including `main` and tags;
2. the exact production HEAD and working-tree cleanliness;
3. required non-secret deployment artifacts and documented secret restoration procedure;
4. database/media backups through the approved runbook;
5. a fresh-clone checkout/build/smoke test in a non-production environment.

Do not copy `.env` or credentials into Git/evidence.

## Recommended reconciliation plan — requires owner approval

1. Freeze production code mutations for the reconciliation window.
2. Create a Git bundle and checksum it; store it off-host.
3. Review `origin/main..main` by logical waves and scan for secrets/large generated artifacts.
4. Create an owner-reviewed remote backup branch such as `production-snapshot-2026-07-11` from exact production HEAD.
5. Push that new branch without force; verify remote hash.
6. Run CI/security/build checks against the snapshot branch.
7. Decide whether GitHub `main` should fast-forward to the reviewed snapshot. Because the range is linear, a normal fast-forward push may be possible, but it must not occur automatically.
8. Protect `main`, require PR/checks, and move future production deployments to reviewed remote commits.
9. Prove recovery by cloning into a clean non-production environment and exercising the documented restore/smoke procedure.

Forbidden: force push, rebase/rewrite of the production chain, deletion of the only production refs, automatic push, or treating a database/media restore as proven without a drill.
