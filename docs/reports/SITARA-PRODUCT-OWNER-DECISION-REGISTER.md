# Product Owner Decision Register

**Date:** 10 November 2026 · Reversible software defaults for isolated exploratory UAT.

| ID | Decision | Default and rationale | Boundary |
|---|---|---|---|
| D-01 | Data environment | Use local Docker Compose with a disposable `*_provisional` PostgreSQL DB and synthetic fixtures | Never point provisional routes/migrations to shared staging or production |
| D-02 | Patient identifiers | Assign `DEMO-UAT-######` after admin confirmation | Official RM remains blocked |
| D-03 | Registration | Accept child/adult forms as pending review; require idempotency key for UAT submission | Attachments are not persisted; no real-data intake |
| D-04 | Consent | Reminder simulation requires synthetic explicit opt-in; unknown state does not send | Actual legal authority/consent remains external decision |
| D-05 | Payments | Keep invoices and payment entries in UAT simulation tables; allow simulated verification | No gateway, bank transfer, actual refund or production ledger mutation |
| D-06 | Messaging | Queue and simulate delivery outcomes locally | No WhatsApp/SMS provider |
| D-07 | Clinical content | Use synthetic non-restricted drafts and templates | No restricted instruments/scoring, real clinical judgment, or real patient data |
| D-08 | Practitioner qualification | Seed clearly synthetic qualification metadata for assignment guard | Not credential verification |
| D-09 | Import | Admin maps selected CSV columns to supported fields; import only synthetic rows; rollback only where no linked operational records exist | Do not import legacy/real patient records |
| D-10 | Time/policy | Store configurable UAT scheduling policy and apply to synthetic availability | Not a clinic-approved operational schedule |
| D-11 | Product scope | Implement reversible defaults without waiting for generic approval artifacts | Escalate actual clinical/legal/financial/consent decisions only |
| D-12 | Local UAT request volume | Allow up to 1,200 requests/minute on routes that exist only in the explicitly gated local provisional UAT stack, so browser journeys can load multiple panels and pages | Shared staging/production API limits remain 60/minute; provisional routes remain absent unless local `*_provisional` guards pass |
| D-13 | Clinical signature/amendment workflow in local exploratory UAT | Permit assigned synthetic practitioners to simulate signing a validated UAT draft; represent the simulated signature as a new immutable version. Corrections after signature create a reasoned amendment draft linked to the signed version; signing that draft creates another immutable version. | Clearly labeled simulation only; does not attest professional identity, constitute a legal signature, or enable real clinical use. Never enable outside the isolated opted-in `*_provisional` environment. |
| D-14 | Anonymous registration draft persistence in local exploratory UAT | Store only partial fields allowed by the selected intake form; issue a random 256-bit resume token, retain its SHA-256 digest in PostgreSQL, keep the token in the current browser tab, and expire drafts 72 hours after their latest save. | Local loopback synthetic UAT only; draft never creates a patient/registration or official RM, no attachments or identity numbers, and never accept real patient data in this sandbox. |

| D-15 | Service enrollment closure | Admin closes a synthetic service enrollment with an effective-through date and reason; the API appends actor/reason history and scheduling rejects new visits after the end date | Existing historical appointments and clinical drafts remain preserved; no cascading deletion or real patient workflow is implied |

Decisions should be revisited when product owners provide concrete workflow feedback. No entry authorizes real-world use or shared-environment mutation.
