# Exploratory UAT responsive and accessibility rerun

**Date:** 12 November 2026, 04:36 WIB  
**Target:** isolated UAT host `http://127.0.0.1:18088`

The admin workspace's 12 module views and therapist/psychologist dashboard and schedule routes now run layout-overflow and serious/critical Axe checks at **1280×900, 768×1024, 390×844, and 320×740**. Both Playwright checks passed (**2/2**, 1.1 minutes). The 768px check exposed a topbar extending 4px beyond the viewport; the tablet breakpoint now matches the content padding. The 320px check exposed a narrow breadcrumb/topbar collision; the breadcrumb truncates and the date metadata contracts at that width.

After rebuilding the isolated frontend, the complete exploratory UAT Playwright suite passed **19/19 in 3.4 minutes**. Vitest passed **48/48**, and `npm run build` passed its TypeScript check and production build.

This covers the listed admin/clinical views and viewports; it does not claim all dialogs, all registration steps, all data states, or every possible viewport were audited. Shared staging and production were not used or changed.
