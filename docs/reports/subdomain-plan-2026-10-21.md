# SITARA subdomain plan

Requested 2026-10-21. Feature-development TODOs are postponed until tomorrow. No DNS records have been created by this task: available access includes the running connector and its tunnel token, but no connected Cloudflare DNS/account management capability has been established.

| Hostname | Purpose | Readiness |
| --- | --- | --- |
| sitaradev.my.id | Existing application | Existing SITARA stack, host origin http://127.0.0.1:18080 |
| dev.sitaradev.my.id | Development application | May be an alias of the current development stack after adding the explicit frontend allowed hostname and reviewing session origins |
| staging.sitaradev.my.id | Pre-release acceptance environment | Needs a separate Compose project, database, Redis namespace, credentials/session settings and host port; must not silently share development data |
| api.sitaradev.my.id | API entry point | Requires API-only hostname routing and an environment choice; current verified endpoint is /api/health through the existing application |

Existing connector tunnel ID: 25008fe3-3ded-436f-852c-d79ee95bc639. A proxied CNAME for a hostname assigned to this tunnel would target 25008fe3-3ded-436f-852c-d79ee95bc639.cfargotunnel.com, with a matching published application route to the intended isolated origin. A DNS record alone does not create an environment or configure the application.

Preferred future separation: dev.sitaradev.my.id + api-dev.sitaradev.my.id for development; staging.sitaradev.my.id + api-staging.sitaradev.my.id for acceptance; app.sitaradev.my.id + api.sitaradev.my.id when a separately reviewed production environment exists. Keep current frontend same-origin /api calls until cross-origin session, CORS, CSRF and cookie topology are deliberately configured.

Optional later hostnames: docs.sitaradev.my.id for documentation; status.sitaradev.my.id for a deliberately public service-status page. Do not publish Docker administration or internal monitoring endpoints merely to fill these names.

No build, DNS mutation, tunnel restart, new environment or data migration was performed for this plan.

## Implementation completed on host

Following explicit user authorization, all five local origins are now running and checked. Final mapping and operations are in [the subdomain runbook](../../infrastructure/subdomains/README.md). Ports 18081–18085 were checked free before binding and are unique loopback bindings on the gateway. The original application continues on port 18080.

Staging has separate PostgreSQL/Redis containers, volumes, network, APP_KEY, DB secret, Redis prefixes and Secure host-only session cookie. Only framework/auth migrations were applied after confirming its public schema was empty. Three isolated jmc.id demo accounts were provisioned; no patient data was migrated. Dev aliases the existing development application; api is explicitly the development API origin. Docs serves curated documentation, while status performs live origin-health checks.

Verification: all 10 HTTP checks across the five origins passed with the intended Host header; all gateway/staging service healthchecks passed; Nginx syntax passed; volume inspection confirmed disjoint dev/staging database and Redis volumes. Real browser login/reload/logout passed for all three accounts in both dev and staging with host-only session cookies. The browser test used a transport proxy from intended HTTPS hostnames to local HTTP origins because public DNS routes are not yet configured; it is not proof of public Cloudflare availability. The initial login-check script did not recognize the existing hyphenated session-cookie name; the corrected script passed all six combinations. Sanitized results are in docs/testing/evidence/subdomains-2026-10-21/.

Monitoring now includes all five new origin ports. No authenticated Cloudflare DNS/route write capability was available, so creation of the five public hostname records/routes remains pending. Use the exact Service URLs from the runbook in the existing host-systemd SITARA connector. No shutdown or sleep action was performed.
