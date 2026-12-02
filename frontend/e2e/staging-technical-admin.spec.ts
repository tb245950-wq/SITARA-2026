import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'

type Account = { email: string; role: string; password: string }
type CredentialFile = { environment: string; accounts: Account[] }
const credentialPath = process.env.SITARA_STAGING_CREDENTIALS_PATH
const credentials: CredentialFile | null = credentialPath
  ? JSON.parse(readFileSync(credentialPath, 'utf8')) as CredentialFile
  : null

test('existing technical administration stays separate from Admin Klinik', async ({ page }) => {
  test.setTimeout(180_000)
  test.skip(!credentials || credentials.environment !== 'staging', 'Private staging credentials are not configured.')
  const account = (role: string) => credentials!.accounts.find(item => item.role === role)!

  await page.waitForTimeout(61_000) // Clear the application's IP-based login throttle.
  await page.goto('/login')
  await page.getByLabel('Email').fill(account('system-administrator').email)
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(account('system-administrator').password)
  await page.getByRole('button', { name: 'Masuk' }).click()
  await expect(page.getByRole('link', { name: 'Dashboard Administrasi' })).toBeVisible()
  await page.goto('/admin/dashboard')
  await expect(page.getByRole('heading', { name: 'Dashboard Administrasi' })).toBeVisible()
  await page.goto('/admin/users')
  await expect(page.getByRole('heading', { name: 'Pengguna Internal' })).toBeVisible()
  await page.getByLabel('Pencarian').fill('staging.system-admin')
  await page.getByRole('button', { name: 'Cari' }).click()
  await expect(page.getByRole('cell', { name: account('system-administrator').email })).toBeVisible()
  await page.goto('/admin/roles')
  await expect(page.getByRole('heading', { name: 'Peran & Izin Teknis' })).toBeVisible()
  await expect(page.getByText('System Administrator', { exact: true })).toBeVisible()
  await page.goto('/admin/registrations')
  await expect(page).toHaveURL(/\/admin\/denied$/)
  await page.goto('/')
  await page.getByRole('button', { name: 'Keluar' }).click()

  await page.goto('/login')
  await page.getByLabel('Email').fill(account('admin').email)
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(account('admin').password)
  await page.getByRole('button', { name: 'Masuk' }).click()
  await page.getByRole('link', { name: 'Dashboard Administrasi' }).click()
  await expect(page.getByRole('heading', { name: 'Dashboard Administrasi' })).toBeVisible()
  await page.goto('/admin/services')
  await expect(page.getByRole('heading', { name: 'Katalog Layanan' })).toBeVisible()
  await page.goto('/admin/roles')
  await expect(page).toHaveURL(/\/admin\/denied$/)
  await page.goto('/admin/registrations')
  await expect(page).toHaveURL(/\/admin\/denied$/)
  const protectedApiStatus = await page.evaluate(async () => (await fetch('/api/admin/patient-registrations', {
    credentials: 'same-origin', headers: { Accept: 'application/json' },
  })).status)
  expect(protectedApiStatus).toBe(403)
  await page.goto('/')
  await page.getByRole('button', { name: 'Keluar' }).click()
  await expect(page).toHaveURL(/\/login$/)
})
