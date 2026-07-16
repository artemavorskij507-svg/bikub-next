# Customer Order Workspace — Owner Addendum

## Truth boundary

`App\Support\Orders\CustomerOrderTruth` is the only Customer OS order-detail projection. It wraps `App\Support\Orders\OrderTruth`; it does not define lifecycle, payment, quote, assignment, proof, document, or support state. Ownership remains a privacy-preserving `404` before projection. Financial amounts/statuses come only from the Order, latest `OrderPriceQuote`, and issued/paid/refunded `BillingDocument` rows.

## Realtime dependency report

The server has `laravel/reverb` and the versioned private owned-order event `OrderStatusChanged.v1`. The browser package set does **not** contain `laravel-echo` or a Pusher protocol client. No package was installed in this wave. The Customer OS hook therefore detects a preconfigured `window.Echo` if one is supplied later, and otherwise explicitly reports/uses visibility-aware 15-second polling. Reconnect/online/visibility always refetch authoritative JSON; event payloads are invalidation hints, not business truth. The projection `version` is used as the dedupe/staleness cursor.

## PWA and offline boundary

The service worker is network-only and stores no authenticated customer data in Cache Storage. A currently mounted order remains visible as stale React state if connectivity drops. Every proof mutation is disabled while offline and is never queued or presented as successful. Reconnect triggers an authoritative refetch.

## Notification event × channel matrix

| Event | Database/in-app | Email | SMS | Web Push | Reverb |
|---|---:|---:|---:|---:|---:|
| Order submitted | existing transactional policy | existing policy/preference | existing restricted policy | existing opt-in policy | `OrderStatusChanged.v1` invalidation |
| Worker assigned / accepted | existing order notification | existing policy/preference | existing restricted policy | existing opt-in policy | `OrderStatusChanged.v1` invalidation |
| Order in progress | existing order notification policy | policy-controlled | no new channel in this wave | opt-in policy | `OrderStatusChanged.v1` invalidation |
| Order completed | existing `OrderCompleted` | existing policy/preference | existing restricted policy | existing opt-in policy | `OrderStatusChanged.v1` invalidation |
| Quote ready | existing `QuoteReady` | existing policy/preference | existing restricted policy | existing opt-in policy | polling/refetch of authoritative quote |
| Proof accepted/disputed | existing proof/service audit and support flow | no new producer | no new producer | no new producer | polling/refetch |
| Support reply/resolved | existing support notifications | existing policy/preference | existing restricted policy | existing opt-in policy | support polling (unchanged) |

“Existing policy” means this wave reuses the current producer and preference enforcement; it does not claim provider delivery.
