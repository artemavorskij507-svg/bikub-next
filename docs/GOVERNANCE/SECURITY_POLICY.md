# Security Policy

**Purpose:** Define security, privacy, RBAC, and production safety expectations.  
**Status:** Governance draft for owner review.  
**Scope:** BiKuBe / Bikubi OS.  


**Related:** QUALITY_GATES.md, IMPLEMENTATION_POLICY.md

---


## Security Principles
- Least privilege for every role.
- 2FA/passkeys for admin, finance, security, and break-glass accounts.
- Private storage for worker documents, payout evidence, support attachments, completion proof, and audit exports.
- Webhook signature verification and idempotency before real money flows.
- Step-up authentication for payout, refund, role, provider-secret, audit-export, and evidence override actions.
- Logs and exports must redact secrets and sensitive personal data.

## Production Safety
Never expose secrets, raw identity documents, private storage paths, payment credentials, session cookies, or webhook signatures.
