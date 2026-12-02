# SITARA Fast Track 01 — JMC UI, staging, and patient foundation

**Report date:** 9 November 2026 (Asia/Jakarta)  
**Staging:** [stagging.sitaradev.my.id](https://stagging.sitaradev.my.id)  
**Scope:** UI audit against the supplied JMC references, supported API integration, patient/RM foundation, staging deployment, and verification. This report describes the deployed staging state; it is not a production-readiness approval.

## Executive summary

The current frontend and backend images were built and deployed to the existing isolated staging Compose stack. The deployment preserved the staging PostgreSQL volume and existing records. The HTTPS site, API health endpoint, CSRF endpoint, SPA routes, compiled JS/CSS assets, and role boundaries responded successfully. Browser E2E passed for Admin Klinik, Terapis, and Psikolog using the staging test accounts.

The patient foundation is deployed, but the data model intentionally keeps administrative registrations separate from patients. Staging currently contains **1,002 registrations, 0 patients, and 0 RM records**. No registration was promoted and no patient/RM was fabricated. RM issuance remains closed: the confirmation, identity-approval, and format-approval switches are all false.

The supported live workflows are authentication, Admin Klinik dashboard/analytics, registration list/detail/create/edit endpoints, and patient directory/detail APIs. JMC operational modules outside this foundation remain preview shells or blocked. The Figma file could be inspected for seven relevant nodes, but not all 20. Pixel-perfect completion is therefore not claimed.

## 1. Git and deployment baseline

- Branch at inspection: `main`.
- The worktree was already substantially dirty and contained many unrelated modified and untracked files before this FT-01 pass. Those changes were preserved. No reset, clean, checkout, or commit was performed.
- The previous worktree already contained current patient foundation, clinical preview, staging Compose, report, and documentation work. This iteration added the focused browser test and this report, and updated the relevant implementation/test files listed below. File status alone cannot establish authorship for every pre-existing dirty file.
- The staging stack is isolated as `sitara-staging`; backend, frontend, Nginx, PostgreSQL, Redis, and Cloudflare tunnel containers reported healthy after the rollout.
- Only staging backend and frontend were recreated. PostgreSQL, Redis, Nginx, and Cloudflare tunnel stayed running. No Cloudflare DNS, tunnel credentials, Access policies, or Docker volumes were changed.
- Before migration, a full database dump and deployment configuration backup were saved under `.local/` with mode `0600`. These contain sensitive environment/database material and are intentionally not attached to this report.

### FT-01 code and test files touched

- `frontend/src/views/AdminRegistrations.vue` — corrected status-count mapping to the response indices; this removed a page-load exception.
- `frontend/src/router.ts` — preserved the legacy admin service route's permission check and redirect behavior.
- `frontend/tests/auth.test.ts`, `frontend/tests/workspaces.test.ts`, `frontend/task007/admin.test.ts`, `frontend/tests/admin-registrations.test.ts` — aligned tests to the current role landing pages, route map, selectors, and labels.
- `backend/database/seeders/DevelopmentTestAccountsSeeder.php`, `backend/tests/Feature/DevelopmentTestAccountsSeederTest.php`, `backend/tests/Feature/TechnicalAdminTest.php`, `backend/tests/Feature/PatientRegistrationDatabaseTest.php` — synchronized test-account permission expectations with the approved permission migrations already present in this worktree.
- `frontend/e2e/ft01-staging.spec.ts` — added a read-only staging browser smoke test for CSRF, three role logins, API authorization, registration inspection, patient empty state, responsive layout, and logout.
- `docs/reports/FT01-JMC-UI-STAGING-DEPLOYMENT.md` — this report.

No clinical persistence, clinical signing, payment, reminder, appointment, attendance, or official RM issuance feature was activated in this deployment.

## 2. JMC screen matrix (20 supplied nodes)

Labels below separate visual evidence from operational readiness. **VISUAL PARTIAL** means the related screen exists or a matching Figma node was viewed, but the required exact-node comparison is incomplete; it does not mean pixel parity. API status describes the current implementation, not a design mock.

| # | Screen / Figma node | Current route or surface | Status | Finding |
|---:|---|---|---|---|
| 01 | Login — `0:1` | `/login` | **VISUAL PARTIAL / API INTEGRATED** | Session login is implemented and used successfully by the three E2E roles. Figma canvas metadata exposed a login frame (`1:124`), but exact requested node `0:1` had no selected design context. |
| 02 | Form Pendaftaran — `1:1176` | `/pendaftaran/anak`, `/pendaftaran/dewasa` | **PREVIEW ONLY / BLOCKED** | Public form UI exists. Public submission is not connected to the supported admin registration API and its consent/privacy/data contract still needs JMC approval. Do not treat submissions as operational. |
| 03 | Beranda Admin — `314:1245` | `/admin/clinic-dashboard` | **VISUAL PARTIAL / API INTEGRATED** | Live registration counts, flow analytics, seven-day trend, patient count, and service count are loaded from APIs. Schedule panel explicitly remains unconnected. |
| 04 | Pendaftaran Masuk — `314:2744` | `/admin/registrations` | **VISUAL PARTIAL / API INTEGRATED** | Listing, status totals, search/filter, detail drawer, manual intake, edit, and confirmation endpoints are wired with authorization. Browser inspection passed. RM issuance in confirmation remains fail-closed. |
| 05 | Daftar Pasien — `314:17` | `/admin/patients` | **VISUAL PARTIAL / API INTEGRATED** | Directory, search, RM-status filtering, and pagination use the patient API. Staging is correctly empty because registrations do not automatically become patients. |
| 06 | Detail Pasien — `318:4875` | `/admin/patients/:patientId/report` | **VISUAL PARTIAL / API INTEGRATED** | Administrative detail endpoint and route exist. No patient record is available on staging to demonstrate a populated detail. Clinical tabs/content are not claimed as operational. |
| 07 | Janji & Kehadiran — `314:715` | `/preview/admin/janji-antrean`, `/preview/admin/kehadiran` (development only) | **PREVIEW ONLY / BLOCKED** | Shells only. No appointment, scheduling, attendance, assignment, or waitlist API. Production build excludes generic development preview routes. |
| 08 | Pembayaran — `314:1672` | `/preview/admin/pembayaran` (development only) | **PREVIEW ONLY / BLOCKED** | No payment API or transaction records. Payment operations remain disabled per the existing project instruction. |
| 09 | Paket Terapi — `314:1001` | `/preview/admin/paket-tka` (development only) | **PREVIEW ONLY / BLOCKED** | No package allocation, balance, or session-consumption API. |
| 10 | Pengingat Janji — `314:1957` | `/preview/admin/pengingat` (development only) | **PREVIEW ONLY / BLOCKED** | No reminder queue or WhatsApp integration. No message was sent. |
| 11 | Rekap Operasional — `314:2201` | `/preview/admin/rekap` (development only) | **PREVIEW ONLY / BLOCKED** | No reporting/export API. Dashboard analytics cover registration flow only and must not be interpreted as the full operational report in the reference. |
| 12 | Impor Data — `314:2531` | `/preview/admin/impor-data` (development only) | **NOT IMPLEMENTED / BLOCKED** | No operational import workflow or API. |
| 13 | Jadwal Terapis — `322:13149` | `/preview/tka/jadwal-saya` (development only) | **PREVIEW ONLY / BLOCKED** | Therapist login/navigation work, but assigned schedules and appointment APIs are absent. |
| 14 | Detail Layanan TKA — `322:13993` | `/preview/tka/layanan-tka` (development only) | **PREVIEW ONLY / BLOCKED** | No provider-specific service assignment API. |
| 15 | Catatan Sesi Terapis — `324:16314` | `/preview/tka/laporan-harian` (development only) | **PREVIEW ONLY / BLOCKED** | No clinical note persistence, versioning, or signature flow. |
| 16 | Evaluasi Terapis — `324:20031` | `/preview/tka/evaluasi` (development only); form catalog is reference-only | **PREVIEW ONLY / BLOCKED** | Clinical templates/catalog can render reference UI; no patient-linked evaluation persistence or signing. |
| 17 | Jadwal Psikolog — `339:2616` | `/preview/psychologist/jadwal-saya` (development only) | **PREVIEW ONLY / BLOCKED** | No case assignment or psychologist schedule API. |
| 18 | Detail Kasus Psikolog — `349:3000` | No operational case route | **NOT IMPLEMENTED / BLOCKED** | Patient case summary and clinical case API are absent. |
| 19 | Hasil Pemeriksaan Psikolog — `339:1974` | Clinical form reference surfaces only | **PREVIEW ONLY / BLOCKED** | No persisted assessment workflow. Restricted test content/scoring remains unavailable pending rights, clinical governance, and approval. |
| 20 | Dokumen Rujukan — `339:4047` | Clinical template registry/reference only | **PREVIEW ONLY / BLOCKED** | Metadata can describe approved templates, but operational referral documents and patient-linked records are not active. |

For screens 07–20, no UI-only rendering is evidence of an operational workflow. In production, generic `/preview/...` routes are conditionally omitted; direct paths fall through to the normal route fallback.

## 3. Figma comparison evidence and limitation

The Figma file was accessible for rendered design context on these exact nodes: `314:1245` (dashboard), `314:17` (patient directory), `318:4875` (patient detail), `314:2744` (registration), `314:715` (admin schedule), `322:13149` (therapist schedule), and `314:1672` (payments). The Figma file metadata also exposed the default login frame `1:124`.

The requested login node `0:1` and public-form node `1:1176` returned no selected design context, and further Figma reads were rate-limited after the available node contexts. Thus the other 13 exact nodes were not visually verified. The supplied screenshots were used as local references for those screens. We did not perform a complete set of side-by-side screenshots or certify pixel-perfect fidelity. This is a real verification gap, not a claim of design completion.

## 4. Backend integration and data flow

Live-supported API areas:

- Authentication/session endpoints and CSRF cookie.
- Admin dashboard reads from registration counts, registration analytics, patient directory count, and service catalog count.
- Registration forms/catalog, paginated/searchable registration list, status totals, details, create/edit, and gated confirmation endpoints.
- Patient directory and administrative patient report/detail reads.
- Server-side authorization protects these endpoints; the E2E check got `200` for Admin Klinik and `403` for therapist and psychologist registration API reads.

Not connected: public intake submission, appointments, attendance, therapist/psychologist assignment, packages, payment processing, reminders/WhatsApp, import, operational reporting/export, clinical note/evaluation persistence, case management, and document signing.

### Staging data counts

Direct PostgreSQL count after deployment:

| Table | Rows | Meaning |
|---|---:|---|
| `patient_registrations` | **1,002** | Existing synthetic administrative intake records |
| `patients` | **0** | No registrations auto-promoted |
| `rm_records` | **0** | No official RM records issued |

The existing synthetic registration dataset was retained. No synthetic patient, appointment, transaction, or clinical case was generated for this rollout.

## 5. NRM foundation and activation gate

The patient and RM foundation includes configurable five-segment formatting, validation, uniqueness constraints, concurrency-safe allocator design, idempotent registration confirmation, and audit linkage. The requested example `JMC-A-001-12506-1126` is treated as a shape example only; no segment meaning is inferred.

Staging runtime gate inspection returned:

- confirmation enabled: `false`
- identity fields approved: `false`
- RM format approved: `false`

Official RM issuance stays closed until JMC explicitly approves segment definitions, numbering scope, start value, reset/gap policy, mandatory identity fields, and duplicate matching. Confirmation will remain unavailable while these conditions are incomplete.

## 6. Database migration and staging rollout

The following additive migrations were applied to the existing staging database; no destructive migration or volume reset was run:

- `2026_11_08_000008_add_patient_directory_permission`
- `2026_11_08_000009_add_audit_entity_reference`
- `2026_11_08_000010_grant_service_catalog_read`

The migration table contains these records, and the expected patient and registration tables remained readable after rollout. Deployment rebuilt the latest `sitara-staging/backend:local` and `sitara-staging/frontend:local` images, then recreated only those two services.

### HTTPS and health checks

Checked against `https://stagging.sitaradev.my.id` after deployment:

| Check | Result |
|---|---|
| `/` | **PASS — 200** |
| `/api/health` | **PASS — 200** |
| `/sanctum/csrf-cookie` | **PASS — 204** |
| Unauthenticated registration API | **PASS — 401** |
| Unauthenticated patient API | **PASS — 401** (before deployment the route was missing/404) |
| `/admin/registrations` SPA deep link | **PASS — 200** |
| `/admin/patients` SPA deep link | **PASS — 200** |
| Login HTML's JS and CSS assets | **PASS — 200 each** |
| Staging Compose services | **PASS — all six healthy** |

The `migrate:status` default command showed no migrations because this project groups migrations in domain-specific paths rather than Laravel's default folder. Applied migration records were verified directly in PostgreSQL. This is not an indication that migrations were skipped.

## 7. Browser E2E and automated checks

### Playwright on deployed staging

`frontend/e2e/ft01-staging.spec.ts` ran against the HTTPS staging origin with the private credential file referenced only by path. Credentials were not printed or included in artifacts.

- Admin Klinik: **PASS** — CSRF, login, dashboard/analytics, registration list, registration detail drawer, empty patient directory, mobile-width rendering, authorized API read, logout.
- Terapis: **PASS** — login, workspace/form navigation, admin registration API denied (`403`), logout.
- Psikolog: **PASS** — login, workspace/form navigation, admin registration API denied (`403`), logout.
- Total: **3 passed**. The scenario did not create or edit data.
- Screenshot artifacts: `docs/testing/evidence/ft01/admin-dashboard-staging.png` and `docs/testing/evidence/ft01/registration-detail-staging.png` (captured from synthetic staging intake data).

The browser scenario validates the currently deployed route/API boundaries. It is not a browser audit of all 20 supplied screens and does not validate clinical workflows.

### Automated regression and build

| Check | Result |
|---|---|
| Frontend Vitest | **PASS — 7 files, 46 tests** |
| TypeScript check | **PASS** |
| Vue production build | **PASS** |
| Backend regression (`--exclude-group=integration --exclude-group=database --exclude-group=auth`) | **PASS — 72 tests, 2,933 assertions** |
| Laravel Pint | **PASS — 111 files** |
| RM formatter unit tests | **PASS — 2 tests, 4 assertions** |
| PostgreSQL patient registration suite | **PASS — 15 tests, 206 assertions** |
| PostgreSQL patient/RM suite | **PASS — 7 tests, 91 assertions** |
| PostgreSQL clinical template registry suite | **PASS — 5 tests, 32 assertions** |
| Compose config / container health | **PASS** |
| `git diff --check` | **PASS** |

PostgreSQL integration tests used a disposable database/container. An additional PostgreSQL seeder-test attempt was rejected by that suite's built-in host guard because its network alias did not satisfy the required `127.0.0.1`/`localhost` setting. It is not counted as a pass; the seeder/permission tests did pass in the regular backend regression run. Do not interpret this selected regression set as every possible test group passing.

## 8. Security and operational findings

- Admin API responses are session-authenticated and role-checked; unauthorized non-admin reads returned `403`, unauthenticated reads returned `401`.
- CSRF issuance and login/logout worked in the staging browser run.
- Development preview routes are excluded from the production bundle through Vite's `import.meta.env.DEV` route registration.
- Synthetic administrative intake is kept separate from patients and RM records.
- No patient data was printed from the private credential file. Credentials remain in ignored `.local/` files; backups have restrictive file permissions.
- Payment operations were kept disabled. No external messaging or payment action occurred.
- No blocker found in this scope that required production access or Cloudflare changes. Staging rollout completed without modifying those systems.

## 9. FT-02 blockers and decisions needed

1. Approve the public form's data fields, consent wording, privacy notice, retention policy, and how submissions enter the admin queue.
2. Approve all RM rules listed in section 5 before opening registration confirmation or creating patients/RM.
3. Define appointment, therapist/practitioner assignment, attendance, and rescheduling contracts before making schedule and attendance screens operational.
4. Define package allocation/consumption and payment provider/reconciliation policy; payments are presently disabled.
5. Approve reminder channels, templates, contact-use rules, and delivery audit before integrating WhatsApp or any messaging service.
6. Define reporting measures, time zone, filters, export permissions, and audit requirements for operational analytics.
7. Define import template, data validation, duplicate resolution, rollback, and audit rules before enabling import.
8. Establish clinical permissions, patient assignment, consent, note/evaluation lifecycle, amendment/version history, signature, retention, and audit rules before persisting clinical documents.
9. Confirm rights and clinical governance for psychological/standardized instruments, their prompts, scoring rules, and report output before implementation.
10. Provide complete exact-node Figma access for the 13 nodes not inspected, then perform full screenshot comparisons and responsive/accessibility review.

## Deployment conclusion

**Staging deployment: PASS. Patient foundation: PASS with RM issuance safely closed. Supported registration/patient APIs: PASS. JMC 20-screen visual audit: PARTIAL. Unsupported operations and clinical workflows: BLOCKED or PREVIEW ONLY as listed above. Production release: not assessed or performed.**
