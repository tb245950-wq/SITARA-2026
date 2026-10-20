# JMC frontend design system

User-requested local staff-help override after F2: login role buttons removed, compact card minimum 439px, recovery/support links enabled with [gated local contracts](../security/local-staff-help.md). Existing source Figma frame/specifications remain recorded below; this override is not attributed to Figma or stakeholder approval. New helper pages reuse existing typography/assets/tokens.
2026-10-20. Extracted from four inspected Figma nodes; see [inventory](figma-screen-inventory.md). Implementation uses plain CSS, Vue 3 and existing dependencies. No UI library or Tailwind added.

| Element | Observed specification |
|---|---|
| Typeface | Instrument Sans, regular/medium/semibold/bold |
| Text / muted / border | #182321 / #697573 / #E1E7E6 |
| Login page / input | #F7F8FA / #F3F5F7 |
| Login button / link | #39B5FA / #009FE3 |
| Login heading / labels / input copy | 28px 700 / 13px 600 / 14px 400 |
| Login card | 468px wide, 513px reference height, radius 18px, horizontal padding 40px, vertical 18px |
| Login shadow | 0 16px 50px -8px rgba(36,50,71,.11) |
| Form / field gap | 18px / 7px |
| Inputs / button | 52px high, radius 12px |
| Sidebar | 282px wide, #1E293B; active #D3FF98, text #203600 |
| Workspace | White, padding 30px 32px 32px, section gap 22px |
| Admin workspace exception | Content width 1242px, top padding 24px, gap 24px; heading 24px, statistic padding 20px/value 28px; first tile includes 96px green block |
| Statistics | Gap 14px, padding 18px, radius 12px, value 26px bold |
| Clinical accent | #F04F67 |
| Clinical action | 42px high, radius 8px |
| Report/schedule surfaces | #F3F5F7, radius 8px |

Tokens are in frontend/src/style.css. Layout geometry derived from inspected layers is used where applicable; font files are local under public/assets/fonts with OFL.txt. No external font requests at runtime.

## Reusable responsibilities
AuthLayout owns watermark/card. FormField supplies label and icon slots; AppButton supplies primary submit style. StateMessage supports empty/loading/error semantics. AppLayout/AppSidebar/AppHeader compose the workspace; DashboardCard and DashboardStatistics share panel structures. workspaces.ts holds visual navigation/statistic configuration separately from rendering. WorkspacePreview composes the three visual variants without business-role dispatch.

## Deliberate accessibility and integration differences
- Primary login label uses #07354E instead of Figma white (white on #39B5FA has insufficient normal-text contrast). Links/support use #006C9B; placeholders use #74817E. Focus rings use #005F90. Disabled clinical controls preserve design shapes but have no business action.
- Role selection and recovery are disabled; support is informational text, without an invented destination. Native input labels, autocomplete, required/max-length validation, error association, password toggle state, aria-busy and visible keyboard focus are retained.
- Card height can grow for errors/text zoom; no clipping of recovery or validation messages. The watermark retains the source crop/opacity and uses its original source image.
- Preview banner, disabled controls, synthetic copy, empty integration panel, semantic charts/progress, responsive reflow and mobile navigation are engineering additions. No mobile Figma specification is claimed.
- Reflow thresholds 1250/1000/700/420px and short-screen 650px are implementation choices. Sidebar becomes a two-column navigation region at <=700px; there is no invented hamburger modal. Tables may scroll inside their own bounded container.

Full pixel equivalence is not claimed: preview sections intentionally simplify clinical content and interactions. Review differences against saved screenshots before approving visual acceptance.
