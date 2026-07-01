# BiKuBe Filament Plugin And Widget Matrix

Status: planning revision  
Date: 2026-06-19

## Current Package Evidence

Runtime inventory shows Laravel 13, PHP 8.4, Filament 5.6.6, Livewire 4.3.1, Shield 4.2.0, Spatie Permission 7.4.2, Horizon, Pulse, Telescope, Pennant, Medialibrary, Activitylog and Settings.

## Rule

No package or plugin install is authorized by this document. Owner approval is required before installing anything.

## Matrix

| Capability | Existing path | Install needed now? | Notes |
| --- | --- | --- | --- |
| RBAC/admin permissions | Filament Shield + Spatie Permission | No | Configure and audit roles before adding tools. |
| Admin widgets | Filament widgets/pages | No | Build focused readiness widgets locally. |
| Audit logs | Spatie Activitylog and security models | No | Use existing audit/evidence patterns. |
| Media/evidence | Spatie Medialibrary plus private evidence models | No | Keep sensitive documents private. |
| Settings | Spatie Settings and custom settings pages | No | Payment/payout fail-closed settings exist. |
| Monitoring | Horizon/Pulse/Telescope | No | Production exposure must be secured. |
| Maps | Existing Live Operations Map page/data route | No install until provider chosen | Avoid new map provider without owner approval. |
| CMS/page builder | Existing CMS/public site resources | No | Harden publish workflow first. |
| Tables/forms | Filament core | No | Enough for current P0 work. |

## Recommended Widgets

- Launch readiness corridor;
- Owner decision queue;
- Payment/payout blocker summary;
- Dispatch WIP board;
- Worker onboarding review queue;
- Public page honesty checklist;
- Security/evidence alerts.

## Rejected For Now

Do not add marketplace/payment/map/eID/e-sign plugins until the provider and legal operating model are approved.

## Agent Stack

| Agent | Role | Current approved use |
| --- | --- | --- |
| Поплавок | Operating partner / launch COO | Coordinates docs, decisions, evidence and gates. |
| Артём | Visual, UX, public site evidence | Completed public honesty/visual audit. No new task without approval. |
| Валера | Laravel/Filament engineering evidence | Completed corridor audit. No implementation task without approval. |

## Plugin Decision Rules

| Need | Default decision | Reason |
| --- | --- | --- |
| Admin readiness dashboard | Build with existing Filament widgets | Core Filament is enough. |
| Payment provider | No plugin yet | Provider/legal/accounting not approved. |
| Payout/bank transfer | No plugin yet | Workflow and tax treatment not approved. |
| Map/GPS provider | No plugin yet | Privacy and customer visibility policy not approved. |
| eID/e-sign | No plugin yet | Legal basis and retention not approved. |
| Screenshot evidence | Use existing browser tooling only after approval | No need for plugin. |

## Owner Decisions

1. Confirm no new plugin/package installs before legal/provider scope is approved.
2. Decide whether future readiness widgets must use only existing Filament.
3. Confirm agent WIP limit remains two active delegated tasks maximum.

## Risks

- Installing plugins can create migration, config and security obligations.
- Provider plugins may imply readiness before contracts/secrets/webhooks exist.
- Agent fan-out can create inconsistent claims if not gated by Поплавок.
