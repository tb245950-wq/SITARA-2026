# Public and authentication accessibility follow-up — 12 November 2026

## Scope and result

The serious/critical Axe and horizontal-overflow test covers seven routes at 320×740, 390×844, 768×1024 and 1280×900 (28 route/viewport combinations): landing page, login, support, forgot password, reset password, child registration and adult registration.

The targeted Playwright check passes **1/1**. It found and drove fixes for landing-page link/text contrast, login helper-text contrast, registration button/stepper/metadata/helper-text contrast, and an accessible-name mismatch on the support brand link. The brand link now derives its accessible name from its visible content.

The full isolated exploratory-UAT Playwright suite passes **22/22 in 4.1 minutes** against the rebuilt current frontend. This includes public intake, admin and clinical workflows, payment/package/report journeys, role isolation, keyboard traversal, 12 admin module accessibility scans, and ten clinical route accessibility scans. TypeScript/production build passes; Vitest passes **48/48**. The stack is isolated local Docker/PostgreSQL; no shared staging or production system was changed.

## Reproduction

```sh
PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npx playwright test e2e/exploratory-uat-end-to-end.spec.ts -g 'public and authentication screens pass WCAG serious/critical and responsive layout checks'
PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npm run test:e2e:uat
npm run build
npm test -- --reporter=dot
```

## Remaining boundary

Public pages in their initial route state are covered here; registration step-by-step focus and dialog states have separate evidence. This is not an exhaustive audit of every validation/error/notification/dialog state or all object-level authorization combinations. Overall readiness remains **PARTIAL** for those remaining coverage items and real-world integration/decision gates.
