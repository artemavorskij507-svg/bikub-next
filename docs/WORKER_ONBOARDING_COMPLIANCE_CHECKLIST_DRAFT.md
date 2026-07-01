# Worker Onboarding and Compliance Checklist Draft

Status: draft for owner/legal/accounting review.
Scope: BiKuBe Norway pilot workers for Narvik / Ballangen local services.
Last reviewed: 2026-06-18.

This document is an operational checklist, not legal or tax advice. Every legal, tax, insurance, transport, food-safety, and employment-classification point must be verified with a Norwegian lawyer, accountant, insurer, or relevant authority before use as a binding policy.

## Operating Principles

- The worker cannot be activated for paid orders until identity, work eligibility, service capability, safety, and payout readiness are reviewed.
- Approval of an uploaded document must never approve the worker automatically.
- BiKuBe must not claim employee/contractor status by label only. The real working arrangement must match Norwegian rules.
- Sensitive worker documents must stay in private storage with access limited to authorized reviewers.
- Any missing or expired required document must block assignment to affected order types.
- Police certificate checks must only be requested where there is a clear legal basis and purpose. Verify with Norwegian lawyer/authority.
- GPS, completion proof, ratings, payout, and compliance statuses must be evidence-based and auditable.

## Onboarding Flow

1. Application intake
   - Capture name, email, phone, desired service area, worker type, vehicle type, capabilities, and experience notes.
   - Require privacy notice acknowledgement before collecting identity or compliance evidence.
   - Set application status to `submitted`.

2. Initial triage
   - Check duplicate applications and existing user/profile links.
   - Confirm service area is inside current pilot scope.
   - Classify intended relationship before activation: employee, temporary employee, staffing/agency, or independent contractor.
   - If classification is unclear, set status to `needs_review` in future workflow and verify with Norwegian lawyer/accountant.

3. Identity and right-to-work review
   - Verify identity document manually.
   - Verify right to work in Norway where relevant.
   - Do not store more identity data than needed for compliance, tax, payout, and dispute handling.

4. Role-specific document review
   - Create required `WorkerDocument` records for the worker's planned services.
   - Upload evidence to private storage only.
   - Review document type, expiry, quality, and match to worker identity.
   - Approve/reject each document with reviewer, timestamp, and note.

5. Safety and service-readiness review
   - Confirm worker understands order lifecycle, customer communication rules, evidence rules, and escalation path.
   - Confirm the worker must not mark pickup, GPS, completion, or payout events unless they happened.
   - Confirm accident/incident reporting path.

6. Payout and tax readiness
   - Do not enable payout until tax/employment model is approved.
   - For employees, verify employer reporting, tax deduction card, a-melding, holiday pay, and required insurance obligations with accountant.
   - For contractors, verify business registration/invoicing/tax treatment and misclassification risk with accountant/lawyer.

7. Activation decision
   - Approve only when mandatory checks for the assigned service type are complete.
   - Record decision reason.
   - Limit activation by service category and zone when needed.

8. Ongoing monitoring
   - Re-check expiring documents before assignment.
   - Suspend affected capabilities when documents expire or support/compliance incidents are unresolved.
   - Review incidents after customer complaints, missing proof, unsafe driving, food-safety issues, or payout disputes.

## Minimum Worker Documents

Use current `WorkerDocument.document_type` values where possible.

| Current type | Applies to | Required before activation | Review notes |
| --- | --- | --- | --- |
| `identity` | All workers | Yes | Confirm identity; avoid copying extra unnecessary data. |
| `work_permission` | Workers without clear unrestricted work right | Conditional | Verify right to work in Norway; lawyer/accountant review required for edge cases. |
| `driver_license` | Vehicle delivery, bulky delivery, moving, tow/roadside | Yes for driving roles | Check class, validity, expiry, and match to worker. |
| `vehicle_registration` | Worker-owned vehicle use | Yes when vehicle is used | Check vehicle type and registration data needed for dispatch suitability. |
| `insurance` | Vehicle use, moving, tow/roadside, higher-risk tasks | Yes when relevant | Verify with insurer which coverage is mandatory/adequate. |
| `tax_information` | Paid workers | Yes before payout | Verify employee vs contractor process with accountant. Do not store bank/tax secrets in notes. |
| `other` | Food handling, equipment, partner-specific requirements | Conditional | Use specific metadata labels until dedicated document types exist. |

## Role and Document Matrix

This is the pilot activation matrix for Narvik / Ballangen. It is intentionally conservative and must be verified with Norwegian lawyer/accountant/insurer before live use.

Legend:

- Required = must be approved before the worker can receive this order type.
- Conditional = required only when the condition applies.
- Blocked = do not launch until owner approves a separate legal/insurance review.
- Current type = can be stored with existing `WorkerDocument.document_type`.
- Future type = should become a dedicated product field/document type instead of long-term use of `other`.

