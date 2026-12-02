# SITARA Clinical API Contract — Proposal Only

Tanggal: 2026-11-05  
Status: **PROPOSED / NOT REGISTERED**  
API ini adalah kontrak review. Tidak ada route, controller, request class, policy, atau data pasien klinis yang dibuat oleh dokumen ini. Clinical templates tetap unapproved dan semua contoh payload memakai nilai sintetis.

## Shared conventions

- Prefix usulan: `/api/clinical-*`; sesuaikan dengan naming/API version policy yang disahkan.
- Authentication: existing Laravel Sanctum first-party session. Mutating request requires session authentication and CSRF. No bearer-token shortcut.
- Format: `application/json`; success envelope `{"data": ...}`. Error envelope mengikuti foundation `{"error":{"status":422,"message":"Validation failed","details":{"field":["..." ]}}}`. Field-level clinical errors must not echo submitted clinical values.
- Authorization: middleware authentication plus server-side Laravel policy/service checks for active user, role/permission, patient assignment, practitioner ownership, approved template, appointment requirement, and document state. Frontend visibility is not authorization.
- Identifiers are opaque placeholders in this contract; UUID vs bigint route representation is **PENDING ERD**.
- Template code, version, patient reference, appointment reference, content schema, signature evidence, and amendment reason fields are **PENDING approved source/policy**. Examples below use synthetic placeholders only.
- Unknown/unapproved templates are not listed and cannot be requested by code. Do not return draft/unapproved schema to users.

## Endpoint proposal

| Method / path | Purpose | Success | Important failures |
|---|---|---:|---|
| `GET /api/clinical-templates` | List only approved, active, mapped templates authorized for current role/context | `200` | `401`, `403`; optional invalid filter `422` |
| `GET /api/clinical-templates/{code}` | Read approved template metadata + server-approved schema/version | `200` | `401`, `403`, `404` for unavailable/unapproved code |
| `GET /api/clinical-documents` | List documents only in caller’s authorized patient/assignment scope; Admin metadata projection excludes clinical content | `200` | `401`, `403`, invalid filter `422` |
| `POST /api/clinical-documents` | Create validated draft | `201` | `401`, `403`, `404`, `409` ineligible appointment/state, `422` invalid schema/link |
| `GET /api/clinical-documents/{id}` | Read authorized document; projection depends on approved field-level policy | `200` | `401`, `403`, `404` |
| `PATCH /api/clinical-documents/{id}` | Update authorized draft only; require optimistic-concurrency token | `200` | `401`, `403`, `404`, `409` stale/signed, `422` schema validation |
| `GET /api/clinical-documents/{id}/versions` | Read versions visible under authorization policy | `200` | `401`, `403`, `404` |
| `POST /api/clinical-documents/{id}/sign` | Sign the exact authorized draft version; no typed name as signature | `200` | `401`, `403`, `404`, `409` state/version conflict, `422` missing required fields/evidence |
| `POST /api/clinical-documents/{id}/amend` | Create a new version from signed document, preserving previous version | `201` | `401`, `403`, `404`, `409` state/version conflict, `422` invalid content/reason |

For private resources, the final policy must decide whether unauthorized object existence returns `403` (consistent with the supplied SITARA brief) or a disclosure-safe `404`. This contract defaults to `403` for a known object outside caller scope and `404` for nonexistent/unavailable IDs; review this before release.

## Request and response schemas

### Template listing/detail

Optional filters may include an approved `service_code` and patient category, but names and permissible filters are **PENDING canonical service catalogue and assignment policy**.

```json
{
  "data": [
    {
      "code": "APPROVED-CODE-PLACEHOLDER",
      "name": "Approved name",
      "version": "approved-version",
      "patient_category": "approved-value",
      "service_code": "approved-service",
      "required_appointment_context": true,
      "signature_requirement": "required",
      "schema": {
        "sections": ["Approved section"],
        "field_schema": {"field_key": {"label": "Approved label", "type": "text", "required": true}}
      }
    }
  ]
}
```

Schema is returned only for approved, active template versions and callers authorized to use that template. The literal values above are contract placeholders and must never be seeded as a live template.

