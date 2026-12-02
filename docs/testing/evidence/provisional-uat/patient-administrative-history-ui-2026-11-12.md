# Patient administrative history UI verification — 12 November 2026

- Patient detail now renders individual administrative history entries with event type, result, synthetic service, practitioner, actor and timestamp.
- The UI renders only allowlisted metadata keys (`status`, `reason_code`); arbitrary metadata is omitted from the response/UI.
- PostgreSQL feature regression: `patient_detail_requires_active_verified_practitioner_and_current_assignment` passed, 24 assertions, including actor/service/practitioner binding and omission of an unapproved metadata key.
- Focused Playwright child-registration-to-operations journey passed, including history heading and seeded `appointment_created` event.
- Full isolated exploratory Playwright: 19/19 passed in 3.5 minutes.
- Vitest: 48/48; TypeScript/production build pass; Pint: 186 files pass.
- Full Laravel suite: 146 passed / 3,979 assertions / 50 explicitly identity-gated skips. Focused Provisional API suite: 56 passed / 862 assertions.
- Isolated local UI and API health return HTTP 200; PostgreSQL and Redis report `ok`.
- Shared staging/production were not modified.

## Follow-up observed and fixed

The first focused browser attempt exposed that administrative and assignment history shared a CSS class. Their selectors are now separate; the scenario passes against rebuilt local containers.