| Worker role / service capability | Current document types | Future document types / metadata | Activation gate | Assignment blocker |
| --- | --- | --- | --- | --- |
| All paid workers | `identity`, `tax_information`, conditional `work_permission` | `privacy_acknowledgement`, `order_proof_acknowledgement`, `incident_policy_acknowledgement`, `contract_or_assignment_terms` | Identity and right-to-work reviewed, relationship model classified, payout/tax readiness verified before payout. | Missing identity, unresolved work eligibility, missing tax/payout readiness for paid work, unclear employee/contractor model. |
| Grocery delivery by walking/bicycle | `identity`, `tax_information`, conditional `work_permission`, `other` | `food_safety_acknowledgement`, `partner_pickup_protocol`, `gps_acknowledgement` | Can be pilot-ready after food handling instructions and manual dispatch rules are acknowledged. | Missing food handling acknowledgement, unresolved partner pickup rules, unsupported zone. |
| Grocery delivery by car/van | `identity`, `tax_information`, `driver_license`, `vehicle_registration`, `insurance`, conditional `work_permission`, `other` | `hse_card`, `food_safety_acknowledgement`, `vehicle_safety_check`, `gps_acknowledgement` | Same as grocery delivery plus vehicle, insurance, and HSE-card review where applicable. | Expired license, no vehicle/insurance review, no HSE-card decision where required, vehicle unsuitable for order. |
| Meal delivery / GLF MaT pickup | Same as grocery delivery role by transport mode | `partner_pickup_protocol`, `sealed_package_acknowledgement`, `delay_escalation_acknowledgement` | Partner-specific pickup and delay rules acknowledged before partner orders. | Missing partner protocol, repeated support/quality incident, unsafe food handling concern. |
| Bulky delivery helper, no driving | `identity`, `tax_information`, conditional `work_permission`, `insurance` if covered individually, `other` | `lifting_safety_acknowledgement`, `property_damage_acknowledgement`, `two_person_rule_acknowledgement` | Basic lifting, damage prevention, photo proof, and escalation rules acknowledged. | Missing safety acknowledgement, order requires driver/vehicle role, one-person assignment for heavy item. |
| Bulky delivery / moving driver | `identity`, `tax_information`, `driver_license`, `vehicle_registration`, `insurance`, conditional `work_permission`, `other` | `hse_card`, `vehicle_safety_check`, `load_securing_acknowledgement`, `lifting_safety_acknowledgement` | Vehicle suitability, goods handling insurance, HSE-card decision, and load securing rules reviewed. | Expired vehicle/driver evidence, missing HSE-card decision, order exceeds vehicle or safety limits. |
| Handyman / personal tasks, unregulated | `identity`, `tax_information`, conditional `work_permission`, `insurance`, `other` | `capability_check`, `scope_limit_acknowledgement`, `property_damage_acknowledgement` | Capability approved only for explicitly allowed task classes. | Task is regulated or outside approved capability; missing insurance review; customer vulnerability concern not reviewed. |
| Eco disposal | `identity`, `tax_information`, conditional `work_permission`, vehicle docs when driving, `other` | `waste_handling_acknowledgement`, `dropoff_proof_acknowledgement` | Waste handling and proof-of-dropoff rules acknowledged; municipality/authority obligations verified for launch. | Waste type not supported, no dropoff evidence path, hazardous/regulated waste request. |
| Roadside / tow | `identity`, `tax_information`, `driver_license`, `vehicle_registration`, `insurance`, `other` | `equipment_check`, `roadside_safety_training`, `tow_permission_review` | Blocked until separate owner-approved legal, insurance, safety, and transport review is complete. | Always blocked for live orders until separate launch approval. |
| Worker using car/van to transport goods of others | `driver_license`, `vehicle_registration`, `insurance`, `other` | `hse_card` | HSE-card requirement must be checked before activation for car/van goods transport roles. | Missing or unresolved HSE-card decision where the role falls under Arbeidstilsynet HSE-card scope. |

Recommended future document types:

- `food_safety_acknowledgement`
- `hse_card`
- `background_check_authorization`
- `police_certificate_result`
- `hse_training_acknowledgement`
- `equipment_check`
- `contract_or_assignment_terms`
- `payout_method_verification`
- `vehicle_safety_check`
- `incident_policy_acknowledgement`

## Service-Specific Checks

### Grocery Delivery

- Identity approved.
- Work eligibility approved if applicable.
- Driver license approved if using car/van/motor vehicle.
- Vehicle registration approved if using worker-owned vehicle.
- Insurance reviewed for business delivery use.
- Food handling instructions acknowledged: clean transport area, separation from contaminants, timely delivery, no unsafe temperature claims unless process is verified.
- Verify food-safety obligations with Mattilsynet before representing BiKuBe as food-safe certified.

### Meal Delivery / GLF MaT Partners

- Same as grocery delivery.
- Add partner pickup protocol acknowledgement.
- Confirm worker must not open sealed food packages unless instructed by partner/customer.
- Confirm delay/escalation process for hot/cold food.
- Verify whether BiKuBe, partner, or worker needs registration/controls for the specific food operation with Mattilsynet.

### Bulky Delivery / Moving

- Identity approved.
- Driver license and vehicle registration approved when using vehicle.
- Insurance reviewed for goods handling, customer property damage, and injury risk.
- Basic lifting, load securing, stair/carry risk, and photo proof rules acknowledged.
- Two-person assignment rule should be considered for heavy items.
- Verify vehicle weight, dimensions, and professional transport/licensing obligations with Statens vegvesen where relevant.

