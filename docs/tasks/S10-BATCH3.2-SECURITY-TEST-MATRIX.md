# S10 Batch 3.2 — Security Test Matrix

**Status:** Current default-deny behavior is testable; clinical policy-dependent expectations remain pending. All future fixtures must be synthetic.

| ID | Scenario | Current executable assertion | Future policy-dependent expected behavior | Status |
|---|---|---|---|---|
| SAFE-01 | Proposed clinical template/document routes | Requests remain unavailable (404) because no clinical routes are registered | Authenticated route behavior only after approved endpoint scope | **IMPLEMENTED TEST** |
| SAFE-02 | Registry approval enforcement | Unapproved/inactive registry proposals are not returned by `FormTemplateService` | Approved template visibility by role/service after approval | **TESTED** by registry unit tests |
| SAFE-03 | Provenance integrity | Synthetic matching bytes pass; modified/missing/path traversal/symlink escape fail | How deployment packaging supplies authoritative approved source artifacts | **TESTED** by verifier unit tests |
| PEND-01 | Patient A vs Patient B (IDOR) | No patient endpoint or patient model exists; do not synthesize an allow rule | Deny cross-patient list/detail/create/update/sign/amend | **PENDING** accepted patient key and access policy |
| PEND-02 | Assigned vs unassigned practitioner | No assignment entity/policy exists | Deny unassigned practitioner; define valid assignment and revocation behavior | **PENDING** assignment contract |
| PEND-03 | Draft owner vs another practitioner | No clinical documents/owners exist | Decide owner-only, team, delegation and reassignment access | **PENDING** ownership policy |
| PEND-04 | Signing actor | No signing endpoint or staff profile exists | Allow only approved signer for exact version with approved identity evidence | **PENDING** signer authority and staff identity |
| PEND-05 | Signed immutability and amendment | No patient-document lifecycle exists | Preserve signed bytes/version; allow only an approved amendment transition | **PENDING** lifecycle and correction policy |
| PEND-06 | Consent missing/withdrawn | No consent model or clinical processing endpoint exists | Deny or apply approved exception for each consent class | **PENDING** consent policy |
| PEND-07 | Admin metadata vs psychology content | No clinical metadata/content endpoint exists | Admin metadata allowlist; deny confidential content/attachments by default | **PENDING** explicit metadata and psychology access matrix |
| PEND-08 | Audit allow/deny/sign/amend events | Existing technical audit is separate and does not record clinical objects | Record approved minimal events without clinical payload and with approved readers/retention | **PENDING** domain audit policy |

## Fixture guardrails

No persistent patient, staff, assignment, consent, clinical document, or signature fixtures are created before their schema/policy contracts are approved. Future tests should use clearly synthetic IDs and transaction-wrapped disposable PostgreSQL data; do not use real names, health details, credentials, staging, or production.
