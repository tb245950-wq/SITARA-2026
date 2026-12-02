# Clinical attendance UI rerun — 12 November 2026

The isolated clinical workspace now exposes all five backend-supported attendance states: present, late, absent, excused, and no-show. A correction requires a user-entered reason of at least five characters; attendance controls are disabled until the appointment starts. The amendment history continues to reference `amends_version`.

Verification: `npm run typecheck` and `npm run build` passed. The targeted Playwright therapist workflow passed after exercising a rejected correction with no reason, a no-show correction, a correction back to present, and the synthetic draft/version journey. The test runs against the isolated local UAT host only.

The local app responds at `http://127.0.0.1:18088/` with HTTP 200. `/api/health` reports PostgreSQL and Redis `ok`. This focused rerun does not change the overall readiness decision, which remains partial pending broader module and boundary coverage.
