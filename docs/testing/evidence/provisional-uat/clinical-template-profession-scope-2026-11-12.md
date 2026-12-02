# Clinical template profession scope regression — 12 November 2026

The synthetic clinical template catalog is scoped by practitioner profession: OT accounts receive only therapy note/evaluation/progress templates; PSY accounts receive only synthetic observation/progress/case/referral templates. The document API requires the exact template assigned to each document kind, preventing cross-kind form-schema substitution.

- Backend file: `tests/Feature/ProvisionalClinicalOperationsTest.php`
- Clinical operations suite: 17 passed / 149 assertions on isolated PostgreSQL.
- Focused provisional API + clinical suites: 68 passed / 945 assertions.
- Full Laravel suite: 141 passed / 3,911 assertions; 50 database-identity-gated skips. Those 50 pass in the six dedicated PostgreSQL groups recorded in `gated-postgres-rerun-2026-11-11.md`.
- Browser: four focused clinical/focus/access-control journeys passed before the progress addition; psychology lifecycle and all seven clinical draft form focus/order journeys passed 2/2 after it. The current full exploratory rerun passed 19/19 in 2.7 minutes; see `playwright-current-source-rerun-2026-11-12.md`.
- The test fixture now reads the canonical template version and no longer edits shared UAT template definitions. Existing UAT documents and the template seed were preserved.

All data used for this evidence is synthetic and local.