### Create draft — `POST /api/clinical-documents`

```json
{
  "template_code": "APPROVED-CODE-PLACEHOLDER",
  "template_version": "approved-version",
  "patient_id": "opaque-patient-reference",
  "appointment_id": "opaque-appointment-reference-or-null",
  "content": {"field_key": "synthetic value"}
}
```

Appointment nullability/requirement is resolved from the approved template and appointment policy, never from the client’s assertion. Server validates against stored approved version schema. Client cannot set owner, signer, approval state, audit actor, or document state. `201` response:

```json
{
  "data": {
    "id": "opaque-document-id",
    "template_code": "APPROVED-CODE-PLACEHOLDER",
    "template_version": "approved-version",
    "patient_id": "opaque-patient-reference",
    "appointment_id": "opaque-appointment-reference-or-null",
    "status": "draft",
    "content": {"field_key": "synthetic value"},
    "version": 1,
    "updated_at": "2026-11-05T10:00:00Z"
  }
}
```

### Draft update — `PATCH /api/clinical-documents/{id}`

Request uses a partial `content` object or full replacement; **PENDING** decision. Proposed optimistic concurrency uses `If-Match: "<document-version-or-etag>"`. The server rejects unknown fields and stale updates (`409`). `200` returns the updated draft and current version. Signed content is immutable and cannot use this endpoint.

### Document detail/list

Therapist/Psychologist projections may include approved clinical content only within assigned scope. Admin Klinik projection must be an allowlisted administrative metadata DTO, for example document ID, authorized patient reference, approved document type, lifecycle status, date, and filing status. Whether even those fields are visible is **PENDING field × role × assignment approval**. Never return clinical `content` in the Admin projection by default.

### Version history

```json
{
  "data": [
    {"version": 1, "status": "signed", "created_at": "2026-11-05T10:00:00Z", "signed_at": "2026-11-05T10:05:00Z", "amends_version": null}
  ]
}
```

Version visibility and whether version content is included are policy controlled and **PENDING**. Prior signed version must remain immutable and visible only to authorized principals.

### Signing — `POST /api/clinical-documents/{id}/sign`

```json
{"expected_version": 1, "confirmation": true}
```

The authenticated actor and staff profile come from server identity; never accept a signer name/ID as proof of signing authority. Proposed `200` response returns status `signed`, version, authenticated signer reference, and timestamp. Signer re-authentication/confirmation meaning, signature record format, and audit vocabulary require approval.

### Amendment — `POST /api/clinical-documents/{id}/amend`

```json
{
  "expected_version": 1,
  "reason_code": "APPROVED-REASON-PLACEHOLDER",
  "content": {"field_key": "synthetic amended value"}
}
```

`reason_code` vocabulary, whether free-text reason is permitted, who may amend, and whether amendment starts as a draft or immediately creates an amended signed version are **PENDING**. Proposed `201` returns a new version with a link to the prior signed version; it never overwrites it.

## Status and validation behavior

- `401`: no authenticated session.
- `403`: authenticated principal fails approved role/assignment/ownership/state policy.
- `404`: nonexistent resource or unavailable/unapproved template.
- `409`: stale version, lifecycle conflict, or appointment eligibility conflict.
- `422`: request/schema/business validation errors; no PHI echoed in error detail.
- `201`: new draft or amendment resource created.
- `200`: authorized read/update/sign result.

Endpoint implementation requires Form Requests, Policies, schema validation against the stored approved version, consistent response resources, audit events per approved audit policy, and automated synthetic tests. This document alone does not authorize endpoint registration.

## Pending decisions

Accepted ERD and identifier type; patient/guardian/RM model and matching; service/template mapping; appointment and attendance eligibility; clinician/staff identity and assignment lifecycle; role × action × object × field access; Admin metadata allowlist; draft ownership and reassignment; sign authority and evidence; amendment/reason lifecycle; unauthorized-object disclosure; audit vocabulary/retention; privacy, export and deletion policy; source form/version and usage approval; S10 canonical task IDs.

