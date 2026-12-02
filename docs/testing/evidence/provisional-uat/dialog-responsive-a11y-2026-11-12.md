# Responsive modal and keyboard coverage — 12 November 2026

## Scope

The application has four modal dialogs in the exploratory UAT paths: registration intake, registration review drawer, duplicate-candidate comparison, and clinical document signing confirmation. The shared Playwright dialog scan now checks each at 1280×900, 768×900, 390×844, and 320×740.

Each viewport is checked for horizontal overflow and serious/critical Axe violations. Registration and signing flows also assert modal semantics, focus containment with Tab/Shift+Tab, Escape dismissal, and focus return where the journey already exercises it.

## Verification

Command from `frontend/`:

```sh
PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 \
SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json \
npx playwright test e2e/exploratory-uat-end-to-end.spec.ts \
  -g 'child registration is reviewed|therapist creates a synthetic session draft'
```

Result: **2 passed in 1.0 minute**. The child registration journey exercised all three registration dialogs; the therapist journey exercised the signing confirmation modal.

## Limits

This covers those four modal states only. It does not certify every non-modal screen, every responsive layout, or professional signing behavior. Signing remains a synthetic UAT simulation.