### Handyman / Personal Tasks

- Identity approved.
- Work eligibility approved if applicable.
- Capability review by task class.
- Insurance reviewed for property damage and personal injury.
- Do not allow electrical, plumbing, regulated construction, locksmith, child/elder care, medical, or other regulated tasks without a separate legal/qualification review.
- Police certificate must not be requested by default. Verify legal basis before any background/police certificate workflow.

### Eco Disposal

- Identity approved.
- Vehicle documents approved when using vehicle.
- Waste handling instructions acknowledged.
- Confirm proof-of-dropoff rules where recycling station or partner evidence is required.
- Verify waste transport/disposal obligations with municipality/relevant authority before launch.

### Roadside / Tow

- Treat as high-risk until separate legal/insurance review is complete.
- Require driver license, vehicle registration, insurance, equipment check, and service-specific competence review.
- Verify tow/roadside transport permissions, insurance, safety procedures, and emergency limitations with Statens vegvesen/insurer/lawyer.
- Do not launch live roadside/tow without owner approval.

## Compliance Gates

### Gate A: Application Accepted for Review

- Application record exists.
- Privacy notice acknowledged.
- Service scope selected.
- No worker activation yet.

### Gate B: Documents Submitted

- Required document records created.
- Evidence stored privately.
- No public URLs for evidence.
- Malware/format policy follows private worker evidence retention policy.

### Gate C: Compliance Review Passed

- Required documents approved.
- Expiry dates recorded where applicable.
- Reviewer notes are factual and non-sensitive.
- Open support/compliance tickets resolved or accepted by owner.

### Gate D: Pilot Activation

- Worker profile linked to approved application.
- Allowed service categories/zones recorded.
- Dispatch/admin can see restrictions.
- Worker has acknowledged order proof, GPS, incident, customer communication, and cancellation rules.

### Gate E: Payout Enabled

- Employment/contractor model verified.
- Tax workflow verified.
- Insurance model verified.
- Payout profile approved.
- No payout until completed order evidence and payout review pass.

## Admin/Product Gaps to Track

- Add explicit application status for `needs_compliance_review` or `blocked_compliance`.
- Add dedicated document types instead of overusing `other`.
- Add document expiry alerts and assignment blocking.
- Add service-category capability matrix on worker profile.
- Add worker acknowledgement records for privacy, GPS, completion proof, incident reporting, and customer communication rules.
- Add reviewer checklist UI so approvals are consistent and auditable.
- Add legal-basis field for police/background checks before any collection.
- Add retention schedule per document type.

## Source Notes

- Arbeidstilsynet states an employee performs work for and is subordinate to someone else, while an independent contractor is clearly independent: https://www.arbeidstilsynet.no/en/pay-and-engagement-of-employees/who-is-considered-an-employee/
- Arbeidstilsynet states all employees must have a written contract and the employer is responsible for it: https://www.arbeidstilsynet.no/en/pay-and-engagement-of-employees/contract-of-employment/
- Skatteetaten employer guidance states employers handle salary reporting, tax deduction cards, and employer national insurance contributions: https://www.skatteetaten.no/en/business-and-organisation/foreign/employer/
- Skatteetaten states employers must obtain tax deduction cards, deduct tax, and register employees through a-melding: https://www.skatteetaten.no/en/business-and-organisation/employer/tax-deduction-cards-and-tax-deductions/how-to-deduct-the-correct-amount-of-tax/
- Arbeidstilsynet states all employers must have occupational injury insurance for employees: https://www.arbeidstilsynet.no/en/contact/give-notice-about-occupational-accident/occupational-injury-insurance/
- Altinn notes mandatory occupational injury insurance for employees and recommends assessing relevant business insurance: https://info.altinn.no/en/start-and-run-business/working-conditions/employment/obligatory-and-voluntary-insurance/
- Politiet explains police certificate applications and purpose-based use: https://www.politiet.no/en/english/police-certificate-of-conduct/apply-for-police-certificate-of-conduct-as-a-private-individual/
- Mattilsynet is the Norwegian Food Safety Authority responsible for food-safety supervision: https://www.mattilsynet.no/en
- Statens vegvesen is responsible for road users, vehicles, and road transport information: https://www.vegvesen.no/en/
- Statens vegvesen states driving-time/rest rules apply to goods transport by road when maximum authorised mass exceeds 3.5 tonnes: https://www.vegvesen.no/en/vehicles/professional-transport/driving-time-and-rest-periods/to-whom-do-the-rules-apply/

## Owner Decisions Needed Before Implementation

1. Choose initial worker relationship model for Narvik/Ballangen pilot: employee, contractor, or mixed model.
2. Confirm which services are allowed in pilot phase and which are blocked until separate review.
3. Approve whether BiKuBe will collect police/background evidence at all, and for which legally supported purpose.
4. Select accountant/lawyer/insurer review path for tax, employment classification, and insurance.
5. Approve product work to add missing document types, expiry blocking, and worker acknowledgement records.
