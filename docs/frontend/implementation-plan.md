# Frontend reference integration — approval-gated plan

2026-10-20. **AUDIT ONLY. Figma source BLOCKED; frontend implementation HOLD.** This fulfills the documentation possible at the access gate, not a completed design audit or approval to build. [Inventory](figma-screen-inventory.md), [design system](design-system.md), [mapping](screen-route-mapping.md).

| Step | Concrete output / exit condition | Current state |
|---|---|---|
| 1. Recover Figma source | Working reader or complete exported frames/assets/tokens/prototype metadata with node IDs and revision; synthetic/redacted content only | BLOCKED: plugin installed but reader not exposed; web failed; no local exports |
| 2. Complete design audit | All pages/frames/components/flows enumerated with coverage and provenance; typography/color/spacing/grid/icon tokens measured | NOT VERIFIED; no visual values guessed |
| 3. Finish screen/backend/FR mapping | Actual node → route → component → existing/proposed API → atomic FR/validation status | PARTIAL: existing routes/APIs documented, Figma column unknown |
| 4. Review differences and implementation scope | Review actual login comparisons, responsive/state/accessibility gaps and assets; explicit user implementation approval | HOLD until steps 1–3 complete; this turn grants audit/review only |
| 5. Implement approved visual foundation | Vue/TS components and token values extracted from accepted design; retain Vite/Pinia/Router and session/CSRF behavior | NOT STARTED |
| 6. Apply visuals to backend-supported screens | Login and existing authenticated technical view only if present/mapped/approved; exclude unsupported actions | NOT STARTED; existing backend support does not itself authorize this step |
| 7. Validate and present review | Existing auth/frontend regression, responsive/keyboard/error/loading checks and actual screenshot comparison where available | Future change validation, not a visual PASS now |

Implementation must not start just because this document exists. No generic substitute, framework replacement, account registration/recovery, clinical dashboard or patient workflow is authorized. Phase 4C clinical implementation and Phase 5 remain independently gated even after visual approval. Figma is the intended visual reference, not a source of business-rule approval.

## Future verification design — not executed visual tests

When exports/source are available, capture the actual source frame and Vue page at matching viewport/dimensions, browser, zoom, font/assets and deterministic fictional state. Record source node/revision, test commit, viewport, image paths and relevant state. Compare overlays/diffs; ask the design reviewer to approve a tolerance after examining actual differences. Do not invent a numerical tolerance or call a result pixel-perfect without source comparison. A screenshot alone cannot prove responsive constraints or interaction semantics.

Exercise login idle/submitting/error/throttled, restoration success/anonymous/outage, protected navigation and logout pending/failure/success as supported by Phase 3. Inspect source for equivalent states; missing design states require review, not fabricated Figma inventory entries. Clinical empty/loading states wait for approved backend contracts and FR/access rules. No screenshot framework/browser dependency is installed for an inaccessible-source audit.

## Regression and handoff

Current source stays unchanged. Existing Phase 1–3 regression is rerun as part of the accompanying [Phase 4B review](../reviews/phase-4b-decision-package.md), with fresh evidence under phase-4b-review prefixes; this is not Figma/visual-regression evidence. No backend auth change is needed for audit/mapping.

To continue, provide Figma exports/access listed in the inventory, then review completed audit/mapping and approve an explicit frontend implementation scope. Do not transmit patient data or credentials. **Stop after this audit packet and decision package; no frontend implementation, Phase 4C or Phase 5.**
