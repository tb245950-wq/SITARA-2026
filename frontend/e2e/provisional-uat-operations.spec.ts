import { expect, test } from '@playwright/test'
import { mkdirSync, readFileSync } from 'node:fs'

type Account = { email: string; role: string; password: string }
type UatCredentials = { environment: string; accounts: Account[]; synthetic_fixture: { patientId: number; serviceId: number; profileId: number; assignmentId: number; attendanceAppointmentId: number } }
const credentialPath = process.env.SITARA_LOCAL_UAT_CREDENTIALS_PATH
const credentials: UatCredentials | null = credentialPath ? JSON.parse(readFileSync(credentialPath, 'utf8')) as UatCredentials : null
const account = (role: string) => credentials?.accounts.find(item => item.role === role)

async function login(page: import('@playwright/test').Page, role: string) {
  const user = account(role)
  expect(user).toBeTruthy()
  await page.goto('/login')
  await page.getByLabel('Email').fill(user!.email)
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(user!.password)
  await page.getByRole('button', { name: 'Masuk' }).click()
}

test.describe('Local provisional synthetic UAT: appointments and attendance', () => {
  test.skip(!credentials || credentials.environment !== 'local-uat', 'Private local synthetic UAT credentials are not configured.')

  test('Admin schedules; conflict is blocked; therapist records attendance', async ({ page }) => {
    const admin = account('admin_klinik')!
    const therapist = account('terapis')!
    await login(page, admin.role)
    await expect(page).toHaveURL(/\/admin\/clinic-dashboard$/)
    await page.goto('/admin/appointments')
    await expect(page.getByRole('heading', { name: 'Lab UAT janji & kehadiran' })).toBeVisible()

    const fixture = credentials!.synthetic_fixture
    const start = new Date(Date.now() + 14 * 24 * 60 * 60 * 1000)
    start.setHours(10, 0, 0, 0)
    const toLocalInput = (date: Date) => {
      const part = (value: number) => String(value).padStart(2, '0')
      return `${date.getFullYear()}-${part(date.getMonth() + 1)}-${part(date.getDate())}T${part(date.getHours())}:${part(date.getMinutes())}`
    }
    const fillBooking = async (date: Date) => {
      await page.getByLabel('Konteks pasien, layanan, dan praktisi sintetis').selectOption(String(fixture.assignmentId))
      await page.getByLabel('Waktu mulai').fill(toLocalInput(date))
      await page.getByLabel('Durasi (menit)').fill('45')
      await page.getByLabel('Buffer (menit)').fill('15')
      await page.getByRole('button', { name: 'Buat janji sintetis' }).click()
    }
    await fillBooking(start)
    await expect(page.getByRole('status').filter({ hasText: 'Janji sintetis berhasil dibuat' })).toBeVisible()
    await expect(page.getByRole('row').filter({ hasText: `SYN-PAT-${fixture.patientId}` }).last()).toBeVisible()

    const conflict = new Date(start.getTime() + 30 * 60 * 1000)
    await fillBooking(conflict)
    await expect(page.getByRole('alert').filter({ hasText: 'Janji tidak tersimpan' })).toBeVisible()
    mkdirSync('../docs/testing/evidence/provisional-uat', { recursive: true })
    await page.screenshot({ path: '../docs/testing/evidence/provisional-uat/admin-synthetic-schedule.png', fullPage: true })

    await page.getByRole('button', { name: 'Keluar' }).click()
    await expect(page).toHaveURL(/\/login$/)
    await login(page, therapist.role)
    await expect(page).toHaveURL(/\/terapis$/)
    await page.goto('/terapis/schedule')
    const attendanceRow = page.getByRole('row').filter({ hasText: `SYN-PAT-${fixture.patientId}` }).first()
    await expect(attendanceRow).toBeVisible()
    await attendanceRow.getByRole('combobox').selectOption('present')
    await attendanceRow.getByRole('button', { name: 'Simpan kehadiran' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Kehadiran SYN-PAT-' })).toBeVisible()
    await page.setViewportSize({ width: 390, height: 844 })
    await expect(page.getByRole('heading', { name: 'Lab UAT janji & kehadiran' })).toBeVisible()
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBeTruthy()
    await page.screenshot({ path: '../docs/testing/evidence/provisional-uat/therapist-mobile-schedule.png', fullPage: true })
  })
})
