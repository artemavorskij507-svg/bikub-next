# BiKuBe Narvik kommune GIS audit and service-area ADR

**Evidence date:** 2026-07-11
**Status:** decision support only; no schema, geometry import, migration or operational-zone activation performed.

## 1. Fact classification

### OWNER DECISION
- Customer LK: responsive web; future iOS and Android apps.
- Worker LK: iOS and Android apps; no public worker-facing web product.
- Admin, Partner and Operations surfaces remain web unless the owner changes this.
- BiKuBe intends to evaluate the whole Narvik kommune, not only the Narvik/Ballangen labels.

### VERIFIED — official administrative identity and boundary
- Narvik municipality identifier is **1806**. Official API result: `https://api.kartverket.no/kommuneinfo/v1/kommuner/1806`.
- Official polygon endpoint: `GET https://api.kartverket.no/kommuneinfo/v1/kommuner/1806/omrade`.
- Runtime response on 2026-07-11 returned Narvik/1806 as GeoJSON-like `MultiPolygon`, CRS `EPSG:4258`.
- Kartverket states that municipal datasets show Norway’s official administrative division and derive from cadastral/property and official boundary sources.
- Dataset metadata UUID: `041f1e6e-bdbc-4091-b48f-8a5990f3cc5b`; reference date 2026-01-01; dataset update 2025-12-10; stated frequency annual, with updates around effective dates of in-year boundary adjustments.
- Available dataset formats include GeoJSON, GML, PostGIS, FGDB and SOSI; API forms include REST/WFS/WMS.

### VERIFIED — official address source
- Address API: `https://ws.geonorge.no/adresser/v1` (OpenAPI 1.2.0).
- Search: `GET /sok`; point search: `GET /punktsok`.
- The official description says it queries Matrikkelen addresses and requires no login/authorization.
- `kommunenummer=1806` can constrain standard search.
- Default/output CRS is EPSG:4258; supported `utkoordsys` accepts an SRID such as 25833 or 3857.
- Response fields include original official address text, municipality number/name, postal data, representation point, `stedfestingverifisert`, and object `oppdateringsdato`.
- Service returns at most the first 10,000 results; `treffPerSide` maximum is 1,000. This is a result-size constraint, not a documented request-rate limit.

### VERIFIED — authentication, licence and attribution
- Administrative Units and Address APIs state no login/authorization is required.
- Kartverket’s free products are licensed CC BY 4.0 for commercial and non-commercial use.
- Required attribution: `© Kartverket`, linked to Kartverket where possible.
- Kartverket disclaims fitness/accuracy liability; BiKuBe must validate for its use case.

### UNKNOWN
- Request-per-second/day rate limits for these exact APIs: **UNKNOWN**; no official numeric limit found in reviewed docs.
- API uptime/SLA: **UNKNOWN**.
- Address API record-level update propagation frequency: **UNKNOWN** beyond the returned object update timestamp.
- Exact positional accuracy for every address: **UNKNOWN**; use `stedfestingverifisert` and do not turn representation points into delivery-proof coordinates.
- Whether a downloaded PostGIS distribution requires PostGIS extension in BiKuBe production: depends on chosen option and is **UNKNOWN/NOT APPROVED**.
- Commercial map, route, traffic and ETA provider: **UNKNOWN**.

## 2. Five different concepts — never collapse them

A. **Municipality boundary:** official administrative Narvik/1806 polygon.

B. **BiKuBe commercial launch area:** owner-approved territory where BiKuBe markets/intakes requests. It may be smaller than the municipality.

C. **Operational subzones:** internal pricing/travel/capacity/safety/recovery partitions. None are approved yet.

D. **Scenario availability:** scenario-specific policy for a validated address/zone and time.

E. **Current operational capacity:** real ability to accept and execute now.

`inside Narvik kommune != commercially launched != scenario allowed != worker available != capacity available != promised time`.

## 3. Address normalization and privacy contract

### RECOMMENDATION
Keep both:
- `original_customer_text` immutable for support/audit;
- normalized official components and source response identifiers/fields;
- coordinates only when actually resolved, with CRS, source, verification flag and timestamp;
- a canonical Order Address Snapshot frozen at submission.

