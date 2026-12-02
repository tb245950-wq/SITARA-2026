import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'

type CredentialFile = { environment: string; accounts: Array<{ email: string; role: string; password: string }> }
const credentialPath = process.env.SITARA_STAGING_CREDENTIALS_PATH
const credentialFile: CredentialFile | null = credentialPath
  ? JSON.parse(readFileSync(credentialPath, 'utf8')) as CredentialFile
  : null
const admin = credentialFile?.accounts.find(account => account.role === 'admin_klinik')

test('Admin Klinik creates a pending synthetic registration while RM remains gated', async ({ page }) => {
  test.skip(!admin || credentialFile?.environment !== 'staging', 'Private staging credentials are not configured.')
  await page.goto('/login')
  await page.getByLabel('Email').fill(admin!.email)
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(admin!.password)
  await page.getByRole('button', { name: 'Masuk' }).click()
  await expect(page).toHaveURL(/\/admin\/registrations$/)
  await expect(page.locator('.registration-list-item').first()).toBeVisible()

  await page.getByRole('button', { name: 'Pendaftaran baru' }).click()
  await page.getByLabel('Jenis formulir').selectOption('FORM-001')
  await expect(page.getByLabel('Nama Lengkap (ditulis jelas menggunakan huruf kapital)')).toBeVisible()
  await page.getByRole('button', { name: 'Batal' }).click()

  const priorSyntheticRegistration = page.locator('.registration-list-item').filter({ hasText: 'SITARA E2E Synthetic' }).first()
  if (await priorSyntheticRegistration.count()) {
    await priorSyntheticRegistration.click()
  } else {
    await page.getByRole('button', { name: 'Pendaftaran baru' }).click()
    await page.getByLabel('Jenis formulir').selectOption('FORM-002')
    await page.getByLabel('Nama', { exact: true }).fill(`SITARA E2E Synthetic ${Date.now()}`)
    await page.getByLabel('Jenis Kelamin', { exact: true }).selectOption('P')
    await page.getByRole('button', { name: 'Simpan sebagai pending' }).click()
    await expect(page.getByText('Pendaftaran tersimpan sebagai menunggu verifikasi. No. RM belum diterbitkan.')).toBeVisible()
  }

  await page.getByLabel('Nama', { exact: true }).fill(`SITARA E2E Synthetic Edited ${Date.now()}`)
  await page.getByRole('button', { name: 'Simpan perubahan' }).click()
  await expect(page.getByText('Perubahan data administratif tersimpan.')).toBeVisible()
  await expect(page.locator('.registration-detail').getByText('PENDING_VERIFICATION', { exact: true })).toBeVisible()
  await expect(page.getByText('No. RM belum diterbitkan.')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Konfirmasi pendaftaran' })).toBeDisabled()
  await expect(page.getByText('Format resmi No. RM belum disetujui dan dikonfigurasi.')).toBeVisible()

  const confirmationStatus = await page.evaluate(async () => {
    const cookie = await fetch('/sanctum/csrf-cookie', { credentials: 'same-origin' })
    if (!cookie.ok) return cookie.status
    const token = document.cookie.split('; ').find(value => value.startsWith('XSRF-TOKEN='))?.slice(11)
    const registrations = await fetch('/api/admin/patient-registrations?per_page=50&page=1', {
      credentials: 'same-origin', headers: { Accept: 'application/json' },
    })
    if (!token || !registrations.ok) return registrations.status
    const body = await registrations.json() as { data: Array<{ id: number; patient_name: string | null }> }
    const target = body.data.find(item => item.patient_name?.startsWith('SITARA E2E Synthetic'))
    if (!target) return 404
    const response = await fetch(`/api/admin/patient-registrations/${target.id}/confirm`, {
      method: 'POST', credentials: 'same-origin',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(token) },
      body: '{}',
    })
    return response.status
  })
  expect(confirmationStatus).toBe(503)
  await page.getByRole('button', { name: 'Keluar' }).click()
  await expect(page).toHaveURL(/\/login$/)
})
