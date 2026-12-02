# Clinical workspace responsive and accessibility follow-up — 12 November 2026

## Scope and result

The serious/critical Axe and horizontal-overflow check now covers ten non-modal therapist/psychologist routes at 320×740, 390×844, 768×1024 and 1280×900:

- Therapist: dashboard, schedule, form catalog, approved local preview `FORM-014`, account profile.
- Psychologist: dashboard, schedule, form catalog, approved local preview `FORM-008`, account profile.

The targeted Playwright check passes **1/1** across all 40 route/viewport combinations. It found and drove fixes for insufficient text contrast in the clinical form catalog/account, a low-contrast account primary action, and an invalid `aria-readonly` attribute on a section in the clinical form renderer. Preview/read-only state remains conveyed through the visible status message and native read-only/disabled controls.

The full isolated exploratory-UAT Playwright suite then passes **21/21 in 3.8 minutes**, including registration, admin and practitioner journeys, role isolation, and keyboard checks. Frontend TypeScript/production build passes; Vitest passes **48/48**. Only the isolated local frontend image was rebuilt; shared staging and production were not changed.

## Reproduction

```sh
PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npx playwright test e2e/exploratory-uat-end-to-end.spec.ts -g 'therapist and psychologist UAT modules pass WCAG serious/critical and desktop/mobile layout checks'
PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json npm run test:e2e:uat
npm run build
npm test -- --reporter=dot
```

## Remaining coverage boundary

This extends coverage to form catalogs, local form previews, and clinical account profiles; it does not claim an exhaustive audit of every authenticated, public, error, notification, and dialog state in the application. Overall readiness remains **PARTIAL** for broader object-level authorization and the remaining UI-state coverage, with JMC decisions still required for real-world legal, clinical, financial, and external integrations.
