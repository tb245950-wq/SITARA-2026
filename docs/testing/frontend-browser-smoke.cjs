// Run with SITARA_PLAYWRIGHT pointing to an installed Playwright module.
// Uses a synthetic API fixture; real Sanctum HTTP coverage is recorded separately.
const { chromium } = require(process.env.SITARA_PLAYWRIGHT || 'playwright')
const assert = require('node:assert/strict')
const fs = require('node:fs')
const path = require('node:path')
const base = process.env.SITARA_BROWSER_URL || 'http://127.0.0.1:18080'
const evidence = process.env.SITARA_BROWSER_EVIDENCE || path.join(__dirname, 'evidence/frontend-figma')

;(async () => {
  fs.mkdirSync(evidence, { recursive: true })
  const browser = await chromium.launch({ headless: true, executablePath: chromium.executablePath(), args: ['--no-sandbox'] })
  const context = await browser.newContext({ viewport: { width: 1440, height: 900 } })
  let authenticated = false, loginMode = 'success', loginBody
  let releaseLogin
  const errors = [], results = [], assets = []
  const page = await context.newPage()
  page.on('pageerror', error => errors.push(error.message))
  page.on('response', response => {
    if (response.url().includes('/assets/') && response.status() >= 400) errors.push(`asset HTTP ${response.status()}`)
  })
  await context.route('**/api/**', async route => {
    const endpoint = new URL(route.request().url()).pathname
    const user = { id: 1, email: 'browser-demo@example.invalid' }
    if (endpoint === '/api/auth/user') return route.fulfill({ status: authenticated ? 200 : 401, json: authenticated ? { user } : {} })
    if (endpoint === '/api/auth/login') {
      loginBody = route.request().postDataJSON()
      if (loginMode === 'pending') await new Promise(resolve => { releaseLogin = resolve })
      if (loginMode === 'throttled') return route.fulfill({ status: 429, json: {} })
      authenticated = true
      return route.fulfill({ status: 200, json: { user } })
    }
    if (endpoint === '/api/auth/logout') { authenticated = false; return route.fulfill({ status: 204 }) }
    throw new Error(`Unexpected clinical API: ${endpoint}`)
  })
  await context.route('**/sanctum/csrf-cookie', route => route.fulfill({ status: 204 }))
  await page.goto(`${base}/preview/admin`)
  await page.waitForURL(url => url.pathname === '/login' && url.searchParams.has('redirect'))
  results.push('PASS anonymous development preview redirects to login')
  await page.goto(`${base}/login`)
  await page.getByRole('heading', { name: 'Selamat Datang' }).waitFor()
  await page.evaluate(() => document.fonts.ready)
  await page.screenshot({ path: path.join(evidence, 'login-desktop.png'), fullPage: true })
  assert.equal(await page.locator('.role-visual').count(), 0)
  assert.equal(await page.getByRole('link', { name: 'Lupa kata sandi?' }).getAttribute('href'), '/forgot-password')
  await page.keyboard.press('Tab')
  assert.equal(await page.locator('#email').evaluate(el => el === document.activeElement), true)
  await page.getByLabel('Email', { exact: true }).fill('browser-demo@example.invalid')
  await page.getByLabel('Kata Sandi', { exact: true }).fill('synthetic-browser-password')
  await page.getByRole('button', { name: 'Tampilkan kata sandi' }).click()
  assert.equal(await page.locator('#password').getAttribute('type'), 'text')
  await page.getByRole('button', { name: 'Sembunyikan kata sandi' }).click()
  assert.equal(await page.locator('#password').getAttribute('type'), 'password')
  loginMode = 'throttled'
  await page.getByRole('button', { name: 'Masuk', exact: true }).click()
  await page.getByRole('alert').filter({ hasText: 'Terlalu banyak' }).waitFor()
  assert.equal(await page.locator('#password').inputValue(), '')
  results.push('PASS password visibility, removed role selector, recovery link, keyboard label focus, throttle error and password clearing')
  await page.screenshot({ path: path.join(evidence, 'login-error.png'), fullPage: true })
  await page.locator('#password').fill('synthetic-browser-password')
  loginMode = 'pending'
  await page.getByRole('button', { name: 'Masuk', exact: true }).click()
  await page.getByRole('button', { name: 'Memproses…' }).waitFor()
  assert.equal(await page.locator('form').getAttribute('aria-busy'), 'true')
  assert.equal(await page.locator('#email').isDisabled(), true)
  await page.screenshot({ path: path.join(evidence, 'login-loading.png'), fullPage: true })
  while (!releaseLogin) await page.waitForTimeout(20)
  releaseLogin()
  await page.waitForURL(`${base}/`)
  assert.deepEqual(Object.keys(loginBody).sort(), ['email', 'password'])
  assert.deepEqual(await page.evaluate(() => Object.keys(localStorage)), [])
  results.push('PASS synthetic browser login/loading, email-password-only payload and empty localStorage')
  for (const [screen, route] of [['login', '/login'], ['admin', '/preview/admin'], ['psychologist', '/preview/psychologist'], ['tka', '/preview/tka']]) {
    for (const width of [320, 375, 768, 1024, 1440, 1588]) {
      authenticated = screen !== 'login'
      await page.setViewportSize({ width, height: screen === 'login' ? 900 : screen === 'admin' ? 1712 : 1161 })
      await page.goto(base + route)
      await page.locator(screen === 'login' ? '.auth-card' : '.statistics').waitFor()
      await page.evaluate(() => document.fonts.ready)
      const geometry = await page.evaluate(() => ({ scroll: document.documentElement.scrollWidth, viewport: innerWidth }))
      assert.ok(geometry.scroll <= geometry.viewport, `${screen} overflows at ${width}: ${JSON.stringify(geometry)}`)
      assert.equal(await page.evaluate(() => document.fonts.check('14px "Instrument Sans"')), true)
      if (screen === 'login' && width === 1440) {
        const card = await page.locator('.auth-card').boundingBox()
        assert.deepEqual(card, { x: 486, y: 256, width: 468, height: 439 })
        results.push('PASS compact login geometry after user-requested role removal at 1440×900')
      }
      const missing = await page.locator('img').evaluateAll(images => images.filter(img => !img.complete || img.naturalWidth === 0).map(img => img.getAttribute('src')))
      assert.deepEqual(missing, [])
      if (width === 375 || width === (screen === 'login' ? 1440 : 1588)) {
        if (process.env.SITARA_F2_GEOMETRY && width === 1588 && ['psychologist', 'tka'].includes(screen)) {
          assert.equal((await page.locator('.dashboard-columns > section').nth(1).boundingBox()).width, 334)
        }
        await page.screenshot({ path: path.join(evidence, `${screen}-${width}.png`), fullPage: true })
        assets.push({ screen, width, images: await page.locator('img').evaluateAll(images => images.map(img => { const rect = img.getBoundingClientRect(); return { src: img.getAttribute('src'), width: rect.width, height: rect.height, naturalWidth: img.naturalWidth, naturalHeight: img.naturalHeight } })) })
      }
      if (screen !== 'login') assert.equal(await page.locator('.preview-notice').count(), 1)
      results.push(`PASS ${screen} reflow and assets at ${width}px`)
    }
  }
  authenticated = true
  await page.goto(base + '/')
  await page.getByRole('button', { name: 'Keluar' }).click()
  await page.waitForURL('**/login')
  await page.goto(base + '/')
  await page.waitForURL(url => url.pathname === '/login' && url.searchParams.has('redirect'))
  results.push('PASS synthetic browser logout and protected-route redirect')
  assert.deepEqual(errors, [])
  fs.writeFileSync(path.join(evidence, 'browser-results.json'), JSON.stringify({ fixture: 'synthetic API; no real clinical data; not live backend E2E', results, errors, assets }, null, 2) + '\n')
  console.log(results.join('\n'))
  await browser.close()
})().catch(error => { console.error(error); process.exit(1) })
