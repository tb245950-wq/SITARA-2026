# Clinical Draft Form Focus Rerun — 12 November 2026

- Full isolated exploratory Playwright suite: **19/19 passed in 2.9 minutes**.
- The browser check renders each of the three therapist and three psychologist draft types, enumerates each visible enabled control in DOM order, focuses every control, and checks `:focus-visible` plus a visible outline. The existing therapist session-note form also retains its keyboard focus/order check.
- Native Chromium date inputs expose internal date segments. This test verifies that date controls can receive visible focus, but does **not** claim complete Tab traversal across date inputs.
- Remaining keyboard coverage includes adult public-registration steps, other dialogs, and a full Tab-order review for all roles and viewport sizes.
- Only the isolated synthetic UAT browser/backend was used; shared staging and production were not modified.
