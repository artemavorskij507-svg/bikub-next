# BiKuBe agency-agents factual inventory and Guardian composition

**Audit date:** 2026-07-11

## What was actually verified

The current Hermes tool registry exposed `agency_agents_search`, `agency_agents_inspect`, and `agency_agents_load`.

| Exact slug | Display name | Repository-relative source | Inspect | Load | Independent profile response | Status |
|---|---|---|---|---|---|---|
| `operations-manager` | Operations Manager | `specialized\\operations-manager.md` | success | success; full instructions returned | UNKNOWN — this toolset exposes instruction loading, not a separate invoke endpoint | AVAILABLE/LOADED |
| `business-strategist` | Business Strategist | `specialized\\business-strategist.md` | success | success; full instructions returned | UNKNOWN | AVAILABLE/LOADED |
| `mobile-app-builder` | Mobile App Builder | `engineering\\engineering-mobile-app-builder.md` | success | success; full instructions returned | UNKNOWN | AVAILABLE/LOADED |
| `ui-designer` | UI Designer | `design\\design-ui-designer.md` | success | success; full instructions returned | UNKNOWN | AVAILABLE/LOADED |
| `technical-consultant` | Technical Consultant | `gis\\gis-technical-consultant.md` | success | success; full instructions returned | UNKNOWN | AVAILABLE/LOADED |

## Provenance limits

- **VERIFIED:** exact slugs, names, divisions, descriptions and repository-relative source paths returned by `agency_agents_inspect`.
- **VERIFIED:** `agency_agents_load` returned the complete profile instructions in this Hermes run.
- **UNKNOWN:** absolute installation/cache path used internally by the integration. Search under user-visible Hermes files did not reveal a repository checkout.
- **UNKNOWN:** installed repository commit/version. No local `.git` provenance or integration version endpoint was found. No commit is inferred from dates or GitHub main.
- **UNKNOWN:** standalone “agent returns response” smoke test, because available agency tools search/inspect/load instructions but do not expose a profile invocation endpoint. Subagents were separately delegated by Hermes with the loaded disciplines; that proves Hermes delegation works, not that each agency profile is an independently callable runtime.

## Guardian is not a stock profile

`BIKUBE BUSINESS OPERATING SYSTEM GUARDIAN` is a new BiKuBe-specific operating gate, not a claimed msitarzewski/agency-agents role.

### Composition
- `operations-manager`: SIPOC, Lean flow, variation/waste, bottleneck capacity, CTQ, SOP, operating cadence.
- `business-strategist`: business model, competitive position, one-axis growth and scale decisions.
- BiKuBe skills/Graphify: Order truth, Norway constraints, no-fake, production/payment/dispatch owner gates.
- CFO/legal/security disciplines are consulted only when their domain is touched; they do not silently expand Guardian authority.

### Duplication
Both stock profiles discuss KPIs, decision frameworks and execution planning. Guardian resolves overlap by assigning operational control/capacity to Operations Manager and market/business-model questions to Business Strategist; verified Order/runtime evidence outranks both recommendations.

### Conflicts/non-fit
- Generic growth advice may reward volume before reconciliation/capacity evidence; BiKuBe hard gates override it.
- Generic KPI targets and benchmark numbers are not Norway/BiKuBe evidence and remain UNKNOWN.
- Generic role language cannot authorize Norwegian legal, VAT, worker-classification, payment, payout or dispatch decisions.
- Generic automation advice cannot override owner gates, privacy or no-fake controls.

## Guardian implementation

- **Configuration/storage:** `C:\\Users\\New\\AppData\\Local\\hermes\\profiles\\koder\\skills\\bikube\\bikube-business-guardian\\SKILL.md`.
- **Load smoke test:** `skill_view(name='bikube-business-guardian')` returned `readiness_status: available`, full content, no missing commands/env/credentials.
- **Invocation:** main Hermes agent loads this skill, queries Graphify, then may delegate a bounded review with the exact evidence/scope. The Guardian never invokes itself or production tools.
- **Decision storage:** verified review artifacts under `docs/governance/business-guardian/`; main agent updates Graphify after validation. No `BIKUBE_AGENT_CONTEXT.md` is created.
- **Allowed verdicts only:** `READY`, `READY WITH LIMITS`, `MANUAL OPERATION ONLY`, `BLOCKED`, `STOP`.
- **Blocking rights:** may block a recommendation/automation/scale proposal when a hard gate is red/unknown/stale/missing. It cannot modify production, migrate, activate Rewards, change payment/refund/payout/legal structure or override the owner.
- **Loop prevention:** one review per decision/evidence hash; no recursive Guardian delegation; precedence is owner decision → law/safety/no-fake hard block → verified runtime evidence → recommendation.

## Initial verdict

`BLOCKED` for scale, because owner-approved thresholds, complete unit-economics evidence, bottleneck capacity baseline, signed reconciliation and drilled critical SOP evidence are not yet verified. This does not block the current no-migration Customer OS quality improvements.
