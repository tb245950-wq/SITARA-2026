# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: frontend/e2e/exploratory-uat-end-to-end.spec.ts >> SITARA isolated exploratory UAT >> therapist and psychologist UAT modules pass WCAG serious/critical and desktop/mobile layout checks
- Location: frontend/e2e/exploratory-uat-end-to-end.spec.ts:987:3

# Error details

```
Error: page.goto: Protocol error (Page.navigate): Cannot navigate to invalid URL
Call log:
  - navigating to "/login", waiting until "load"

```

# Test source

```ts
  1   | import { expect, test } from '@playwright/test'
  2   | import { readFileSync } from 'node:fs'
  3   | import { resolve } from 'node:path'
  4   | 
  5   | type Account = { email: string; role: string; password: string }
  6   | type Credentials = { environment: string; accounts: Account[] }
  7   | const credentialPath = process.env.SITARA_LOCAL_UAT_CREDENTIALS_PATH
  8   | const credentials: Credentials | null = credentialPath ? JSON.parse(readFileSync(credentialPath, 'utf8')) as Credentials : null
  9   | const account = (role: string) => credentials?.accounts.find(item => item.role === role)
  10  | const roleSessions = new Map<string, any[]>()
  11  | 
  12  | function uatDate(date: Date) {
  13  |   return `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`
  14  | }
  15  | 
  16  | async function findUnbookedWeekday(page: import('@playwright/test').Page, patientId: number,
  17  |   practitionerProfileId: number, start: Date): Promise<Date> {
  18  |   const candidate = new Date(start)
  19  |   const end = new Date(candidate)
  20  |   end.setDate(end.getDate()+365)
  21  |   const from = uatDate(candidate), to = uatDate(end)
  22  |   const [patientResponse, practitionerResponse] = await Promise.all([
  23  |     page.request.get(`/api/provisional-uat/operations/appointments?from=${from}&to=${to}&patient_id=${patientId}`),
  24  |     page.request.get(`/api/provisional-uat/operations/appointments?from=${from}&to=${to}&practitioner_profile_id=${practitionerProfileId}`),
  25  |   ])
  26  |   expect(patientResponse.ok(), `patient appointment lookup returned ${patientResponse.status()}`).toBeTruthy()
  27  |   expect(practitionerResponse.ok(), `practitioner appointment lookup returned ${practitionerResponse.status()}`).toBeTruthy()
  28  |   const patientAppointments = (await patientResponse.json()).data as Array<{status:string;starts_at:string}>
  29  |   const practitionerAppointments = (await practitionerResponse.json()).data as Array<{status:string;starts_at:string}>
  30  |   expect(Array.isArray(patientAppointments) && Array.isArray(practitionerAppointments), 'appointment lookup returns arrays').toBeTruthy()
  31  |   const bookedDates = new Set([...patientAppointments, ...practitionerAppointments]
  32  |     .filter(item => item.status === 'scheduled')
  33  |     .map(item => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(item.starts_at))))
  34  |   for (let attempt = 0; attempt < 366; attempt++, candidate.setDate(candidate.getDate()+1)) {
  35  |     if (candidate.getDay() !== 0 && candidate.getDay() !== 6 && !bookedDates.has(uatDate(candidate))) return new Date(candidate)
  36  |   }
  37  |   throw new Error('Could not find an unbooked weekday for the synthetic patient and practitioner.')
  38  | }
  39  | 
  40  | async function login(page: import('@playwright/test').Page, role: string) {
  41  |   const cached = roleSessions.get(role)
  42  |   if (cached) {
  43  |     await page.context().clearCookies()
  44  |     await page.context().addCookies(cached)
  45  |     await page.goto(role === 'terapis' ? '/terapis/schedule' : role === 'psikolog' ? '/psikolog' : '/admin')
  46  |     const cachedIdentity = await page.request.get('/api/auth/user', { headers: { Accept: 'application/json' } })
  47  |     const cachedUser = cachedIdentity.ok() ? (await cachedIdentity.json()).user as { email?: string } : null
  48  |     if (cachedUser?.email === account(role)?.email) return
  49  |     roleSessions.delete(role)
  50  |   }
  51  |   await page.context().clearCookies()
  52  |   const user = account(role)
  53  |   expect(user).toBeTruthy()
> 54  |   await page.goto('/login')
      |              ^ Error: page.goto: Protocol error (Page.navigate): Cannot navigate to invalid URL
  55  |   await page.getByLabel('Email').fill(user!.email)
  56  |   await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(user!.password)
  57  |   await page.getByRole('button', { name: 'Masuk' }).click()
  58  |   await page.waitForURL(/\/(admin|terapis|psikolog)(\/|$)/, { timeout: 10000 })
  59  |   const identityResponse = await page.request.get('/api/auth/user', { headers: { Accept: 'application/json' } })
  60  |   expect(identityResponse.ok(), 'login creates an authenticated API session').toBeTruthy()
  61  |   expect((await identityResponse.json()).user.email, `session belongs to ${role}`).toBe(user!.email)
  62  |   roleSessions.set(role, await page.context().cookies())
  63  | }
  64  | 
  65  | async function expectNoSeriousA11yViolations(page: import('@playwright/test').Page, label: string) {
  66  |   await page.addScriptTag({ path: resolve(process.cwd(), 'e2e/axe.min.js') })
  67  |   const violations = await page.evaluate(async () => {
  68  |     const report = await (window as any).axe.run(document, {
  69  |       runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] },
  70  |     })
  71  |     return report.violations
  72  |       .filter((violation: any) => violation.impact === 'critical' || violation.impact === 'serious')
  73  |       .map((violation: any) => ({
  74  |         id: violation.id,
  75  |         impact: violation.impact,
  76  |         nodes: violation.nodes.map((node: any) => ({ target: node.target, summary: node.failureSummary })),
  77  |       }))
  78  |   })
  79  |   expect(violations, label).toEqual([])
  80  | }
  81  | 
  82  | async function expectNoHorizontalOverflow(page: import('@playwright/test').Page, label: string) {
  83  |   expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), label).toBeTruthy()
  84  | }
  85  | 
  86  | async function scanResponsiveDialog(page: import('@playwright/test').Page, label: string) {
  87  |   for (const viewport of [
  88  |     { width: 1280, height: 900 },
  89  |     { width: 768, height: 900 },
  90  |     { width: 390, height: 844 },
  91  |     { width: 320, height: 740 },
  92  |   ]) {
  93  |     await page.setViewportSize(viewport)
  94  |     await expectNoHorizontalOverflow(page, `${label} must fit ${viewport.width}px`)
  95  |     await expectNoSeriousA11yViolations(page, `${label} at ${viewport.width}px`)
  96  |   }
  97  |   await page.setViewportSize({ width: 1280, height: 900 })
  98  | }
  99  | 
  100 | test.describe('SITARA isolated exploratory UAT', () => {
  101 |   test.skip(!credentials || credentials.environment !== 'local-uat', 'Use private local synthetic UAT credentials only.')
  102 |   test.beforeEach(async ({ page }) => {
  103 |     page.on('response', response => {
  104 |       if (response.status() === 429) console.error(`UAT E2E rate limited: ${response.request().method()} ${response.url()}`)
  105 |     })
  106 |   })
  107 | 
  108 |   test('admin can navigate operational lists beyond their first server page', async ({ page }) => {
  109 |     await login(page, 'admin_klinik')
  110 |     const paginatedPaths = [
  111 |       '/api/provisional-uat/practitioners',
  112 |       '/api/provisional-uat/packages',
  113 |       '/api/provisional-uat/invoices',
  114 |       '/api/provisional-uat/reminders',
  115 |     ]
  116 |     await page.route('**/api/provisional-uat/**', async route => {
  117 |       const url = new URL(route.request().url())
  118 |       if (!paginatedPaths.includes(url.pathname)) return route.continue()
  119 |       const currentPage = Number(url.searchParams.get('page') || '1')
  120 |       return route.fulfill({ json: { data: {
  121 |         data: [], current_page: currentPage, last_page: 2, total: 21, per_page: 20,
  122 |       } } })
  123 |     })
  124 |     await page.goto('/admin/exploratory-uat')
  125 |     await expect(page.getByRole('heading', { name: 'Exploratory UAT' })).toBeVisible()
  126 | 
  127 |     for (const item of [
  128 |       { tab: 'Praktisi', nav: 'Halaman praktisi' },
  129 |       { tab: 'Paket terapi', nav: 'Halaman paket terapi' },
  130 |       { tab: 'Pembayaran', nav: 'Halaman invoice' },
  131 |       { tab: 'Pengingat', nav: 'Halaman pengingat' },
  132 |     ]) {
  133 |       await page.getByRole('button', { name: item.tab, exact: true }).click()
  134 |       const pagination = page.getByRole('navigation', { name: item.nav })
  135 |       await expect(pagination).toContainText('Halaman 1 / 2')
  136 |       const next = pagination.getByRole('button', { name: 'Berikutnya' })
  137 |       await expect(next).toBeEnabled()
  138 |       await next.click()
  139 |       await expect(pagination).toContainText('Halaman 2 / 2')
  140 |       await expect(pagination.getByRole('button', { name: 'Berikutnya' })).toBeDisabled()
  141 |     }
  142 |   })
  143 | 
  144 |   test('child registration is reviewed into DEMO patient, then admin exercises operations', async ({ page }) => {
  145 |     test.setTimeout(90000)
  146 |     const stamp = Date.now()
  147 |     const name = `UAT Demo Child ${stamp}`
  148 |     await page.goto('/pendaftaran/anak')
  149 |     await page.getByLabel('Nama Lengkap Anak').fill(name)
  150 |     await page.getByRole('button', { name: 'Simpan draft' }).click()
  151 |     await expect(page.getByRole('status').filter({ hasText: 'Draft tersimpan di lab UAT ini' })).toBeVisible()
  152 |     await page.reload()
  153 |     await expect(page.getByRole('status').filter({ hasText: 'Draft UAT sebelumnya berhasil dipulihkan' })).toBeVisible()
  154 |     await expect(page.getByLabel('Nama Lengkap Anak')).toHaveValue(name)
```