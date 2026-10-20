# Figma screen inventory
Audit: 2026-10-20. This supersedes the earlier access-blocked audit. Figma MCP get_design_context returned code, hierarchy-linked node IDs and screenshots for all four supplied nodes. get_screenshot supplied export dimensions. Reference: https://www.figma.com/design/9W6mpPOw7FkKMU79zgVqHI/Jogja-Medical-Center

| Supplied screen | Node | Actual observed content | Natural frame / screenshot | Evidence |
|---|---|---|---|---|
| Login — Default | 1:124 | Selamat Datang, email/password, role visual, recovery/support copy, cropped JMC watermark | 1440×900 / 1024×640 | [login](../testing/evidence/frontend-figma/login.png) |
| Workspace Admin | 4:9 | Clinical Operations command, four statistics, capacity/flow charts, three data tables | 1588×1712 / 950×1024 | [admin](../testing/evidence/frontend-figma/admin.png) |
| Workspace Psikolog | 14:1975 | Ikhtisar Klinis, four statistics, assessment/report panels, schedule | 1588×1161 / 1024×749 | [psychologist](../testing/evidence/frontend-figma/psychologist.png) |
| Workspace TKA | 14:987 | Visible WORKSPACE TERAPIS / Hari Saya, statistics, schedule/priorities, clients | 1588×1161 / 1024×749 | [tka](../testing/evidence/frontend-figma/tka.png) |

The psychologist response contains a sidebar layer of height 1274, exceeding the 1161 frame; screenshot export follows the frame. Do not infer a responsive rule from that discrepancy.

## Repeated structure inspected
Context responses expose sidebar links, page headings/actions, statistic cards, section headers, report items, schedule cards and table rows. Login hierarchy additionally inspected via get_metadata: card 1:150 at (486,219), 468×513; heading 1:151; form 1:154; email 1:155; password 1:161; role visual 14:2842; primary 1:172; support 1:174. Responses identify these as frames/layers; published component sets, variants, variable aliases/modes and interactive prototype behavior were not verified. No claim of a complete file/library audit.

Role visual labels Admin/Terapis/Psikolog are confirmed visually only. Additional sidebar labels Dokumen Saya/Settings (clinical), Reminder/Dokumen/Rekap/Settings (admin) are present. They remain disabled in previews. Figma spelling “Dasboard” is normalized to “Dashboard”.

## Assets and coverage
49 original source assets downloaded: login 4, admin 12, psychologist 16, TKA 17. Files live in frontend/public/assets/jmc. [Byte/hash inventory](../testing/evidence/frontend-figma/assets.json). Original SVG bytes are preserved. Reference screenshots are documentation artifacts only, never runtime UI. Instrument Sans 400/500/600/700 is self-hosted separately from Google Fonts with OFL license.

No mobile frames, hover/focus/error/loading/empty variants, font licensing notes within Figma, or complete library inventory were returned. Responsive behavior and accessible states are engineering additions and require review. All application demo names are explicit “Contoh” identities; original Figma display names are not reused in runtime fixtures. Figma screenshots retain reference copy and do not establish clinical rules or source data provenance.
