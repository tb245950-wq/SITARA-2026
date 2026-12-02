# Package Consumption Cross-Patient Binding — 12 November 2026

## Risk checked

Both records can be valid synthetic UAT records while still belonging to different patients. A package mutation must bind the selected package to the exact appointment patient and service, not merely accept any attended synthetic appointment.

## Regression

The PostgreSQL regression creates two synthetic patients, an attended appointment for the second patient, and a package for the first patient. Attempting to consume the first patient's package using the second patient's appointment returns **422** and creates no package ledger movement.

## Verification

- Focused case: **1 passed / 4 assertions**.
- Provisional operations API suite: **49 passed / 786 assertions**.
- Full isolated Laravel suite: **137 passed / 3,883 assertions / 50 database-identity-gated skips**. The gated tests have separate PostgreSQL passes recorded in the existing evidence report.
- Shared staging and production were not modified.
