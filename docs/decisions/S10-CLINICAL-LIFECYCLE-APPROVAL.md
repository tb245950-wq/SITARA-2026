# S10 Clinical Document Lifecycle — Approval Request

**Prepared:** 2026-11-05 · **Status:** Proposed rules; JMC approval pending

## Evidence boundary

Notion decision D-013 is recorded **ACTIVE** with authority “Juan / Product Lead + SITARA delivery team,” effective 2026-09-19 and last edited 2026-09-25. The page verification state is `unverified`. It establishes an internal SITARA state contract separating intake, appointment, attendance, payment request, clinical document, and external clinical document, and says signature is explicit. It is not evidence of JMC clinical approval, signer authority, retention, or form approval. The local JMC decision register leaves relevant clinical decisions open. No rule below is represented as approved by JMC.

## Proposed lifecycle rules

| Area | Proposed rule for approval | Current status / unresolved approval |
|---|---|---|
| **Draft** | An authorized practitioner creates a draft only for an approved template and permitted patient context. Draft edits require current assignment and ownership checks. Saving does not sign or attest. | PROPOSED; owner/team access, eligible contexts, save/autosave, and conflict handling pending. |
| **Signed** | Signing is an explicit authenticated action by an authorized signer. Record authenticated user, verified staff identity, timestamp, exact document version, and signature evidence. A typed name alone is not an authenticated signature. | D-013 supports explicit action internally; JMC signer roles, meaning, co-signing, and re-authentication are PENDING. |
| **Version immutability** | Once signed, that exact content/version cannot be edited or deleted through ordinary workflows. Keep a verifiable link from signature to signed content. | PROPOSED; approved storage/hash/evidence and exceptional correction process pending. |
| **Amended** | An amendment creates a new version linked to the prior signed version; prior signed content remains readable to authorized users. Require actor, timestamp, reason, and re-sign/review rule as approved. | D-013 names the lifecycle state; actual transition, amendment authority, reason taxonomy, and visibility are PENDING. |
| **Audit events** | Record approved create/read/update/sign/amend/export/denial events with server-derived actor and minimal metadata. Do not copy clinical payload into technical logs. Restrict audit readers. | O-MGT-02 remains open; event list, readers, tamper controls, and retention PENDING. |
| **Retention** | Define record-class-specific period, legal hold, and disposition through JMC policy before implementing deletion/expiry. | PENDING; no clinical retention duration found. Technical security-log retention does not determine clinical record retention. |
| **Archival** | Define when records become archived, discoverability, read-only access, and restoration authority. Archival must preserve approved history and audit. | PENDING; no approved archive criteria or owner found. |
| **Consent** | Define required consent scope, signatory authority (including guardian where applicable), evidence/version, withdrawal handling, and whether care may proceed in exceptions. Gate processing on the approved rule. | O-ADM-07 remains in validation; PENDING. No consent rule should be inferred from a form field. |

## Proposed transition sketch

`Draft → Signed → Amended` is the internal D-013 direction and a proposed product lifecycle. The arrow from Signed to Amended must create a new version; it must not mutate the signed version. The allowed actors, permitted transition reasons, amendment review/signature, void/reissue behavior, and retention of each version require explicit JMC approval. No other transition (delete, void, reopen, archive) is implied.

## Approval record

| Required approval | Approver | Date | Evidence / revision | Status |
|---|---|---|---|---|
| Clinical lifecycle and signer authority | Authorized JMC clinical governance representative (name to be designated) | — | — | PENDING |
| Privacy, consent, audit, retention, archival | Authorized JMC privacy/records representative (name to be designated) | — | — | PENDING |
| Product state contract | Juan, if delegated for product decisions | — | D-013 exists; scope is internal product contract only | INTERNAL CONTRACT, not JMC approval |

Until these approvals are recorded, do not implement patient-linked clinical persistence, sign/amend endpoints, or activate templates.
