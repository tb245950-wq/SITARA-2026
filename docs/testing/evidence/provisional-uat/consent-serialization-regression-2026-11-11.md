# Reminder consent serialization and exploratory UAT rerun

**Date:** 11 November 2026  
**Target:** isolated synthetic UAT PostgreSQL and browser stack at `127.0.0.1:18088`.

## Change

- Consent updates lock the selected guardian row within a PostgreSQL transaction.
- Simulated reminder delivery locks the same guardian row and rechecks the current consent state before recording a result.
- The consent mutation and simulated delivery are serialized; external messages are never sent.
- Practitioner directory tests query their synthetic test user's email so seeded records on earlier pages do not make assertions order-dependent.

## Evidence on 11 November

- Laravel Pint: both changed controllers passed.
- Reminder-focused PostgreSQL regressions: **3 tests / 27 assertions passed**, including foreign guardian IDOR denial and opt-out recheck.
- Full current-source Laravel suite: **134 passed / 3,853 assertions / 50 identity-gated skips**.
- Full exploratory Playwright suite against the rebuilt backend: **18/18 passed in 2.7 minutes**.

The cross-process PostgreSQL race verification and newer suite totals are recorded in `consent-concurrent-race-rerun-2026-11-12.md`. No shared staging or production service was changed.
