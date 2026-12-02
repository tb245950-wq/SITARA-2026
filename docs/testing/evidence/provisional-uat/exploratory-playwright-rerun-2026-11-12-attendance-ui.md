# Exploratory UAT browser rerun after attendance UI update

**Date:** 12 November 2026 · **Target:** isolated local UAT at `127.0.0.1:18088` · **Result:** 19/19 Playwright scenarios passed in 2.8 minutes.

The rerun covers child/adult registration, appointments and attendance, practitioner lifecycle, therapist and psychologist drafts, packages, operational reports, admin module navigation, simulated refunds, account/settings/help, desktop/mobile accessibility and layout, keyboard traversal, and cross-role/cross-practitioner clinical document denial.

The therapist workflow additionally verifies the five attendance states exposed by the clinical UI, rejection of a correction without a reason, reasoned no-show correction and correction back to present, followed by the existing clinical draft/version journey. Frontend `npm run typecheck` and `npm run build` passed. Runtime `/` returned HTTP 200; `/api/health` returned PostgreSQL and Redis `ok`.

Command:

```sh
PLAYWRIGHT_BASE_URL=http://127.0.0.1:18088 \
SITARA_LOCAL_UAT_CREDENTIALS_PATH=/home/partrick/SITARA/.local/exploratory-uat-storage/private/provisional-uat-credentials.json \
npm run test:e2e:uat
```

This browser rerun demonstrates the isolated exploratory build only. It does not prove formal acceptance, production readiness, or real-world policy approval.

After the subsequent appointment mutation synthetic-scope backend hardening, the appointment creation and attendance browser journey was rerun against the rebuilt backend and passed **1/1**. The new boundary-specific API regression and full Laravel results are recorded separately in [appointment mutation scope evidence](appointment-mutation-synthetic-scope-2026-11-12.md).
