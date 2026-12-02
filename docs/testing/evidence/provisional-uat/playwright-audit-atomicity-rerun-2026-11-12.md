# Exploratory UAT Playwright rerun after audit atomicity fix

**Date:** 12 November 2026  
**Target:** isolated local `http://127.0.0.1:18088`, rebuilt backend, synthetic UAT data  
**Result:** **19/19 passed in 2.8 minutes**

The full browser workflow suite passed after rebuilding the backend for the practitioner profile and qualification audit atomicity fix. Coverage includes synthetic child/adult registration, appointments and attendance, practitioner and clinical workflows, packages, reporting/CSV, simulated refunds, profile/settings, desktop and mobile accessibility/layout checks, keyboard focus/order, and cross-role access denial.

The local API health endpoint reports PostgreSQL and Redis healthy. Shared staging and production were not used or changed. Passing exploratory workflows do not constitute UAT acceptance sign-off; exhaustive object-level authorization and further viewport/focus-order combinations remain open.
