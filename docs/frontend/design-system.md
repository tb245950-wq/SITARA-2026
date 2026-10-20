# SITARA design-system audit — Figma reference gate

2026-10-20. **BLOCKED for Figma-derived values.** No visual token or reusable Figma component has been verified. [Access/inventory](figma-screen-inventory.md). Vue 3 + TypeScript + Vite + Pinia + Vue Router remain the approved stack. No application code, dependency, CSS token or icon library is changed by this audit.

## Design-token extraction status

| Area | Figma value / evidence | Required verification |
|---|---|---|
| Typography | UNKNOWN | Families, licensed font files/links, weights, size/line-height/letter-spacing and responsive styles |
| Color palette | UNKNOWN | Primitive and semantic colors, opacity, modes/aliases and state colors |
| Spacing | UNKNOWN | Actual component paddings/gaps, token scale and layout constraints; do not infer an 8px system |
| Grid/layout | UNKNOWN | Columns, gutters, margins, container widths, alignment and responsive rules |
| Icons/brand/assets | UNKNOWN | Actual vector/image exports, source/usage permissions, sizing and variants |
| Components | UNKNOWN | Component sets, variants, slots/properties, state/focus/disabled behavior |
| Radius/elevation/motion | UNKNOWN | Border widths, radii, shadows, durations and reduced-motion behavior if specified |

No primary color, brand font, card shape or navigation pattern is attributed to Figma. The existing green login is a Phase 3 technical foundation, not an accepted JMC visual system.

## Actual Phase 3 visual baseline — diagnostic only

Source: `frontend/src/style.css`, `views/Login.vue`, `views/Home.vue`, `auth.ts`, `router.ts` at baseline commit `85b0da6` (runtime source unchanged from Phase 3). These are **current implementation values**, not proposed replacement tokens or Figma observations.

| Area | Actual implementation | Figma comparison |
|---|---|---|
| Font | system-ui, sans-serif | NOT VERIFIED |
| Text/page background | #18352f / #eef4f1; white main surface | NOT VERIFIED; not brand approval |
| Button/error/focus | #185947 button, white button text; #9a2020 alert; #ab6500 focus outline | NOT VERIFIED; no contrast audit claimed |
| Main layout | max-width 30rem, margin 8vh auto, padding 2rem, radius 1rem | NOT VERIFIED |
| Form/control spacing | grid gap .8rem; input/button padding .8rem | NOT VERIFIED |
| Responsive rule | max-width 35rem media query, 1rem main margin, 1.5rem padding | NOT VERIFIED; not a discovered Figma breakpoint |
| Icons/images | No brand image/icon in Login/Home markup inspected | Figma asset inventory unknown |

## Reuse and interaction audit

Existing reusable **behavior**: Pinia auth store, request/CSRF helper, route guard and safe redirect. Existing UI views: Login.vue and Home.vue under App.vue/RouterView. No shared UI component library or design-token file exists in the inspected source.

Future extraction candidates after source access and approval are the controls/status wrappers that actually repeat in accepted Figma frames. Naming, variant APIs and component count remain TBD. This audit does **not** label generic AppButton/TextField/Card designs as found in Figma or create those components.

## Login comparison and states

| Requirement / aspect | Existing Phase 3 evidence | Figma evidence / gap |
|---|---|---|
| Identity/password contract, R01.1 | Email/password labels; email type; autocomplete username/current-password; max lengths; password cleared after submit | Frame fields/copy/layout unknown; design cannot authorize account signup/recovery/OAuth absent backend support |
| Loading | Disabled controls/button and form aria-busy while login; logout disabled/loading text | Visual/loading variants unknown |
| Error | Generic login alert; specific throttle wait message; restoration outage notice; retryable logout error | Layout/copy/accessibility alignment unknown |
| Restoration | Router awaits Pinia current-user restoration before guarded route | No explicit app-wide restoration spinner/skeleton in App.vue; document as gap for future approved UI, not silently invent it |
| Empty state | No clinical collection/dashboard implemented; anonymous session redirects to login | Empty designs and data screens unknown; do not fabricate patient empty state |
| Keyboard/responsiveness | Native controls, associated labels, focus-visible CSS and one media query present | Browser/assistive technology behavior, small viewport coverage and design compliance not validated by source inspection alone |
| Security, R01.1/R01.2/R15.3 | Cookie/CSRF/session behavior, protected root, no localStorage credentials | Preserve behavior irrespective of visual reference; no backend auth changes authorized |

Accessibility recommendations are **review criteria**, not invented visual values: test keyboard order/visible focus, programmatic labels/error association and announcements, touch usability, zoom/reflow, contrast from actual extracted colors and reduced motion when relevant. Resolve conflicts with design owner; retain security and accessible semantics while reviewing the specific visual change. Screenshot accuracy and accessibility are separate assertions.
