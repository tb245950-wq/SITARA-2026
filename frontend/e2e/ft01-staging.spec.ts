import { expect, test } from '@playwright/test'
import { mkdirSync, readFileSync } from 'node:fs'

type Credential = { email: string; role: string; password: string }
type CredentialFile = { environment: string; base_url: string; accounts: Credential[] }

const credentialPath = process.env.SITARA_STAGING_CREDENTIALS_PATH
const credentialFile: CredentialFile | null = credentialPath
  ? JSON.parse(readFileSync(credentialPath, 'utf8')) as CredentialFile
  : null
const accounts = ['admin_klinik', 'terapis', 'psikolog']
  .map(role => credentialFile?.accounts.find(account => account.role === role))
  .filter((account): account is Credential => Boolean(account))

test.describe('FT-01 read-only staging smoke', () => {
  test.skip(!credentialFile || credentialFile.environment !== 'staging', 'Staging credentials are not configured.')

  test('admin login, patient foundation, registration review, CSRF, responsive view, and logout', async ({ page, request }) => {
    const csrf = await request.get('/sanctum/csrf-cookie')
    expect(csrf.status()).toBe(204)

    const account = accounts.find(candidate => candidate.role === 'admin_klinik')
    expect(account).toBeTruthy()
    await page.goto('/login')
    await page.getByLabel('Email').fill(account!.email)
    await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(account!.password)
    await page.getByRole('button', { name: 'Masuk' }).click()
    await expect(page).toHaveURL(/\/admin\/clinic-dashboard$/)
    await expect(page.getByRole('heading', { name: 'Clinical Operations command' })).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Pengajuan 7 hari terakhir' })).toBeVisible()
    mkdirSync('../docs/testing/evidence/ft01', { recursive: true })
    await page.screenshot({ path: '../docs/testing/evidence/ft01/admin-dashboard-staging.png', fullPage: true })

    const registrations = page.waitForResponse(response => response.url().includes('/api/admin/patient-registrations?') && response.status() === 200)
    await page.goto('/admin/registrations')
    await registrations
    await expect(page.getByRole('heading', { name: 'Pendaftaran masuk' })).toBeVisible()
    await expect(page.getByRole('button', { name: 'Periksa' }).first()).toBeVisible()
    await page.getByRole('button', { name: 'Periksa' }).first().click()
    await expect(page.getByRole('heading', { name: 'Periksa pendaftaran' })).toBeVisible()
    await page.screenshot({ path: '../docs/testing/evidence/ft01/registration-detail-staging.png', fullPage: true })
    await page.getByRole('button', { name: 'Tutup' }).last().click()

    const patients = page.waitForResponse(response => response.url().includes('/api/admin/patients?') && response.status() === 200)
    await page.goto('/admin/patients')
    await patients
    await expect(page.getByRole('heading', { name: 'Daftar pasien' })).toBeVisible()
    await expect(page.getByText('Belum ada pasien pada pilihan ini.')).toBeVisible()
    await page.setViewportSize({ width: 390, height: 844 })
    await expect(page.getByRole('heading', { name: 'Daftar pasien' })).toBeVisible()
    await page.setViewportSize({ width: 1280, height: 900 })

    const protectedResult = await page.evaluate(async () => {
      const response = await fetch('/api/admin/patient-registrations?status=ALL&per_page=1&page=1', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      return response.status
    })
    expect(protectedResult).toBe(200)
    await page.getByRole('button', { name: 'Keluar' }).click()
    await expect(page).toHaveURL(/\/login$/)
  })

  for (const account of accounts.filter(candidate => candidate.role !== 'admin_klinik')) {
    test(`${account.role} login, navigation, and admin API denial`, async ({ page }) => {
      await page.goto('/login')
      await page.getByLabel('Email').fill(account.email)
      await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(account.password)
      await page.getByRole('button', { name: 'Masuk' }).click()
      const home = account.role === 'terapis' ? '/terapis' : '/psikolog'
      await expect(page).toHaveURL(new RegExp(`${home}$`))
      const denied = await page.evaluate(async () => {
        const response = await fetch('/api/admin/patient-registrations?status=ALL&per_page=1&page=1', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        return response.status
      })
      expect(denied).toBe(403)
      await page.goto(`${home}/forms`)
      await expect(page.locator('h1').first()).toBeVisible()
      await page.getByRole('button', { name: 'Keluar' }).click()
      await expect(page).toHaveURL(/\/login$/)
    })
  }
})
