# BiKuBe Worker Onboarding W3 Document Upload Design

Status: W3B design only. W3C public upload is not approved.

## 1. Recommended access model

- Start with invitation-gated applicant access, not open public upload.
- Preferred future model: short-lived, revocable upload session tied to one `worker_application_id`.
- The session must expose only that applicant's requested checklist items.
- No account creation, WorkerProfile creation, worker role, activation, payout, or dispatch eligibility from upload.
- Upload may move a document from `pending` to `submitted` only; admin approval is separate.

## 2. Private storage plan

- Use existing private media storage for `worker_documents`.
- Files must not be web-public or guessable by URL.
- Download/view must go through authenticated admin permission checks.
- Do not add new disk or `.env` settings without separate owner approval.

## 3. File type/size limits

Recommended future defaults:

- MIME: `application/pdf`, `image/jpeg`, `image/png`, `image/webp`.
- Max size: 10 MB per file, matching current admin resource behavior.
- One active uploaded evidence file per checklist item unless admin explicitly requests replacement.
- Reject executable/archive/office files in W3C unless separately approved.

## 4. Ownership/security guards

W3C must verify all of these server-side:

- upload session exists, is not expired, and is not revoked;
- session belongs to the exact `worker_application_id`;
- target `worker_document.worker_application_id` matches the session;
- target status is `pending` or `rejected`, not `approved`;
- upload does not alter `worker_profiles`, roles, payout, dispatch, or payments;
- CSRF/rate-limit protections are active;
- raw file names are sanitized and not trusted.

## 5. Admin download permission

- Admin download remains protected by `admin.people.documents.download`.
- General admin review requires `admin.people.view` or stricter existing people permission.
- Download/view events should be logged for audit.
- Applicant should not be able to download other applicants' documents.

## 6. Audit log plan

Future W3C should record audit events for:

- upload session created/revoked/expired;
- document uploaded;
- document replaced;
- admin viewed/downloaded document;
- admin approved/rejected document;
- applicant attempted invalid/expired upload.

Each event should include actor/session, timestamp, IP/user-agent where appropriate, document id, application id, and safe reason text.

## 7. Retention/deletion placeholder

Needs owner/legal/privacy decision before W3C:

- retention duration for rejected/withdrawn applications;
- whether applicant can request deletion;
- admin deletion workflow and audit trail;
- backups/log retention reality;
- Norwegian privacy/GDPR wording must be verified before public launch.

## 8. Legal/privacy warnings

Public W3C copy must say:

- document upload is not approval to work;
- upload does not activate worker status;
- upload does not guarantee payout or employment;
- upload does not confirm insurance coverage;
- upload does not confirm legal/tax eligibility;
- BankID/e-sign is not used unless provider integration is separately approved.

## 9. W3C hard gates

Stop before W3C unless owner explicitly approves:

- public upload route/page;
- applicant invitation or usable token;
- file handling code;
- storage config changes;
- account creation;
- WorkerProfile creation;
- worker role assignment;
- activation/approved status;
- payout setup;
- dispatch eligibility;
- contract/e-sign/BankID;
- legal/insurance/tax claims.

## 10. Exact owner approvals needed

Before W3C execution owner must approve:

1. access model: account login vs expiring token vs admin-only;
2. exact document checklist for Narvik/Ballangen pilot;
3. privacy/retention/deletion policy wording;
4. whether uploads are allowed before contract/training phase;
5. admin roles allowed to download documents;
6. whether upload session records may be created in DB;
7. go/no-go for public route and Blade page creation.

## Suggested W3C execution slice, if later approved

- Add route/controller/view for upload session only.
- Allow upload only for existing W2A `worker_documents` rows.
- Set status to `submitted` only.
- Validate with before/after counts proving no profile, role, payout, dispatch, invoice, or payment change.
