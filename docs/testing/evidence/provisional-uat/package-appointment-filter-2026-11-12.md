# Package appointment selection regression

**Date:** 12 November 2026 02:44 WIB  
**Target:** isolated local exploratory UAT at `http://127.0.0.1:18088`; synthetic data only

- Fixed the package workspace refreshing its appointment list without the selected patient/service filters. It now loads the selected patient's appointments scoped to the selected package catalog service and keeps the attended appointment selector current when those inputs change.
- Updated the Playwright package scenario to find an unconsumed attended appointment with a matching synthetic assignment, load that patient through the UI, filter the appointment list, and select the newly created catalog using its API ID (catalog display labels can be duplicated).
- Targeted package allocation, expiry edit, consumption and reversal browser journey: **1/1 passed (9.9s)**.
- Full exploratory Playwright suite against rebuilt current-source host: **19/19 passed (3.0 minutes)**.
- Frontend TypeScript, Vitest **48/48**, and production build passed.

No shared staging or production services were modified.
