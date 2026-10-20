# Figma Jogja Medical Center — screen inventory audit

2026-10-20. **BLOCKED — source content unreadable in this session. Audit/mapping only; implementation not approved.**

Design URL supplied by user: https://www.figma.com/design/9W6mpPOw7FkKMU79zgVqHI/Jogja-Medical-Center?node-id=0-1

File key from URL: `9W6mpPOw7FkKMU79zgVqHI`; supplied node locator `0:1`. The title “Jogja Medical Center” and locator are user-provided, not verified file metadata. A node locator does not prove a frame/page name or the number of screens.

## Access evidence and coverage

| Check | Observed result | Limit |
|---|---|---|
| Available callable tools searched for Figma capabilities | No Figma reader/metadata/screenshot/variables tool exposed | Does not imply the file or connector is absent |
| Plugin discovery for Figma | Exact Figma connector found, installed=true and status=ENABLED | Installed is not proof of callable tools, authenticated file access, Dev Mode access or file sharing |
| Web open supplied design URL | “URL ... is not accessible via this tool.” | Not an HTTP 403 determination or proof the user cannot open it |
| Web open design URL without query | Same inaccessible-via-tool result | No page, frame metadata or screenshot obtained |
| Workspace export search | No .fig, SVG, PNG, JPEG, WebP, PDF, ZIP or identifiable Figma document metadata export found outside excluded dependencies/credentials/backups | Search scoped to this workspace; not unrelated folders or remote accounts |

[Machine-readable access evidence](../testing/evidence/figma-reference-access.json). No plugin install/permission change, external file write, generic replacement design or generated assets were performed. Plugin discovery used the plugin-management skill; no new suggestion was made because Figma is already installed.

## Inventory status

| Category requested | Verified items | Coverage / missing evidence |
|---|---|---|
| Pages | 0 read; total UNKNOWN | Page list/document tree not obtained |
| Frames/screens | 0 read; total UNKNOWN | Frame names, IDs, hierarchy, dimensions and visibility unknown |
| Components/instances/variants | 0 read; total UNKNOWN | Component library and component-set properties unavailable |
| Prototype/user flows | 0 read; total UNKNOWN | Starting frames, interaction links, states and overlays unavailable |
| Login design | NOT VERIFIED | Cannot confirm a login frame exists or compare to Phase 3 |
| Responsive variants | NOT VERIFIED | No desktop/mobile/tablet frame evidence |
| Assets/fonts/icons/tokens | NOT VERIFIED | No exported vectors/images/fonts, styles, variables or licenses |

These zero counts measure **read coverage**, not an empty Figma file. No fictional login/dashboard/patient frames are entered as discovered screens. The [route mapping](screen-route-mapping.md) records actual existing implementation and explicit unknown Figma columns.

## Required handoff to unblock

Provide either a functioning read integration for this file or exported design artifacts:

1. Full page/frame list with node IDs, hierarchy, names and prototype flow links; identify the intended SITARA scope and design revision/date.
2. PNG/PDF exports of **all in-scope frames**, original dimensions and scale; include login if present, authenticated shell if present, mobile/tablet/desktop variants, overlays and loading/empty/error/disabled states that exist. If a state/frame does not exist, say so rather than inventing it.
3. Component/variant inventory and design styles/variables export (JSON/CSS or documented values), including aliases/modes, font families/weights/line height, colors/opacity, spacing, grid, breakpoints, radius, shadows and interaction states.
4. Original SVG/logo/icon and image exports plus permitted font/assets usage information. Use only fictional/redacted display content; no original patient data in exports.
5. Prototype interaction notes or recording with starting frames, destinations and business-neutral UI behavior. Screens are a visual reference, never clinical policy/FR authority.

Raster screenshots permit visual comparison but do not alone prove exact tokens, constraints or prototype links. Mark unsupported details unknown until metadata or explicit design approval is supplied. After recovery, every inventory row must cite node ID, source revision/export and image path/hash; do not claim full-file coverage until pagination/tree traversal is complete.

**Audit stopped at source access gate.** No frontend implementation or pixel-perfect claim; no screenshot comparison/visual regression baseline is possible yet. Patient matching/access/consent must still follow the independent [Phase 4B review gate](../reviews/phase-4b-decision-package.md).
