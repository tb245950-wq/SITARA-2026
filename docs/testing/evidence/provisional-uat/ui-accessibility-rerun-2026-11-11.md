# UI accessibility rerun — 11 November 2026

Environment: isolated local Docker UAT at `http://127.0.0.1:18088`; synthetic data only.

- `npm run typecheck` — PASS (`vue-tsc -b`).
- Playwright exploratory UAT suite — PASS, 18/18 (2.9 minutes, one worker; rerun after the earlier documented pass).
- The run used the documented local harness settings: synthetic UI flag, proxy to `127.0.0.1:18088`, and private local UAT credentials outside the source archive.
- Axe checks include all 12 admin UAT module tabs (desktop and mobile), practitioner and psychologist UAT modules (desktop/mobile), and registration review drawer, intake dialog, and patient comparison dialog (desktop/mobile).
- Registration overlay scans include serious/critical Axe violations and horizontal overflow checks. Axe exposed several low-contrast labels and metadata values; colors were darkened and the registration journey rerun successfully.
- Existing keyboard journey covers the admin UAT module bar and visible focus indicator. This evidence does not represent a full application-wide keyboard or accessibility certification.

The check was run against the isolated UAT stack. Shared staging and production were not modified.

- Keyboard focus coverage also verifies child registration fields in logical document order and visible focus on therapist attendance/document controls. This is targeted coverage, not a full application keyboard audit.
