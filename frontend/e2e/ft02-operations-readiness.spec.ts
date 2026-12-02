import { expect, test } from '@playwright/test'
import { mkdirSync, readFileSync } from 'node:fs'

type Credential = { email: string; role: string; password: string }
type CredentialFile = { environment: string; accounts: Credential[] }
const credentialPath = process.env.SITARA_STAGING_CREDENTIALS_PATH
const credentialFile: CredentialFile | null = credentialPath
  ? JSON.parse(readFileSync(credentialPath, 'utf8')) as CredentialFile
  : null
const account = (role: string) => credentialFile?.accounts.find(item => item.role === role)

async function login(page: import('@playwright/test').Page, role: string) {
  const credentials = account(role)
  expect(credentials).toBeTruthy()
  await page.goto('/login')
  await page.getByLabel('Email').fill(credentials!.email)
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(credentials!.password)
  await page.getByRole('button', { name: 'Masuk' }).click()
}

test.describe('FT-02 operational readiness (read-only)', () => {
  test.skip(!credentialFile || credentialFile.environment !== 'staging', 'Private staging credentials are not configured.')

  test('Admin Klinik sees appointment and attendance blockers from the protected API', async ({ page }) => {
    await login(page, 'admin_klinik')
    await expect(page).toHaveURL(/\/admin\/clinic-dashboard$/)
    const responsePromise = page.waitForResponse(response => response.url().includes('/api/operations/readiness'))
    await page.goto('/admin/appointments')
    const response = await responsePromise
    expect(response.status()).toBe(200)
    await expect(page.getByRole('heading', { name: 'Janji & Kehadiran' })).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Belum tersedia untuk operasional' })).toBeVisible()
    await expect(page.getByText(/durasi, ketersediaan, dan aturan bentrok/i)).toBeVisible()
    await expect(page.getByRole('button', { name: /Buat janji|Simpan|Check-in/i })).toHaveCount(0)
    mkdirSync('../docs/testing/evidence/ft02', { recursive: true })
    await page.screenshot({ path: '../docs/testing/evidence/ft02/admin-appointments-blocked.png', fullPage: true })
    await page.getByRole('button', { name: 'Keluar' }).click()
    await expect(page).toHaveURL(/\/login$/)
  })

  test('Terapis sees schedule and service assignment blockers without patient records', async ({ page }) => {
    await login(page, 'terapis')
    await expect(page).toHaveURL(/\/terapis$/)
    await page.goto('/terapis/schedule')
    await expect(page.getByRole('heading', { name: 'Jadwal Saya' })).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Belum tersedia untuk operasional' })).toBeVisible()
    await page.goto('/terapis/services')
    await expect(page.getByRole('heading', { name: 'Layanan TKA' })).toBeVisible()
    await expect(page.getByText(/kelayakan layanan pasien/i)).toBeVisible()
    await expect(page.getByText(/Belum ada jadwal atau data pasien/)).toBeVisible()
    await page.getByRole('button', { name: 'Keluar' }).click()
    await expect(page).toHaveURL(/\/login$/)
  })

  test('Psikolog sees schedule and administrative case blockers', async ({ page }) => {
    await login(page, 'psikolog')
    await expect(page).toHaveURL(/\/psikolog$/)
    await page.goto('/psikolog/schedule')
    await expect(page.getByRole('heading', { name: 'Jadwal Saya' })).toBeVisible()
    await page.goto('/psikolog/cases')
    await expect(page.getByRole('heading', { name: 'Kasus' })).toBeVisible()
    await expect(page.getByText(/Pembaca audit, retensi, arsip/)).toBeVisible()
    await expect(page.getByText(/Belum ada jadwal atau data pasien/)).toBeVisible()
    await page.goto('/psikolog/cases/123')
    await expect(page.getByRole('heading', { name: 'Detail Kasus' })).toBeVisible()
    await expect(page.getByText(/Belum tersedia untuk operasional/)).toBeVisible()
    await page.getByRole('button', { name: 'Keluar' }).click()
    await expect(page).toHaveURL(/\/login$/)
  })
})
