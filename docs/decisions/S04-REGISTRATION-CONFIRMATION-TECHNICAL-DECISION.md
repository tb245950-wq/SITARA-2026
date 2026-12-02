# S04/S10 — Registration Confirmation and RM Issuance Decision

**Status: PARTIALLY APPROVED BY TECHNICAL LEAD — Batch 3.2D technical contract.** The user reports that the Technical Lead explicitly approved the contract in the project conversation. This records only that communicated provenance; no signature, name, signing date, or external evidence URL is asserted. The approval authorizes the technical foundation described below, but leaves RM format and the mandatory patient identity field set as deployment gates. This is development-baseline approval, not JMC UAT acceptance.

## Repository evidence

- `patients` and `rm_records` migrations/models exist from Batch 3.2C. Patient has no identity fields; RM number is unique `VARCHAR(30) NOT NULL`.
- No intake/registration table, confirmation endpoint, or registration service exists.
- `TechnicalAccess` contains only generic technical roles (`system-administrator`, `admin`, therapist/psychologist role codes) and permissions `dashboard.read`, `users.read`, `users.write`, `services.read`, `services.write`, `roles.manage`. `patients.registration.confirm` is not registered. The technical `admin` role is not an approved Admin Klinik role.
- `administrative_audit_events` exists only through the technical-admin migration; its `actor_id` is nullable and has no FK. `AdministrativeAudit::metadata()` currently supports technical user/service/role events and rejects a registration entity. `security_audit_events` is a separate technical authentication log.
- `MedicalRecordNumberGenerator` is an interface only. No concrete format or allocator exists. Clinical routes remain unavailable.

## Decisions requested

| # | Contract | Recommendation for approval | Exact decision required / approval owner | Status |
|---:|---|---|---|---|
| 1 | Registration persistence | Create `patient_registrations` with the approved states `PENDING_VERIFICATION`, `CONFIRMED`, `REJECTED`, identity payload, verified-patient selection, and resulting patient link. | Exact table/key/state scope approved by Technical Lead. | **APPROVED BY TECHNICAL LEAD** |
| 2 | Confirmation and idempotency | Lock registration row in a PostgreSQL transaction. Confirmed retry returns original Patient/RM; state and unique constraints protect repeat requests. | Row lock, database-backed idempotency, rollback and retry behavior approved. | **APPROVED BY TECHNICAL LEAD** |
| 3 | Admin Klinik role mapping | Dedicated `admin_klinik`; distinct from technical `admin` and `system-administrator`. | Role code and fail-closed distinction approved. | **APPROVED BY TECHNICAL LEAD** |
| 4 | Permission | Exact permission `patients.registration.confirm`, enforced server-side together with `admin_klinik` role. | Permission/role binding approved. | **APPROVED BY TECHNICAL LEAD** |
| 5 | RM format and allocation | PostgreSQL sequence allocator plus injectable configurable formatter. Number format is not specified or inferred; issuance remains disabled until an approved formatter is configured. A sequence may have gaps after rollback; gaplessness, start/reset rules, and number-reissue exceptions are not decided here. | Allocator approach approved; official format/configuration remains a deployment gate. | **PARTIAL — allocator approved; format pending** |
| 6 | Audit | Dedicated append-only `application_audit_events`, transactionally written, actor and registration/patient/RM references, no identity or clinical payload. | Dedicated event storage, append-only behavior, actor capture and metadata boundary approved. Retention/read-policy beyond the event remains outside this scope. | **APPROVED BY TECHNICAL LEAD** |
| 7 | Minimum identity fields and validation | Use only source-derived identity keys from verified JMC form extraction. Keep identity values nullable in storage; do not collect identity number. Confirmation requires a non-empty configured approved-required field list. | Source-based fields approved as implementation basis; exact required field list remains pending. | **PARTIAL — field candidates approved; requiredness pending** |
| 8 | Existing patient/RM and legacy records | Reuse only an explicitly selected and verified Patient with an existing RM. Never match/merge based only on names or dates. Hold missing-RM legacy records for manual review. | Explicitly verified reuse/no auto-merge approved. Legacy exception/correction workflow remains pending. | **PARTIAL — reuse rule approved; exceptions pending** |

## Required implementation boundary after approval

Implemented under the reported Technical Lead approval: additive registration/RM-sequence/audit migrations, server-side role/permission checks, confirmation service/endpoint, formatter seam, and synthetic PostgreSQL tests. Production issuance remains disabled unless the JMC RM format and approved mandatory identity keys are explicitly configured. The transaction is limited to registration, Patient, RM, and audit; no appointment, payment, or clinical-document side effects. A confirmed retry returns the original result without allocating another number or duplicating the success event.

The protected endpoint is `POST /api/admin/patient-registrations/{registration}/confirm`. It requires a first-party authenticated session plus `admin_klinik` and `patients.registration.confirm`; unauthenticated requests receive 401, other roles receive 403. Closed format/identity gates return 503; invalid state returns 409; missing required approved identity fields returns 422. A first confirmation returns 201 and a replay returns 200 with the original identifiers. An intake/registration submission endpoint is not added in this slice; the confirmation endpoint consumes a pending registration created by an approved intake path.

The integration suite must cover intake-only no-RM, guest/unauthorized denial, pending confirmation, existing Patient reuse, same-registration retry, concurrent same/different registrations, duplicate number rejection, identity-review hold/no merge, audit rollback, legacy conflicts, and absence of appointment/payment/document writes. Test only on a pinned disposable PostgreSQL cluster.

## Approval record

| Decision revision | Approved choices / scope | Approver name and role | Date | Evidence locator | Exceptions |
|---|---|---|---|---|---|
| Batch 3.2D technical contract | Registration table and states; database-backed idempotency/row locking; dedicated role/permission; PostgreSQL sequence and configurable formatter; append-only application audit; source-derived identity fields; explicitly verified patient reuse/no merge | Name not supplied; Technical Lead (as reported by user) | No signing date supplied | User-provided project conversation; no external locator/signature supplied | RM format and mandatory identity field list remain disabled gates; no final JMC UAT acceptance implied |

No approval beyond the scoped Technical Lead declaration in this decision is implied. RM-format and mandatory-identity gates remain closed until configured from approved inputs; unrelated clinical, consent, staff and assignment decisions remain pending. The Batch 3.2C Patient/RM core remains valid.

## FT-01 intake verification (2026-11-06)

The development implementation now provides Admin Klinik-only pending intake creation, list/detail, pending-answer updates, source-field metadata for FORM-001/002, and an explicit confirmation gate. Its source checksums are verified against the recovered copies; the form approval status remains **NOT VERIFIED**. This implementation status does not add clinical template approval or UAT acceptance.

PostgreSQL 17 integration evidence: patient intake/confirmation tests pass on a disposable database, including no Patient/RM side effects during intake, idempotent retry, role isolation, closed-gate behavior, append-only audit, transaction rollback, and concurrent confirmation. RM issuance remains fail-closed until the values in [the FT-01 RM activation decision request](S04-PATIENT-INTAKE-RM-ACTIVATION-REQUEST.md) are supplied and explicitly approved.
