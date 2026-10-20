// Real isolated Laravel/Redis + Vue. No response mocks and no secret-bearing artifacts.
const { chromium } = require(process.env.SITARA_PLAYWRIGHT || 'playwright')
const http = require('node:http'), fs = require('node:fs'), path = require('node:path')
const { execFileSync } = require('node:child_process')
const { randomBytes } = require('node:crypto')
const assert = require('node:assert/strict')
let browser, proxy, stage = 'setup'
const results = [], errors = []
async function main() {
  const cfg = JSON.parse(fs.readFileSync(0, 'utf8'))
  proxy = http.createServer((req, res) => {
    const target = new URL(req.url, /^\/(api\/|sanctum\/csrf-cookie)/.test(req.url) ? cfg.backend : cfg.frontend)
    const outbound = http.request(target, { method: req.method, headers: req.headers }, response => { res.writeHead(response.statusCode, response.headers); response.pipe(res) })
    outbound.on('error', () => { res.writeHead(502); res.end('Local test upstream unavailable') })
    req.pipe(outbound)
  })
  await new Promise(resolve => proxy.listen(0, '127.0.0.1', resolve))
  const base = `http://127.0.0.1:${proxy.address().port}`
  for (let i = 0; i < 40; i++) {
    try { if ((await fetch(base + '/login')).ok && (await fetch(base + '/sanctum/csrf-cookie')).status === 204) break } catch {}
    await new Promise(resolve => setTimeout(resolve, 200))
  }
  browser = await chromium.launch({ headless: true, executablePath: chromium.executablePath(), args: ['--no-sandbox'] })
  async function makePage() {
    const context = await browser.newContext({ viewport: { width: 1440, height: 900 } })
    const page = await context.newPage()
    page.on('pageerror', e => errors.push(e.name))
    return { context, page }
  }
  const visitor = await makePage()
  stage = 'guest help and role removal'
  await visitor.page.goto(base + '/login')
  await visitor.page.getByRole('heading', { name: 'Selamat Datang' }).waitFor()
  assert.equal(await visitor.page.locator('.role-visual').count(), 0)
  await visitor.page.screenshot({ path: path.join(cfg.evidence, 'login.png'), fullPage: true })
  await visitor.page.getByRole('link', { name: 'Hubungi dukungan', exact: true }).click()
  await visitor.page.getByRole('alert').filter({ hasText: 'tidak ada admin yang sedang online' }).waitFor()
  await visitor.page.screenshot({ path: path.join(cfg.evidence, 'support-offline.png'), fullPage: true })
  results.push('PASS role selector removed; real offline support alert matches requested text')
  const accounts = []
  const workspaces = ['admin', 'tka', 'psychologist']
  for (const [index, [email, password]] of Object.entries(cfg.credentials).entries()) {
    stage = 'login ' + workspaces[index]
    const client = await makePage()
    await client.page.goto(base + '/login')
    await client.page.locator('#email').fill(email)
    await client.page.locator('#password').fill(password)
    await client.page.getByRole('button', { name: 'Masuk', exact: true }).click()
    await client.page.waitForURL(base + '/preview/' + workspaces[index])
    assert.equal((await client.context.request.get(base + '/api/security/audit', { headers: { Accept: 'application/json' } })).status(), 403)
    accounts.push({ ...client, email, password })
  }
  results.push('PASS three real demo credentials land in server-selected previews, without audit permission')
  const [admin, therapist, psychologist] = accounts
  stage = 'chat permissions'
  assert.equal((await therapist.context.request.get(base + '/api/support/inbox', { headers: { Accept: 'application/json' } })).status(), 403)
  await admin.page.bringToFront()
  await admin.page.getByRole('link', { name: 'Dukungan staf' }).click()
  await admin.page.getByRole('heading', { name: 'Kotak Masuk Dukungan' }).waitFor()
  await visitor.page.getByRole('status').filter({ hasText: 'Admin sedang online' }).waitFor()
  await visitor.page.locator('#support-message').fill('Bantuan sintetis untuk akun demo <script>window.bad=true</script>')
  await visitor.page.getByRole('button', { name: 'Kirim pesan', exact: true }).click()
  await visitor.page.locator('.chat-messages li').waitFor()
  await admin.page.locator('.chat-messages li').waitFor()
  assert.equal(await admin.page.evaluate(() => window.bad), undefined)
  await admin.page.locator('#support-message').fill('Balasan admin sintetis diterima.')
  await admin.page.getByRole('button', { name: 'Kirim pesan', exact: true }).click()
  await visitor.page.getByText('Balasan admin sintetis diterima.', { exact: true }).waitFor()
  await visitor.page.screenshot({ path: path.join(cfg.evidence, 'support-chat.png'), fullPage: true })
  const stranger = await makePage()
  await stranger.page.goto(base + '/support')
  await stranger.page.getByText('Belum ada pesan.', { exact: true }).waitFor()
  assert.equal(await stranger.page.locator('.chat-messages li').count(), 0)
  results.push('PASS real heartbeat/chat/reply, escaped text, non-admin 403 and visitor conversation isolation')
  stage = 'forgot email and private simulated delivery'
  await visitor.page.goto(base + '/forgot-password')
  await visitor.page.locator('#staff-email').fill(therapist.email)
  const forgotResponse = visitor.page.waitForResponse(r => new URL(r.url()).pathname === '/api/auth/forgot-password')
  await visitor.page.getByRole('button', { name: 'Kirim tautan reset' }).click()
  const forgot = await forgotResponse
  assert.equal(forgot.status(), 202)
  assert.ok(!(await forgot.text()).includes('token'))
  await visitor.page.getByText(/Jika email staf terdaftar/).waitFor()
  await visitor.page.screenshot({ path: path.join(cfg.evidence, 'forgot-sent.png'), fullPage: true })
  const output = execFileSync('docker', ['compose', 'run', '--rm', '--no-deps', '-T', '-e', 'DB_DATABASE=' + cfg.database, '-e', 'DB_URL=', '-e', 'SITARA_LOCAL_DEMO=true', '-e', 'CACHE_PREFIX=' + cfg.database, '-e', 'REDIS_PREFIX=' + cfg.database, 'backend', 'php', 'artisan', 'demo:read-mail', therapist.email], { stdio: ['ignore', 'pipe', 'pipe'] })
  const mail = JSON.parse(output.toString())
  const fragment = new URL(mail.url).hash
  const link = Object.fromEntries(new URLSearchParams(fragment.slice(1)))
  assert.match(link.token, /^[a-f0-9]{64}$/)
  results.push('PASS generic forgot response; random private inbox link delivered only via CLI')
  stage = 'real reset and session revocation'
  await visitor.page.goto(base + '/reset-password' + fragment)
  await visitor.page.locator('#new-password').waitFor()
  assert.equal(new URL(visitor.page.url()).hash, '')
  await visitor.page.screenshot({ path: path.join(cfg.evidence, 'reset-form.png'), fullPage: true })
  const replacement = randomBytes(24).toString('base64url')
  await visitor.page.locator('#new-password').fill(replacement)
  await visitor.page.locator('#confirm-password').fill(replacement)
  await visitor.page.getByRole('button', { name: 'Simpan kata sandi' }).click()
  await visitor.page.getByText('Kata sandi berhasil diperbarui. Silakan masuk kembali.', { exact: true }).waitFor()
  assert.equal((await therapist.context.request.get(base + '/api/auth/user', { headers: { Accept: 'application/json' } })).status(), 401)
  assert.equal((await psychologist.context.request.get(base + '/api/auth/user', { headers: { Accept: 'application/json' } })).status(), 200)
  const replay = await visitor.page.evaluate(async body => {
    const token = document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11)
    return (await fetch('/api/auth/reset-password', { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) }, body: JSON.stringify(body) })).status
  }, { ...link, password: replacement, password_confirmation: replacement })
  assert.equal(replay, 422)
  await visitor.page.getByRole('link', { name: 'Masuk sekarang' }).click()
  await visitor.page.locator('#email').fill(therapist.email)
  await visitor.page.locator('#password').fill(therapist.password)
  await visitor.page.getByRole('button', { name: 'Masuk', exact: true }).click()
  await visitor.page.getByRole('alert').waitFor()
  await visitor.page.locator('#password').fill(replacement)
  await visitor.page.getByRole('button', { name: 'Masuk', exact: true }).click()
  await visitor.page.waitForURL(base + '/preview/tka')
  results.push('PASS reset success, token replay rejection, old session/password rejection, new password login and unaffected other account')
  stage = 'admin logout clears presence'
  await admin.page.goto(base + '/preview/admin')
  await admin.page.getByRole('button', { name: 'Keluar', exact: true }).click()
  await admin.page.waitForURL(url => url.pathname === '/login')
  await stranger.page.getByRole('alert').filter({ hasText: 'tidak ada admin yang sedang online' }).waitFor()
  results.push('PASS real admin logout removes online presence')
  stage = 'responsive helper pages'
  for (const width of [320, 375, 768, 1440]) {
    for (const route of ['/login', '/forgot-password', '/reset-password', '/support']) {
      await stranger.page.setViewportSize({ width, height: 900 })
      await stranger.page.goto(base + route)
      assert.ok(await stranger.page.evaluate(() => document.documentElement.scrollWidth <= innerWidth))
    }
  }
  results.push('PASS four auth/help pages at four viewport widths without page overflow')
  assert.deepEqual(errors, [])
  fs.writeFileSync(path.join(cfg.evidence, 'browser-results.json'), JSON.stringify({ mode: 'real isolated Vue/Laravel/PostgreSQL/Redis; no response mocks; secrets never saved', results, errors }, null, 2) + '\n')
  console.log(results.join('\n'))
}
main().catch(e => { console.error(`FAIL ${stage}: ${e.name}; private diagnostics suppressed`); process.exitCode = 1 }).finally(async () => {
  if (browser) await browser.close()
  if (proxy) await new Promise(resolve => proxy.close(resolve))
})
