# S10 Clinical API Matrix

**Status:** Canonical `/api/clinical-*` contract remains proposed. Separate synthetic-only `/api/provisional-uat/clinical/*` routes are implemented in isolated local UAT; they are not deployed to shared staging or production.

Existing Batch 2.6 proposal at [`docs/tasks/S10-CLINICAL-API-CONTRACT.md`](../tasks/S10-CLINICAL-API-CONTRACT.md) remains the narrative contract. This matrix reconciles it with server-owned template schemas, lifecycle, RBAC and appointment uncertainty. All endpoints require existing authenticated session/CSRF conventions, Laravel Form Requests, policy checks and consistent `{ "data": ... }` / `{ "error": ... }` envelopes. IDs remain opaque until G3 accepts key types. Clinical content is never returned to Admin Klinik by default.

| Endpoint | Request / response shape (proposal) | Authorization | Validation & errors | Approval dependencies |
|---|---|---|---|---|
| `GET /api/clinical-templates` | Query optional approved service/category filters; `{data:[{code,name,version,service_category,patient_category,sections,required_appointment_context,schema}]}`. Only published/approved versions. | Authenticated; use permission matrix for template use; unapproved codes omitted. | `401`, `403`, `422` filter; empty list `200`. No draft schema leak. | G1/G2/G6 + canonical service codes |
| `GET /api/clinical-templates/{code}` | `{data:{...approved metadata...,schema,validation_schema/version ref}}` | Authenticated + approved role/service eligibility | `401`,`403`,`404` for unknown/unapproved | G1/G2/G6; approved version |
| `GET /api/clinical-documents?patient_id=&status=` | `{data:[metadata projection]}`. Practitioner DTO may include content only if explicitly permitted; admin DTO is allowlisted metadata only. | Role + assignment + ownership/patient scope; admin scope still pending | `401`,`403`,`422`; `200 []` if no matches | G3/G4/G6/G8; metadata allowlist approval |
| `POST /api/clinical-documents` | `{template_code,template_version,patient_id,appointment_id?,service_enrollment_id?,content}` → `{data:{id,template_code,template_version,patient_id,status:"draft",version,content?,updated_at}}` | Approved practitioner role, patient assignment/ownership, active approved template; appointment eligibility checked server side if that template requires it | Required links determined server-side; reject client owner/signer/state/audit actor. `401`,`403`,`404`,`409` context conflict, `422` schema/relationship errors; `201` | G1–G7 as relevant; FORM-013 appointment/attendance rule unresolved |
| `PATCH /api/clinical-documents/{id}` | `{content}` with `If-Match` proposed; full vs partial replacement pending; response updated draft/version | Draft owner + current assignment + approved template; every request rechecks scope | Reject unknown fields; `409` stale/signed/state; `422` schema; `401`,`403`,`404`; `200` | G3/G6/G7/G8; concurrency and draft access approval |
| `GET /api/clinical-documents/{id}` | `{data:{id,patient_id,template,status,current_version,content?,created_at}}` with role-specific projection | Same patient/assignment/ownership checks; admin metadata projection must exclude content/attachments | `401`,`403`,`404` | G4/G6/G8; sensitive psychology allowlist |
| `GET /api/clinical-documents/{id}/versions` | `{data:[{version,status,created_at,signed_at,amends_version}]}`; include content only if expressly allowed | Version-level access, signed-history policy, current/history assignment rules | `401`,`403`,`404` | G6/G7/G8; historical access approval |
| `POST /api/clinical-documents/{id}/sign` | `{expected_version,confirmation:true}` → signed status, exact version, server-derived signer ref/time | Explicit signer authority, exact current draft, assigned owner; no typed name as authentication | `409` stale/invalid state; `422` required field/sign evidence; `401`,`403`,`404`; `200` | G6/G7/G8 and template signature approval |
| `POST /api/clinical-documents/{id}/amend` | `{expected_version,reason_code,content}` → new linked version; prior signed version immutable | Specifically approved amendment role and assignment; require reason and any review/co-sign | `409` state/version; `422` schema/reason; `401`,`403`,`404`; `201` | G6/G7/G8; reason/transition unresolved |

### Isolated UAT lifecycle implementation

The provisional UAT API implements draft creation/update/restore, `POST .../{document}/sign`, and `POST .../{document}/amend` only for assigned synthetic practitioner records and active UAT templates. A simulated signature appends an immutable `uat_signed` snapshot with server-derived actor/time. An amendment requires a reason and expected current version, appends a draft linked by `amends_version`, and does not mutate signed history. These routes are intentionally distinct from the proposed canonical API above.

### Shared request validation and response rules

- Template/schema is resolved on server from approved `template_code + version`; client cannot submit its own trusted field schema.
- `patient_id` must resolve to canonical patient and pass assignment policy; relationship IDs must belong to the same patient/service. Never trust IDs merely because they exist.
- `appointment_id` stays optional at API contract level until each approved template/policy defines requirement. For FORM-013, absence of the ID is not itself evidence of absent attendance; approved business rule decides eligibility. Do not infer attendance from a date or client flag.
- `service_enrollment_id` is proposed only; catalog and relationship semantics await S04/JMC decision.
- Do not accept `owner_id`, `signed_by`, `status`, `approval_status`, or audit actor from request body. Server derives identity/state transitions.
- Schema errors report field path and safe generic message, not submitted PHI. Unknown fields are rejected. External instrument files require a separate storage/attachment security contract.
- Default disclosure behavior follows the supplied brief: `403` for known resource outside role/patient scope, `404` for nonexistent or unavailable/unapproved template. Reconcile existence-hiding policy before release.

### Unresolved approvals

Canonical codes/source mapping (G1/G2), IDs and FKs (G3), patient identity/RM and consent (G4/G5), role/action/assignment/psychology sensitivity (G6), signer and amendment rules (G7), audit/readers/retention (G8), and service/appointment/attendance context (FORM-013 decision). No route registration or live clinical request occurs in this batch.
