# Duplicate active enrollment conflict regression

**Environment:** isolated local PostgreSQL `sitara_full_uat_provisional`; synthetic data only. No shared staging or production database was used.

## Defect and correction

The database prevents more than one active enrollment per patient/service pair. The UAT endpoint previously delegated duplicate submissions directly to the enrollment service, so a repeated UI request could escape as a database exception.

Enrollment creation now locks the patient row, checks for an existing active enrollment for the selected service, and returns HTTP 409 with a clear conflict message before attempting an insert. The patient lock serializes concurrent enrollment requests for the same patient; the unique index remains the final database invariant.

## Verification

- Regression: `test_duplicate_active_service_enrollment_returns_conflict_without_writing_rows`.
- Existing active synthetic enrollment fixture; repeated request returns 409.
- Enrollment and event counts remain unchanged (1 test / 3 assertions).
- Full backend suite: **134 passed / 50 database-identity-gated skips / 3,853 assertions**.
- Full Playwright suite against the rebuilt backend: **18/18 passed**.
- Pint: both changed PHP files pass.
