# Therapy package expiry boundary — 12 November 2026

## Regression

A frozen-clock PostgreSQL test creates one synthetic package expiring today and another expiring yesterday. It proves that use on the `expires_on` date is accepted, use after that date returns 422, package list status is `active` on the final valid day and `expired` afterward, and no consumption ledger event is written for the expired package.

## Verification

- Focused boundary regression: **1 test / 12 assertions passed**.
- Full `ProvisionalOperationsApiTest` suite after rebuilding the isolated backend image from current source: **61 tests / 932 assertions passed**.
- Pint formatting check for the changed test file: passed.
- Isolated local PostgreSQL `*_provisional` database; no shared staging/production data used.

Reproduction:

```sh
docker compose -f compose.exploratory-uat.yaml --env-file .local/exploratory-uat.env exec -T backend php artisan test --filter=test_package_expiry_date_is_inclusive_and_consumption_closes_the_following_day
docker compose -f compose.exploratory-uat.yaml --env-file .local/exploratory-uat.env exec -T backend php artisan test --filter=ProvisionalOperationsApiTest
```

This closes the tested package expiry date boundary. It does not close the separately tracked broad object-authorization and accessibility coverage gaps or change overall UAT readiness from **PARTIAL**.
