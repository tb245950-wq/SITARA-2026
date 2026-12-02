# Adult Registration Keyboard Focus Regression — 12 November 2026

## Coverage added

The public adult registration flow is included in the keyboard focus and document-order audit. The browser check focuses each identity field and verifies visible focus for: full name, birthplace, birth date, current address, and phone number. It verifies DOM order and actual Tab traversal from name through birth place, the native date editor, address, phone, and the return-home link. Chromium consumes Tab presses within its internal date segments before moving to the address field; once the browser returns focus to the DOM, the next field has a visible focus indicator. This complements the child-registration and therapist/psychologist clinical-form focus checks.

## Verification

- Focused Playwright case: **1 passed in 9.9 seconds** after adding real Tab traversal through the native date editor.
- The updated full isolated exploratory UAT Playwright suite passed **19/19 in 2.7 minutes**.
- Includes adult and child registration flows, admin intake/review/candidate dialogs, all 12 UAT modules, desktop/mobile accessibility scans, and therapist/psychologist workflows.
- Chromium's internal date-segment focus is browser-owned and is not exposed as a DOM focus target for inspecting its individual segment highlight. The test verifies Tab leaves the date editor and places visible focus on the following address field.
- Only isolated local synthetic UAT was used; shared staging and production were not changed.
