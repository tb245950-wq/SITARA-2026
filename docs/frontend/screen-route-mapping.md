# Screen, route and permission mapping

Local staff-help follow-up (2026-10-20, after F2): login role buttons removed by explicit user request. New public pages /forgot-password, /reset-password and /support use [local demo recovery/support contracts](../security/local-staff-help.md). Three provisioned synthetic identities receive optional server demo_workspace metadata and default to their corresponding development previews; this does not add clinical permission mapping. The F1 mapping below remains historical for its original scope; disabled-recovery notes are superseded only by this gated local follow-up.
2026-10-20. Visual labels never grant permissions. Canonical requirements remain the local recovered [FR register](../requirements/verification-register.md), backed by Notion snapshots; no FR acceptance or canonical status is changed.

| Figma | Route | Implementation | Gate / data |
|---|---|---|---|
| 1:124 | /login | Login.vue + AuthLayout/FormField/AppButton | Existing session login; anonymous UI, authenticated users redirected by existing guard |
| No role-specific production mapping | / | Home.vue | Existing requiresAuth; technical session screen |
| 4:9 | /preview/admin | WorkspacePreview + shared shell | Development-only route + existing requiresAuth; synthetic config |
| 14:1975 | /preview/psychologist | Same shared shell | Development-only route + existing requiresAuth; synthetic config |
| 14:987 (visible Terapis) | /preview/tka | Same shared shell | Development-only route + existing requiresAuth; synthetic config |
| All other URLs | Existing catch-all to / | Existing router | Existing session guard still applies |

Preview routes and their lazy view import are conditional on import.meta.env.DEV; Vite production compilation removes them. The root's preview link is also development-only. Preview navigation does not choose an authenticated role; any authenticated development user may inspect the synthetic visual references. No clinical queries are issued.

Existing API contracts are unchanged:
- GET /sanctum/csrf-cookie, POST /api/auth/login with email/password only.
- GET /api/auth/user returns user id/email; POST /api/auth/logout.
- GET /api/security/audit remains guarded by the existing technical security.audit.read permission and is not integrated into these dashboards.

No server-authorized clinical workspace permission metadata exists in the current user response. Do not infer roles from email, ID, label, route, browser storage or login selection. Clinical role/object/field/action mapping remains blocked by the existing approval package, particularly O-PSY-04/O-CLN-03. No new permission strings or role mappings were invented.

## Navigation contract
Admin and clinical navigation labels are separate visual arrays in workspaces.ts. Only Dashboard's in-page anchor and preview-reference links work. All other menu items, search, notifications, assessment/session actions, recovery and row actions are disabled. There are no patient-facing routes, patient accounts, intake forms, clinical APIs or score calculations. No preview contains actual clinical data.

Phase 4C remains NO-GO; this frontend task does not resolve its approval groups.
