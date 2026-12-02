# Assignment enrollment effective-range regression

**Environment:** isolated local PostgreSQL `sitara_full_uat_provisional`; synthetic data only. No shared staging or production database was used.

## Defect and correction

The assignment endpoint previously required an active patient-service enrollment whose `effective_from` was on or before the assignment start date, but it did not enforce `effective_to`. An enrollment that ended before a future assignment could therefore pass the guard.

The endpoint now requires the assignment start date to fall within the enrollment's inclusive effective range (`effective_from <= assignment date <= effective_to`), unless the enrollment has no end date. Practitioner qualification is checked against its effective range as before.

## Verification

- Regression: `test_assignment_requires_service_enrollment_valid_through_assignment_start_date`.
- Fixture: active synthetic enrollment ends today; synthetic practitioner and qualification remain valid; requested assignment starts tomorrow.
- Expected result: HTTP 422; no assignment row and no assignment-history event are written.
- Targeted regression: **1 test / 3 assertions passed**.
- Focused API + clinical suites: **60 tests / 884 assertions passed**.
- Full backend suite: **134 passed / 50 database-identity-gated skips / 3,853 assertions**; the 50 gated tests separately pass across six disposable PostgreSQL databases.
- Full Playwright suite against the rebuilt backend: **18/18 passed**.

Evidence is limited to the synthetic UAT domain and current schema. The broader object-level authorization audit remains open.
