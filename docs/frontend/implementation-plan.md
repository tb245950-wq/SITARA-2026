# Frontend foundation implementation plan
2026-10-20. Current user request authorizes frontend foundation implementation; earlier audit-only hold is superseded for this scope. Phase 4C remains NO-GO.

1. Audit repository, clean Git/HEAD, existing auth/router/API/styles/dependencies/assets and phase boundaries. Completed; reuse existing Pinia store, request helper, CSRF, safe redirect and auth guard. No shared UI/assets existed.
2. Recover four explicit Figma nodes through reader MCP, context and screenshot; inspect repeated structures and download original static assets. Completed for supplied frames; component-library variants/mobile evidence incomplete.
3. Implement login presentation and accessible shared primitives with no auth contract change. Completed.
4. Compose shared workspace layout and separate visual configs. Completed as authenticated development-only synthetic previews because canonical role/permission mapping is unresolved.
5. Verify typecheck, unit tests, production compilation, backend authentication/authorization and HTTP smoke. Baseline container passed. Record final results in the [report](../reports/frontend-foundation-figma-alignment.md).
6. Exercise browser login fixture, keyboard/reflow/assets, capture comparison evidence where runtime is available. Clearly distinguish synthetic frontend browser checks from live Sanctum HTTP testing.
7. Document actual scope, intentional differences and remaining approvals; inspect staged files/secrets/whitespace and make a local focused commit after successful verification. No remote/push/deploy.

## Baseline
HEAD d8c107af242aa4a69a7e0a488671de99fa9f0032; working tree clean. Frontend is Vue 3/TypeScript/Vite/Pinia/Vue Router, plain CSS and Vitest; source contains Login/Home, auth/router and health helpers. package-lock remains unchanged.
Host Node 20.19.2 is outside declared >=22.12 <23; host node_modules lacks Pinia/Router and host typecheck failed. Supported Docker Node 22 baseline passed typecheck, 10 frontend tests and build. Backend baseline: 14 passed/62 assertions; 4 conditional integration/database tests skipped in that invocation. Auth disposable run separately passed 11 tests/61 assertions and real HTTP checks.

## Follow-up gate
Approve canonical workspace mapping and server-supplied permission metadata before connecting dashboards. Review simplified preview geometry, accessibility deviations and responsive decisions against design; obtain component/mobile/state variants where available. No automatic clinical phase follows this task.
