# SITARA UAT API Contract

All routes below are provisional and enabled only for explicitly opted-in local/testing PostgreSQL `*_provisional` deployments with synthetic mode. Authenticated routes use Sanctum and role/object checks. `POST /api/provisional-uat/public-registrations` is unauthenticated only inside the local loopback UAT gate and is rate-limited. Responses use JSON and should be treated as synthetic data.

## Route inventory (73; verified with `php artisan route:list --path=api/provisional-uat --json` against the current isolated UAT backend on 12 November 2026)

- `GET /dashboard`
- `GET /operations/appointments`, `GET /operations/appointments/options`, `POST /operations/appointments`, `POST /operations/appointments/{id}/reschedule`, `POST /operations/appointments/{id}/cancel`, `PUT /operations/appointments/{id}/attendance`
- `GET /patients`, `GET /patients/options`, `GET /patients/{id}`, `PUT /patients/{id}/contacts` (clinic admin only; `DEMO-UAT-*` scope; before/after audit), `POST /patients/{id}/enrollments`, `POST /patients/{id}/enrollments/{enrollmentId}/close` (clinic admin only; patient/enrollment-bound synthetic service; effective end and reason are audited; closes future scheduling eligibility), `POST /patients/{id}/assignments`, `POST /assignments/{id}/revoke`, `POST /patients/{id}/reminder-consent` (clinic admin only; `DEMO-UAT-*` patient scope and guardian must belong to that patient; before/after consent state and actor are audited atomically without copying contact details), `GET /practitioners`, `PATCH /practitioners/{id}`, `PUT /practitioners/{id}/qualification`
- `POST /public-registrations`, `POST /registrations/{id}/confirm`, `POST /registrations/{id}/associate`
- `GET /clinical/templates` returns only the active profession-matched synthetic templates for the caller (OT therapy drafts or PSY observation/progress/case/referral drafts); `POST /clinical/documents` enforces exact document-kind-to-template binding. Synthetic document kinds include OT session/evaluation/daily progress and PSY observation/progress/case/referral drafts; the PSY progress record is versioned like other drafts. `GET /clinical/appointments`, `GET /clinical/documents`, `POST /clinical/documents`, `PATCH /clinical/documents/{id}` (append a new unsigned version to an owned draft), `POST /clinical/documents/{id}/restore`, `POST /clinical/documents/{id}/sign`, `POST /clinical/documents/{id}/amend`
- `GET /packages`, `POST /packages`, `PATCH /packages/{id}/expiry`, `POST /packages/{id}/consume`, `POST /package-events/{id}/reverse`
- `GET /package-catalog`, `POST /package-catalog`, `PATCH /package-catalog/{id}`
- `GET /invoices`, `POST /invoices`, `POST /invoices/{id}/payments`, `POST /payments/{id}/decision`, `POST /payments/{id}/refunds`, `GET /payments/reconciliation`
- `GET /reminders`, `POST /reminders`, `POST /reminders/{id}/simulate`
- `GET /reports/operations`, `GET /reports/operations.csv`
- `GET /imports` (optional `q` for batch code/filename, `status` filter, `page`, `per_page` 1–100), `POST /imports/dry-run`, `POST /imports/{id}/commit`, `POST /imports/{id}/rollback`
- `GET /profile`, `PUT /profile`, `GET /settings/scheduling`, `PUT /settings/scheduling`, `GET /notifications`, `PUT /notifications/preferences`, `POST /notifications/read-all`, `POST /notifications/{historyEvent}/read`, `GET /help`

Prefix `/api/provisional-uat`; `id` values are server IDs and must be authorized against the requesting role and synthetic dataset. Use `Idempotency-Key` for public registration and supported ledger operations. Validation errors return 422; unavailable/invalid state transitions return 409; unauthorized access returns 401/403 or concealed 404 according to route policy.

## Public synthetic registration

`POST /api/provisional-uat/public-registrations`

Request: `{ "form_code":"FORM-001|FORM-002", "answers":{...canonical intake fields...}, "service_requested":"...", "reminder_consent":true, "request_summary":"..." }` plus `Idempotency-Key`. Returns 201 with `data.id`, pending status, `synthetic_only:true`, and `official_rm_issued:false`. Same key and same payload replays the same registration; different payload with same key conflicts.

Admin confirmation and association accept only pending records created through this same synthetic intake (`uat_registration_details` must exist). Admin-entered registrations receive a UAT origin marker only when `LocalDemo` and the provisional synthetic gate are both active. Association additionally requires explicit identity acknowledgment and a `DEMO-UAT-*` candidate; unrelated registration rows are concealed as 404 and remain unchanged.

### Local public registration drafts

The following routes are unauthenticated only behind the same loopback/local synthetic UAT gate and are rate-limited to 30 requests/minute:

- `POST /api/provisional-uat/public-registration-drafts`: create/save a partial draft. Initial payload includes `form_code`, a random 32-byte `draft_token`, allowlisted partial `answers`, `service_requested`, `reminder_consent`, and `request_summary`.
- `GET|PUT|DELETE /api/provisional-uat/public-registration-drafts`: resume, update, or discard using `X-UAT-Draft-Token`. The token is stored in the browser tab's `sessionStorage`; only its SHA-256 digest is stored in PostgreSQL.

Drafts expire 72 hours after the most recent save. Expired drafts are deleted on read; drafts are not patient registrations, do not allocate patient IDs or RM numbers, and cannot store fields outside the versioned intake allowlist. No attachment payload is accepted.

## Operational route families

Appointment mutations require the required patient/service/practitioner/time inputs and reason where transition history needs one. Appointment attendance, cancellation, and reschedule handlers apply the synthetic patient/practitioner/service scope at the controller boundary, in addition to checks in the operation services. Attendance corrections require a reason. Package templates are limited to active synthetic services, define session counts and optional validity days, and can be edited/deactivated with a reasoned admin event; template creation and its audit event commit atomically. Allocations can use a template or a custom synthetic session count. Expiry changes require a reason and are retained in package admin history; expired packages cannot be consumed. Package consumption/reversal is ledger-based and idempotent; package list items include synthetic patient/service identifiers for client-side appointment matching. Payments are stored in `uat_payment_simulations`; payment decision is explicitly simulated. Reminder-template creation and its administrative audit event commit atomically. Reminder simulation checks guardian consent and stores outcome; it never calls a provider. Import dry-run accepts arbitrary selected CSV header names in `mapping` (`name` required; `date_of_birth`, `sex`, and `phone` optional); commit requires a successful dry-run, and rollback rejects batches whose patients have linked operational data.

This contract describes provisional implementation, not a production API guarantee. Verify exact request validation against FormRequests/controllers before building external clients.

## Notification center

`GET /notifications` returns up to 50 append-only administrative activity events recorded by the authenticated user, with per-user `read_at`, `unread_count`, and an `in_app_enabled` preference. Users can only mark their own events read; attempts to mark another user's event return a concealed 404. `POST /notifications/read-all` marks the caller's existing events as read idempotently. `PUT /notifications/preferences` accepts `{ "in_app_enabled": true|false }`. Email, WhatsApp, and other external channels are always disabled in this UAT build.
