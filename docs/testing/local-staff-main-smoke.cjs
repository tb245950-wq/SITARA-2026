// Verify provisioned local credentials without emitting or persisting their values.
const fs = require('node:fs'), assert = require('node:assert/strict')
const { chromium } = require(process.env.SITARA_PLAYWRIGHT || 'playwright')
;(async () => {
  const text = fs.readFileSync('.local/demo-credentials.md', 'utf8')
  const entries = [...text.matchAll(/Email: ([^\n]+)\n\nKata sandi: `([^`]+)`/g)]
  assert.equal(entries.length, 3)
  const browser = await chromium.launch({ headless: true, executablePath: chromium.executablePath(), args: ['--no-sandbox'] })
  try {
    for (const [index, entry] of entries.entries()) {
      const context = await browser.newContext()
      const page = await context.newPage()
      await page.goto('http://127.0.0.1:18080/login')
      await page.locator('#email').fill(entry[1])
      await page.locator('#password').fill(entry[2])
      await page.getByRole('button', { name: 'Masuk', exact: true }).click()
      await page.waitForURL(`http://127.0.0.1:18080/preview/${['admin', 'tka', 'psychologist'][index]}`)
      await page.reload()
      await page.getByRole('button', { name: 'Keluar', exact: true }).click()
      await page.waitForURL(url => url.pathname === '/login')
      await context.close()
    }
    const page = await browser.newPage()
    await page.goto('http://127.0.0.1:18080/support')
    await page.getByRole('alert').filter({ hasText: 'tidak ada admin yang sedang online' }).waitFor()
    console.log('PASS three provisioned local identities: login, correct preview, session reload, logout; support offline after logout')
  } finally { await browser.close() }
})().catch(error => { console.error('FAIL local credential smoke:', error.name); process.exitCode = 1 })
