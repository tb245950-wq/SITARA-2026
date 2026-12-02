# Dashboard layout cleanup

2026-10-21. User explicitly requested cleanup of all role dashboards and immediate build/application.

Replaced overlapping historical dashboard CSS with one shared workspace stylesheet. Sidebar uses a consistent width, an independently scrollable navigation area on desktop, a compact collapsible menu at tablet/mobile widths, and a stable account/logout area. Admin, Psikolog, and Terapis share heading sizes, spacing, card heights, muted empty-state text, icon bounds, and responsive feature grids. Removed role-specific styling that gave identical unavailable metrics different warning/success colors. Preserved login/recovery responsive rules and contact page scoped CSS. Empty data remains empty; no patient, analytics or database changes were introduced.

Docker frontend image built successfully. All 18 frontend unit tests and vue-tsc/Vite production compilation passed. Applied with `docker compose up -d --no-build --no-deps --wait --wait-timeout 90 frontend`; frontend is healthy.

Real Chromium verification signed into each of the three actual jmc.id accounts, checked dashboard layouts at 320, 375, 540, 768, 1024 and 1440 pixels, exercised mobile menu expand/collapse, and opened all 27 feature routes. All checks passed: no horizontal document overflow, missing images or JavaScript page errors; correct active navigation per page. Screenshots at 375px and 1440px per role and machine-readable results are retained in docs/testing/evidence/dashboard-layout-2026-10-21/. Admin desktop/mobile screenshots were visually inspected. This is Chromium coverage, not cross-browser or full accessibility acceptance.

Reproduce with `node docs/testing/dashboard-layout-check.cjs` after making Playwright available on the module path. Runner reads the private ignored .local/replacement-credentials.json and never prints passwords/cookies. Current helper paths target this workspace.
