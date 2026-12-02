# SITARA final QA matrix (FT-02/FT-03)

**Historical snapshot:** This matrix records the FT-02/FT-03 implementation state before the later full exploratory UAT build. Its “readiness-only” and “workflow clients not connected” entries are not current. For present module scope, verification, limitations and decision gates, use [the current full exploratory UAT readiness report](../reports/SITARA-FULL-EXPLORATORY-UAT-READINESS.md) and [current UAT execution matrix](SITARA-UAT-EXECUTION-MATRIX.md).

| Area | Local isolated PostgreSQL | Shared staging | Outcome |
|---|---|---|---|
| Provisional operations/clinical migrations | Fresh PostgreSQL migrations and rollback/reapply pass on disposable `_provisional` database | Deliberately not applied | PROVISIONAL / NOT DEPLOYED |
| Practitioner/service/assignment/scheduling schema | Fresh PostgreSQL migrations and rollback/reapply pass; assignment/enrollment lifecycle and concurrent booking integration tests pass | Gated readiness only | IMPLEMENTED / TESTED ISOLATED |
| Attendance corrections/audit | Duplicate prevention, reasoned correction, append-only history triggers pass integration tests | No mutation routes | IMPLEMENTED / TESTED ISOLATED |
| Clinical draft, version hash, consent, template gate | Consent denial, approved-template check, author/assignment scope and version hash pass isolated PostgreSQL tests | Clinical routes remain unavailable | IMPLEMENTED / TESTED ISOLATED / NOT DEPLOYED |
| Admin/therapist/psychologist screens | Readiness screen shows blocked modules; write/read workflow clients not connected | Readiness state only | PARTIAL / BLOCKED |
| Backend regression suite | Selected PHPUnit run excluding protected `auth`, `database`, `integration` groups: 82 tests / 3,000 assertions pass | Not applicable | TESTED (SELECTED SUITE) |
| Auth suite | Dedicated required `sitara_p3_*` disposable database: 19 tests / 117 assertions pass | Not applicable | TESTED |
| Patient RM / registration / template registry / database integrity suites | Separate purpose-named disposable databases: 30 tests / 345 assertions pass | Not applicable | TESTED |
| Full suite against FT provisional DB | Attempted; 24 cases stopped at intentional purpose-database guards and 26 skipped; 76 passed. Auth and four database suites then passed when run against their required separate disposable DBs. `integration` group remains unrun. | Not applicable | PARTIAL; NOT A FULL-SUITE PASS |
| Frontend tests, typecheck/build, Pint, diff check | Vitest 7 files / 46 tests pass; TypeScript and production build pass; Pint for FT-02/03 PHP paths passes; `git diff --check` passes | Static screens smoke-tested previously | TESTED |
| Playwright/responsive/accessibility | Prior FT-02 staging E2E 3 passed; no FT-03 patient workflow or full responsive/accessibility audit was run | No operational workflow test | PARTIAL / NOT READY |
| Limited local appointment + attendance UI/API | Admin schedules from synthetic assignment, overlap is rejected, assigned therapist records attendance; 15 backend tests / 69 assertions pass | Provisional route absent under `APP_ENV=staging`; no staging write performed | LOCAL ENGINEERING UAT PASSED; NOT JMC ACCEPTANCE |
| UAT scope and scenarios | Synthetic-only scenarios and entry/exit criteria documented; IDs are not official JMC UAT cases; one browser flow passed, reschedule/cancel API-only | No provisional mutation deployed | LIMITED LOCAL UAT ONLY / FORMAL UAT NOT READY |
| Staging deployment | No new deployment performed | Prior FT-02 read-only deployment remains; provisional migration/routes not deployed | SAFE READ-ONLY DEPLOY ONLY |

Provisional PostgreSQL test details: latest isolated regression `ProvisionalClinicalOperationsTest` + `ProvisionalOperationsApiTest` passed 15 tests / 69 assertions; browser Playwright passed 1 synthetic appointment/attendance flow. Earlier migration fresh apply, rollback, and reapply also passed. These isolated results do not establish staging workflow readiness or JMC approval. See the UAT scope draft and the continuation addendum in the final engineering report for exact limitations.