Do not send entrance, floor, doorbell, instructions, on-site contact, customer name or order data to a public geocoder when only street-address normalization is needed. Cache only what policy permits. Define retention/deletion separately for saved CustomerAddress versus legally/audit-required Order snapshot. Mask sensitive instructions from broad admin lists/logs.

## 4. ADR options

| Option | Dependency | Accuracy/latency | Outage | Privacy | Complexity/cost | Testing/rollback |
|---|---|---|---|---|---|---|
| A. Runtime external API | Kartverket Address + Kommuneinfo each check | current provider response; network latency | serviceability unavailable or manual fallback | address leaves BiKuBe for official API | low initial ops; dependency/SLA unknown | contract fixtures, timeout/circuit breaker; switch to manual |
| B. Local versioned geometry | downloaded official municipality dataset | deterministic point-in-polygon; refresh cadence required | boundary checks continue offline | coordinates remain local | import/validation/versioning; GIS DB choice unresolved | checksums, validity/topology tests, previous-version rollback |
| C. Hybrid | official address lookup + local serviceability geometry | normalized address plus deterministic local policy | cached/manual address fallback; local boundary survives | minimize outbound fields | moderate; clear provenance/versioning | provider fixtures + geometry tests + rollback both layers |
| D. Manual launch-zone config | owner-maintained address/postcode/zone decisions | lower precision; human latency | operational if external APIs fail | minimal external disclosure | operational workload and consistency risk | dual review, audit log, expiry, revert config |

### RECOMMENDATION — not owner decision
Choose **Option C** after a no-migration spike: official Kartverket address lookup, locally versioned official municipality geometry, and a separately owner-controlled commercial/operational policy layer. Keep Option D as explicit manual fallback. This avoids making every checkout dependent on an external polygon call while preserving authoritative address provenance.

Do not use the API’s municipality bounding box as a serviceability polygon. Do not create operational subzones from geography alone.

## 5. Required failure behavior

- Address not found: preserve text; show `manual review`, not `invalid customer`.
- Multiple matches: customer selects; no silent first-result choice.
- Unverified coordinates: manual verification; no exact-distance promise.
- API timeout/429/5xx: retain draft and customer input; offer retry/manual review; no false unsupported-area result.
- Geometry missing/invalid/version expired: disable automatic serviceability and use audited manual decision.
- Inside municipality but outside commercial/scenario/capacity policy: show the exact safe reason class without promising worker/slot.
- Every serviceability result stores source/version/check time/reason code and manual override actor/reason/expiry.

## 6. Owner gate before migration

BLOCKED until owner approves:
- ADR option and fallback;
- CustomerAddress/OperationZone/ScenarioAvailability schema;
- geometry storage technology;
- commercial launch scope and initial manual policy;
- privacy retention/deletion and Kartverket attribution placement;
- refresh owner and boundary-version procedure;
- operational subzones, pricing and scenario-capacity rules.

## Official sources
- Kartverket API/data: https://www.kartverket.no/api-og-data
- Boundary data: https://www.kartverket.no/api-og-data/grensedata
- Terms: https://www.kartverket.no/api-og-data/vilkar-for-bruk
- Municipality API OpenAPI: https://api.kartverket.no/kommuneinfo/v1/openapi.json
- Narvik polygon: https://api.kartverket.no/kommuneinfo/v1/kommuner/1806/omrade
- Address OpenAPI: https://ws.geonorge.no/adresser/v1/openapi.json
- Official municipality dataset metadata: https://kartkatalog.geonorge.no/metadata/administrative-enheter-kommuner/041f1e6e-bdbc-4091-b48f-8a5990f3cc5b

## Graphify / evidence
- Graph queried: yes
- Source types: OFFICIAL / SERVER / PLANNED / GAP
- Runtime verified: official endpoints returned data; no BiKuBe GIS runtime exists or is claimed
- Unknowns: numeric rate limits, SLA, final provider/stack, approved commercial subzones/capacity
- No-fake risk: municipality membership is explicitly separated from serviceability and capacity
