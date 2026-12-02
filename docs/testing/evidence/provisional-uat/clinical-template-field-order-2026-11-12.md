# Clinical Template Field Order Regression — 12 November 2026

## Finding and correction

The clinical form schema is stored in PostgreSQL `jsonb`, which does not preserve object-key insertion order. The UAT templates endpoint previously iterated those keys directly, so evaluation fields appeared in reverse/alphabetical order; in particular, the end date could appear before the start date. The endpoint now uses the explicit `field_order` list for newly synchronized versions and the server-owned UAT catalog order for legacy versions. The synthetic session note also has a catalog fallback order.

## Verification

- Focused PostgreSQL regression: **1 test / 31 assertions passed**. It exercises current template versions after removing `field_order` to represent pre-fix data, then confirms the API follows the server catalog.
- Combined provisional API and clinical suites: **62 tests / 903 assertions passed** (API 47/772; clinical 15/131).
- Full Laravel run: **135 passed / 3,869 assertions / 50 database-identity-gated skips**. The 50 gated tests have separate isolated PostgreSQL passes documented in the existing evidence record.
- `npm run typecheck`: passed.
- Full exploratory Playwright suite: **19/19 passed in 2.8 minutes**. It asserts intended displayed field order and visible focus for all controls in the three therapist and three psychologist form types.
- Only isolated local synthetic UAT services and data were used; shared staging and production were not changed.

## Remaining limit

Chromium's native date editor retains DOM focus while moving through internal date segments. The UI test verifies date control focus visibility and form field order but does not certify full Tab traversal through those segments.
