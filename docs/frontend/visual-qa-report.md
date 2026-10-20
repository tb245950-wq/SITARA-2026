# Frontend F2 visual QA

2026-10-20. Baseline `b41d63d`; initial working tree clean. **Engineering validation PARTIAL; UI/UX stakeholder approval NOT RECEIVED.** Existing components retained. No clinical workflows or permissions introduced.

## Reference freshness and method

Figma file `9W6mpPOw7FkKMU79zgVqHI`. Fresh get_design_context with screenshots succeeded for TKA 14:987. Calls for Login 1:124, Admin 4:9 and Psikolog 14:1975 returned the Starter-plan MCP quota limit. Those three were compared with their original Figma exports/specifications preserved in `b41d63d`, not claimed as freshly inspected. [Access evidence](../testing/evidence/frontend-f2/figma-access.json). Source freshness for those three frames requires UI/UX confirmation or new exports; no account/plan changes attempted.

Baseline browser screenshots were captured before edits into [baseline](../testing/evidence/frontend-f2/baseline/browser-results.json); after screenshots and assertions are in [after](../testing/evidence/frontend-f2/after/browser-results.json). Same Chromium, local font/assets, synthetic fixture, source-size desktop viewports (login 1440×900, Admin 1588×1712, clinical 1588×1161), plus 320/375/768/1024/1440/1588px reflow checks. Original exports are scaled images; no full-image numerical pixel tolerance or stakeholder sign-off is inferred.

## Findings and verified fixes

| Item | Original evidence | Before | F2 result |
|---|---|---|---|
| Login typography/geometry | 1:150 card (486,219), 468×513 at 1440×900; Instrument Sans; 52px inputs | Main geometry matches | No login change; exact card assertion remains PASS |
| Branding/assets | Original JMC PNG crops and SVG exports from four frames | Original local assets present | No asset replacement; images load; no temporary asset URLs introduced |
| Sidebar/navigation | 282px dark #1E293B, active #D3FF98, original icon slots; label TKA frame = Terapis | Retained synthetic previews and disabled clinical menus | No role/nav policy change; desktop shell matches main dimensions |
| Clinical right column | Psikolog source layer 14:2738 width 334px (baseline context); fresh TKA 14:1882 width 334px | Flexible 1.85:1 grid gives about 429.5px right panel at 1588px | Fixed desktop right track 334px; browser asserts 334px for both workspaces; responsive stack preserved |
| Report icon containers | Psikolog 14:2746, 32×32 white container, 16px SVG; original export visibly shows containers | Bare SVG directly beside text | Restored 32px white rounded wrapper; intrinsic SVG unchanged |
| Task icon containers | Fresh TKA 14:1889, 34×34 #FFF0F2; third send icon on #EAF0FF | Bare 17px SVG directly beside text | Restored 34px wrappers and source backgrounds; original SVG unchanged |
| Spacing/panel structure | Workspace 30px/32px padding, 22px gaps; statistic 18px padding/14px gaps | Baseline tokens retained | Only verified right-column/wrapper dimensions corrected |
| Colors/interactive states | Source blue/pink accents, neutral fields, source idle frames | Accessible dark button/link text, disabled role/recovery and synthetic banner are documented deviations | Retained; no invented hover/loading/error Figma variants claimed |
| Responsive/keyboard | No supplied mobile/state frame specification | Engineering reflow/focus/labels/loading/error/empty integration panel | Browser PASS for 24 screen-width combinations, no page overflow/missing images; keyboard/toggle/error/loading retained |

Runtime changes only: `frontend/src/style.css` and `frontend/src/views/WorkspacePreview.vue`. Desktop split fix applies to clinical panels; Admin's equal-column chart override and narrow-screen stacking remain intact. No auth/router/store/component replacement.

## Before/after review links

| Screen / reference | Before | After |
|---|---|---|
| [Login 1:124](../testing/evidence/frontend-figma/login.png) | [1440px](../testing/evidence/frontend-f2/baseline/login-1440.png) | [1440px](../testing/evidence/frontend-f2/after/login-1440.png), [375px](../testing/evidence/frontend-f2/after/login-375.png) |
| [Admin 4:9](../testing/evidence/frontend-figma/admin.png) | [1588px](../testing/evidence/frontend-f2/baseline/admin-1588.png) | [1588px](../testing/evidence/frontend-f2/after/admin-1588.png), [375px](../testing/evidence/frontend-f2/after/admin-375.png) |
| [Psikolog 14:1975](../testing/evidence/frontend-figma/psychologist.png) | [1588px](../testing/evidence/frontend-f2/baseline/psychologist-1588.png) | [1588px](../testing/evidence/frontend-f2/after/psychologist-1588.png), [375px](../testing/evidence/frontend-f2/after/psychologist-375.png) |
| [TKA 14:987](../testing/evidence/frontend-figma/tka.png) | [1588px](../testing/evidence/frontend-f2/baseline/tka-1588.png) | [1588px](../testing/evidence/frontend-f2/after/tka-1588.png), [375px](../testing/evidence/frontend-f2/after/tka-375.png) |

[Loading](../testing/evidence/frontend-f2/after/login-loading.png), [error](../testing/evidence/frontend-f2/after/login-error.png), [real backend invalid credentials](../testing/evidence/frontend-f2/real-login-invalid.png). QA visually inspected all four original references and resulting desktop views; mobile reflow is engineering validation, not evidence of a Figma mobile variant.

## Differences awaiting review (not silently “fixed”)

Preview notice shifts workspace vertical positions; extra empty integration panel is intentional. Clinical tables/report/schedule contents and Admin tables/charts remain simplified synthetic shells, with different rows/columns/actions and some omitted detailed source panels/copy. Original patient-like Figma names are not copied into runtime fixtures. No clinical feature is inferred from a visible control. Source typography/accent is retained except the previously documented contrast adjustments. Mobile/sidebar stacking, focus/loading/error states, growing cards on validation/zoom, support destination, and disabled reset/role choices require review; no new business interaction has been approved.

## UI/UX approval checklist — all pending

- [ ] Confirm exact Figma revision for 1:124, 4:9, 14:1975 and 14:987, including the three quota-blocked fresh reads.
- [ ] Review desktop typography, spacing, source assets/crops, corrected 334px clinical panels and 32/34px icon containers.
- [ ] Accept or request changes to dark accessible label/link colors against blue/pink source surfaces.
- [ ] Review simplified synthetic tables/charts/report/schedule panels and identify any further purely visual work; do not approve clinical behavior by screenshot.
- [ ] Confirm TKA/Terapis terminology and visual navigation labels separately from business-role mapping.
- [ ] Review 320/375/768px reflow, bounded table scrolling, keyboard focus/order and text zoom; supply actual mobile variants if available.
- [ ] Review login idle/loading/422/419/throttle/expired-session states, disabled recovery/role control and support copy/destination.
- [ ] Record reviewer name, authority, date, Figma revision, accepted deviations, outstanding issues and explicit approve/reject decision.

Approval record: **NOT RECEIVED**. No stakeholder was contacted through tools and no checklist item above is represented as stakeholder-approved. Phase 4C remains NO-GO.
