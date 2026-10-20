// Real Laravel/Redis session E2E. No response mocks. Credentials arrive on stdin only.
const { chromium } = require(process.env.SITARA_PLAYWRIGHT || 'playwright')
const http = require('node:http')
const fs = require('node:fs')
const path = require('node:path')
const assert = require('node:assert/strict')
let browser, proxy, config, stage = 'initialization'
const results = [], requests = [], pageErrors = []
const wait = ms => new Promise(resolve => setTimeout(resolve, ms))
async function run() {
  config = JSON.parse(fs.readFileSync(0, 'utf8'))
  let stripLoginCsrf = false
  proxy = http.createServer((req, res) => {
    const auth = /^\/(api\/|sanctum\/csrf-cookie)/.test(req.url)
    const upstream = new URL(req.url, auth ? config.backend : config.frontend)
    const headers = { ...req.headers }
    if (stripLoginCsrf && req.url === '/api/auth/login') { delete headers['x-xsrf-token']; stripLoginCsrf = false }
    const outbound = http.request(upstream, { method: req.method, headers }, response => {
      res.writeHead(response.statusCode, response.headers); response.pipe(res)
    })
    outbound.on('error', () => { res.writeHead(502); res.end('Local test upstream unavailable') })
    req.pipe(outbound)
  })
  await new Promise(resolve => proxy.listen(0, '127.0.0.1', resolve))
  const base = `http://127.0.0.1:${proxy.address().port}`
  for (let i = 0; i < 30; i++) {
    try { if ((await fetch(config.backend + '/sanctum/csrf-cookie')).status === 204) break } catch {}
    await wait(200)
  }
  browser = await chromium.launch({ headless: true, executablePath: chromium.executablePath(), args: ['--no-sandbox'] })
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } })
  const page = await context.newPage()
  page.on('pageerror', error => pageErrors.push(error.name))
  page.on('response', response => {
    const endpoint = new URL(response.url()).pathname
    if (/^\/(api\/|sanctum\/csrf-cookie)/.test(endpoint)) requests.push({ endpoint, method: response.request().method(), status: response.status() })
  })
  const shot = name => page.screenshot({ path: path.join(config.evidence, name + '.png'), fullPage: true })
  const apiStatus = endpoint => page.evaluate(async endpoint => (await fetch(endpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })).status, endpoint)
  async function login(password) {
    await page.locator('#email').fill(config.email)
    await page.locator('#password').fill(password)
    const response = page.waitForResponse(r => new URL(r.url()).pathname === '/api/auth/login' && r.request().method() === 'POST')
    await page.getByRole('button', { name: 'Masuk', exact: true }).click()
    return response
  }
  stage = 'anonymous routes'
  await page.goto(base + '/preview/admin')
  await page.waitForURL(url => url.pathname === '/login' && url.searchParams.get('redirect') === '/preview/admin')
  assert.equal(await apiStatus('/api/auth/user'), 401)
  results.push('PASS anonymous protected preview redirected; real current-user 401')
  await page.goto(base + '/login')
  await shot('real-login-default')
  stage = 'invalid credentials'
  assert.equal((await login('synthetic-invalid-password')).status(), 422)
  await page.getByRole('alert').waitFor()
  assert.equal(await page.locator('#password').inputValue(), '')
  await shot('real-login-invalid')
  results.push('PASS real invalid credentials 422; generic UI error and password cleared')
  stage = 'CSRF rejection'
  stripLoginCsrf = true
  assert.equal((await login(config.password)).status(), 419)
  await page.getByRole('alert').waitFor()
  assert.equal(await page.locator('#password').inputValue(), '')
  assert.equal(await apiStatus('/api/auth/user'), 401)
  results.push('PASS real missing-CSRF 419 (proxy strips one request header); generic UI error; remains anonymous')
  stage = 'role selector tampering and login'
  assert.equal(await page.locator('.role-visual button:disabled').count(), 3)
  await page.locator('.role-visual button').first().evaluate(button => { button.disabled = false; button.click() })
  assert.equal(await apiStatus('/api/auth/user'), 401)
  const response = await login(config.password)
  assert.equal(response.status(), 200)
  assert.deepEqual(Object.keys(response.request().postDataJSON()).sort(), ['email', 'password'])
  await page.waitForURL(base + '/')
  assert.equal(await apiStatus('/api/security/audit'), 403)
  assert.deepEqual(await page.evaluate(() => Object.keys(localStorage)), [])
  results.push('PASS UI role tampering grants no session/permission; real login 200 sends email/password only; audit 403; localStorage empty')
  stage = 'session persistence'
  await page.reload()
  await page.getByRole('button', { name: 'Keluar' }).waitFor()
  assert.equal(await apiStatus('/api/auth/user'), 200)
  await shot('real-session-restored')
  results.push('PASS real session persists through full reload/current-user 200')
  stage = 'forged role payload'
  const forged = await page.evaluate(async credentials => {
    const token = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
    const response = await fetch('/api/auth/login', { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) }, body: JSON.stringify({ ...credentials, role: 'Admin', permissions: ['security.audit.read'] }) })
    const body = await response.json()
    return { status: response.status, userKeys: Object.keys(body.user).sort() }
  }, { email: config.email, password: config.password })
  assert.deepEqual(forged, { status: 200, userKeys: ['email', 'id'] })
  assert.equal(await apiStatus('/api/security/audit'), 403)
  results.push('PASS forged Admin/permission login fields do not grant existing audit permission (403)')
  stage = 'logout'
  const oldCookies = await context.cookies()
  const logout = page.waitForResponse(r => new URL(r.url()).pathname === '/api/auth/logout')
  await page.getByRole('button', { name: 'Keluar' }).click()
  assert.equal((await logout).status(), 204)
  await page.waitForURL(url => url.pathname === '/login')
  assert.equal(await apiStatus('/api/auth/user'), 401)
  const replay = await browser.newContext()
  await replay.addCookies(oldCookies)
  assert.equal((await replay.request.get(base + '/api/auth/user', { headers: { Accept: 'application/json' } })).status(), 401)
  await replay.close()
  results.push('PASS real logout 204; current-user and replay of revoked cookie both 401')
  stage = 'expiry login'
  assert.equal((await login(config.password)).status(), 200)
  await page.waitForURL(base + '/')
  const session = (await context.cookies()).find(cookie => cookie.name === 'sitara_f2_session')
  assert.ok(session && session.httpOnly)
  // Keep the browser cookie past its expiry to verify the server rejects idle state too.
  await context.addCookies([{ ...session, expires: Math.floor(Date.now() / 1000) + 600 }])
  stage = 'server idle expiry (isolated SESSION_LIFETIME=1)'
  console.log('Waiting 65s for isolated one-minute server session expiry; no auth requests during wait.')
  for (let i = 0; i < 13; i++) await wait(5000)
  assert.equal(await apiStatus('/api/auth/user'), 401)
  await page.reload()
  await page.waitForURL(url => url.pathname === '/login' && url.searchParams.has('redirect'))
  await shot('real-session-expired')
  results.push('PASS real server idle expiry after 65s despite extended browser cookie; reload fails closed to login')
  results.push('BLOCKED clinical unauthorized-workspace scenarios: canonical roles, endpoints and access mapping absent; audit 403 is technical authorization only')
  assert.deepEqual(pageErrors, [])
  fs.writeFileSync(path.join(config.evidence, 'real-auth-results.json'), JSON.stringify({ mode: 'real browser → loopback test proxy → isolated Laravel/PHP + PostgreSQL/Redis; no response mocks', sessionLifetimeMinutes: 1, developmentLifetimeChanged: false, results, requests, pageErrors }, null, 2) + '\n')
  console.log(results.join('\n'))
}
run().catch(error => {
  // Never serialize Playwright call logs, credentials, cookies, headers or storage state.
  console.error(`FAIL ${stage}: ${error.name}; no secret-bearing diagnostics emitted`)
  process.exitCode = 1
}).finally(async () => {
  if (browser) await browser.close()
  if (proxy) await new Promise(resolve => proxy.close(resolve))
})
