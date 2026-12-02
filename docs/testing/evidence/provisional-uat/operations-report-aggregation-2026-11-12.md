# Operational report aggregation regression — 12 November 2026

## Scope

The regression uses the isolated exploratory-UAT PostgreSQL database and synthetic records. It snapshots report totals, creates an appointment and marks attendance, creates a therapy package and consumes a session, records and verifies a simulated payment, then confirms the report reflects the resulting deltas. It also checks that the exported CSV includes the synthetic patient code and attendance status.

## Results

- Focused regression: **1 test / 20 assertions passed**.
- Provisional Operations API suite: **60 tests / 920 assertions passed**.
- Full Laravel suite: **150 tests / 4,037 assertions passed**, with **50 identity-gated tests skipped** in this aggregate run. Those tests have separate evidence from dedicated disposable PostgreSQL databases.
- Targeted Playwright report journey: **1/1 passed**.
- Pint check for the changed API test: passed.
- `http://127.0.0.1:18088/`: HTTP 200. `/api/health`: API, PostgreSQL, Redis `ok`.

## Reproduction

Run from the repository root:

```sh
docker compose -f compose.exploratory-uat.yaml --env-file .local/exploratory-uat.env exec -T backend php artisan test --filter=test_operational_report_aggregates_current_synthetic_appointment_package_and_payment_data
docker compose -f compose.exploratory-uat.yaml --env-file .local/exploratory-uat.env exec -T backend php artisan test --filter=ProvisionalOperationsApiTest
docker compose -f compose.exploratory-uat.yaml --env-file .local/exploratory-uat.env exec -T backend php artisan test --compact
PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npx playwright test e2e/exploratory-uat-end-to-end.spec.ts -g 'admin filters operational reports, exports synthetic CSV'
```

## Limitations

This verifies the current synthetic operational report calculations and CSV path. It does not establish finance reconciliation against a real payment provider, production reporting semantics, or full UAT sign-off. Overall readiness remains **PARTIAL** as recorded in the readiness report.
