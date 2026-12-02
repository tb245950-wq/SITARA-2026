import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'

type Credential = { email: string; role: string; password: string }
type CredentialFile = { environment: string; base_url: string; accounts: Credential[] }

const credentialPath = process.env.SITARA_STAGING_CREDENTIALS_PATH
const credentials: CredentialFile | null = credentialPath
  ? JSON.parse(readFileSync(credentialPath, 'utf8')) as CredentialFile
  : null
const priority = ['admin_klinik', 'terapis', 'psikolog']
const accounts = [...(credentials?.accounts ?? [])].sort((left, right) => {
  const leftPriority = priority.indexOf(left.role)
  const rightPriority = priority.indexOf(right.role)
  return (leftPriority === -1 ? priority.length : leftPriority) - (rightPriority === -1 ? priority.length : rightPriority)
})

test.describe('actual SITARA staging account access', () => {
  test.describe.configure({ timeout: 90_000 })
  test.skip(!credentials || credentials.environment !== 'staging', 'Private staging credentials are not configured.')

  for (const [index, account] of accounts.entries()) {
    test(`login, role boundary, and logout for ${account.role}`, async ({ page }) => {
      // The live login throttle is five attempts per minute. Batch below it.
      if (index === 0 || index === 4 || index === 8) await page.waitForTimeout(61_000)
      await page.goto('/login')
      await page.getByLabel('Email').fill(account.email)
      await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(account.password)
      await page.getByRole('button', { name: 'Masuk' }).click()

      if (account.role === 'admin_klinik') {
        await expect(page).toHaveURL(/\/admin\/registrations$/)
        await expect(page.getByRole('heading', { name: 'Pendaftaran Pasien' })).toBeVisible()
        await expect(page.getByRole('heading', { name: 'Menunggu verifikasi' })).toBeVisible()
        await expect(page.locator('.registration-list-item').first()).toBeVisible()
      } else if (account.role === 'terapis') {
        await expect(page).toHaveURL(/\/terapis$/)
        await page.goto('/terapis/forms')
        await expect(page.getByRole('heading', { name: 'Assessment Terapi Okupasi' })).toBeVisible()
        await page.goto('/terapis/forms/FORM-015/preview')
        await expect(page.getByText('Preview tidak tersedia')).toBeVisible()
      } else if (account.role === 'psikolog') {
        await expect(page).toHaveURL(/\/psikolog$/)
        await page.goto('/psikolog/forms')
        await expect(page.getByRole('heading', { name: 'Assessment Psikolog Anak' })).toBeVisible()
        await page.goto('/psikolog/forms/FORM-007/preview')
        await expect(page.getByText('Preview tidak tersedia')).toBeVisible()
      } else {
        await expect(page).toHaveURL(/\/$/)
        await expect(page.getByText(account.email, { exact: false })).toBeVisible()
      }

      const access = await page.evaluate(async () => {
        const response = await fetch('/api/admin/access', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        return { status: response.status, body: response.ok ? await response.json() : null }
      })
      expect(access.status).toBe(200)
      const permissions = (access.body?.permissions ?? []) as string[]
      if (account.role === 'admin_klinik') {
        expect(permissions).toContain('patients.registration.read')
      } else {
        expect(permissions).not.toContain('patients.registration.read')
      }

      const registrationApiStatus = await page.evaluate(async () => {
        const response = await fetch('/api/admin/patient-registrations', { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        return response.status
      })
      expect(registrationApiStatus).toBe(account.role === 'admin_klinik' ? 200 : 403)

      if (account.role !== 'admin_klinik') {
        await page.goto('/admin/registrations')
        await expect(page).toHaveURL(/\/admin\/denied$/)
      }

      await page.goto('/')
      await page.getByRole('button', { name: 'Keluar' }).click()
      await expect(page).toHaveURL(/\/login$/)

    })
  }
})
