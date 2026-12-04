import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { resolve } from 'node:path'

type Account = { email: string; role: string; password: string }
type Credentials = { environment: string; accounts: Account[] }
const credentialPath = process.env.SITARA_LOCAL_UAT_CREDENTIALS_PATH
const credentials: Credentials | null = credentialPath ? JSON.parse(readFileSync(credentialPath, 'utf8')) as Credentials : null
const account = (role: string) => credentials?.accounts.find(item => item.role === role)
const roleSessions = new Map<string, any[]>()

function uatDate(date: Date) {
  return `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`
}

async function findUnbookedWeekday(page: import('@playwright/test').Page, patientId: number,
  practitionerProfileId: number, start: Date): Promise<Date> {
  const candidate = new Date(start)
  const end = new Date(candidate)
  end.setDate(end.getDate()+365)
  const from = uatDate(candidate), to = uatDate(end)
  const [patientResponse, practitionerResponse] = await Promise.all([
    page.request.get(`/api/provisional-uat/operations/appointments?from=${from}&to=${to}&patient_id=${patientId}`),
    page.request.get(`/api/provisional-uat/operations/appointments?from=${from}&to=${to}&practitioner_profile_id=${practitionerProfileId}`),
  ])
  expect(patientResponse.ok(), `patient appointment lookup returned ${patientResponse.status()}`).toBeTruthy()
  expect(practitionerResponse.ok(), `practitioner appointment lookup returned ${practitionerResponse.status()}`).toBeTruthy()
  const patientAppointments = (await patientResponse.json()).data as Array<{status:string;starts_at:string}>
  const practitionerAppointments = (await practitionerResponse.json()).data as Array<{status:string;starts_at:string}>
  expect(Array.isArray(patientAppointments) && Array.isArray(practitionerAppointments), 'appointment lookup returns arrays').toBeTruthy()
  const bookedDates = new Set([...patientAppointments, ...practitionerAppointments]
    .filter(item => item.status === 'scheduled')
    .map(item => new Intl.DateTimeFormat('en-CA', { timeZone: 'Asia/Jakarta', year: 'numeric', month: '2-digit', day: '2-digit' }).format(new Date(item.starts_at))))
  for (let attempt = 0; attempt < 366; attempt++, candidate.setDate(candidate.getDate()+1)) {
    if (candidate.getDay() !== 0 && candidate.getDay() !== 6 && !bookedDates.has(uatDate(candidate))) return new Date(candidate)
  }
  throw new Error('Could not find an unbooked weekday for the synthetic patient and practitioner.')
}

async function login(page: import('@playwright/test').Page, role: string) {
  const cached = roleSessions.get(role)
  if (cached) {
    await page.context().clearCookies()
    await page.context().addCookies(cached)
    await page.goto(role === 'terapis' ? '/terapis/schedule' : role === 'psikolog' ? '/psikolog' : '/admin')
    const cachedIdentity = await page.request.get('/api/auth/user', { headers: { Accept: 'application/json' } })
    const cachedUser = cachedIdentity.ok() ? (await cachedIdentity.json()).user as { email?: string } : null
    if (cachedUser?.email === account(role)?.email) return
    roleSessions.delete(role)
  }
  await page.context().clearCookies()
  const user = account(role)
  expect(user).toBeTruthy()
  await page.goto('/login')
  await page.getByLabel('Email').fill(user!.email)
  await page.getByRole('textbox', { name: 'Kata Sandi' }).fill(user!.password)
  await page.getByRole('button', { name: 'Masuk' }).click()
  await page.waitForURL(/\/(admin|terapis|psikolog)(\/|$)/, { timeout: 10000 })
  const identityResponse = await page.request.get('/api/auth/user', { headers: { Accept: 'application/json' } })
  expect(identityResponse.ok(), 'login creates an authenticated API session').toBeTruthy()
  expect((await identityResponse.json()).user.email, `session belongs to ${role}`).toBe(user!.email)
  roleSessions.set(role, await page.context().cookies())
}

async function expectNoSeriousA11yViolations(page: import('@playwright/test').Page, label: string) {
  await page.addScriptTag({ path: resolve(process.cwd(), 'e2e/axe.min.js') })
  const violations = await page.evaluate(async () => {
    const report = await (window as any).axe.run(document, {
      runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] },
    })
    return report.violations
      .filter((violation: any) => violation.impact === 'critical' || violation.impact === 'serious')
      .map((violation: any) => ({
        id: violation.id,
        impact: violation.impact,
        nodes: violation.nodes.map((node: any) => ({ target: node.target, summary: node.failureSummary })),
      }))
  })
  expect(violations, label).toEqual([])
}

async function expectNoHorizontalOverflow(page: import('@playwright/test').Page, label: string) {
  expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth), label).toBeTruthy()
}

async function scanResponsiveDialog(page: import('@playwright/test').Page, label: string) {
  for (const viewport of [
    { width: 1280, height: 900 },
    { width: 768, height: 900 },
    { width: 390, height: 844 },
    { width: 320, height: 740 },
  ]) {
    await page.setViewportSize(viewport)
    await expectNoHorizontalOverflow(page, `${label} must fit ${viewport.width}px`)
    await expectNoSeriousA11yViolations(page, `${label} at ${viewport.width}px`)
  }
  await page.setViewportSize({ width: 1280, height: 900 })
}

test.describe('SITARA isolated exploratory UAT', () => {
  test.skip(!credentials || credentials.environment !== 'local-uat', 'Use private local synthetic UAT credentials only.')
  test.beforeEach(async ({ page }) => {
    page.on('response', response => {
      if (response.status() === 429) console.error(`UAT E2E rate limited: ${response.request().method()} ${response.url()}`)
    })
  })

  test('admin can navigate operational lists beyond their first server page', async ({ page }) => {
    await login(page, 'admin_klinik')
    const paginatedPaths = [
      '/api/provisional-uat/practitioners',
      '/api/provisional-uat/packages',
      '/api/provisional-uat/invoices',
      '/api/provisional-uat/reminders',
    ]
    await page.route('**/api/provisional-uat/**', async route => {
      const url = new URL(route.request().url())
      if (!paginatedPaths.includes(url.pathname)) return route.continue()
      const currentPage = Number(url.searchParams.get('page') || '1')
      return route.fulfill({ json: { data: {
        data: [], current_page: currentPage, last_page: 2, total: 21, per_page: 20,
      } } })
    })
    await page.goto('/admin/exploratory-uat')
    await expect(page.getByRole('heading', { name: 'Exploratory UAT' })).toBeVisible()

    for (const item of [
      { tab: 'Praktisi', nav: 'Halaman praktisi' },
      { tab: 'Paket terapi', nav: 'Halaman paket terapi' },
      { tab: 'Pembayaran', nav: 'Halaman invoice' },
      { tab: 'Pengingat', nav: 'Halaman pengingat' },
    ]) {
      await page.getByRole('button', { name: item.tab, exact: true }).click()
      const pagination = page.getByRole('navigation', { name: item.nav })
      await expect(pagination).toContainText('Halaman 1 / 2')
      const next = pagination.getByRole('button', { name: 'Berikutnya' })
      await expect(next).toBeEnabled()
      await next.click()
      await expect(pagination).toContainText('Halaman 2 / 2')
      await expect(pagination.getByRole('button', { name: 'Berikutnya' })).toBeDisabled()
    }
  })

  test('child registration is reviewed into DEMO patient, then admin exercises operations', async ({ page }) => {
    test.setTimeout(90000)
    const stamp = Date.now()
    const name = `UAT Demo Child ${stamp}`
    await page.goto('/pendaftaran/anak')
    await page.getByLabel('Nama Lengkap Anak').fill(name)
    await page.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft tersimpan di lab UAT ini' })).toBeVisible()
    await page.reload()
    await expect(page.getByRole('status').filter({ hasText: 'Draft UAT sebelumnya berhasil dipulihkan' })).toBeVisible()
    await expect(page.getByLabel('Nama Lengkap Anak')).toHaveValue(name)
    await page.getByLabel('Tempat Lahir').fill('Kota Sintetis')
    await page.getByLabel('Tanggal Lahir').fill('2019-04-05')
    await page.getByLabel('Jenis Kelamin').selectOption('P')
    await page.getByLabel('Alamat Tempat Tinggal Saat Ini').fill('Alamat UAT sintetis')
    await page.getByRole('button', { name: 'Lanjut' }).click()
    await page.getByLabel('Nama Orang Tua / Wali').fill('Wali Sintetis UAT')
    await page.getByLabel('Hubungan dengan Anak').fill('Orang tua')
    await page.getByLabel('Nomor HP / WhatsApp').fill('+6281200000199')
    await page.getByLabel(/bersedia menerima notifikasi/).check()
    await page.getByRole('button', { name: 'Lanjut' }).click()
    await page.getByLabel('Keluhan atau Kebutuhan Utama').fill('Kesulitan aktivitas harian sintetis untuk UAT.')
    await page.getByRole('group', { name: /Apakah anak pernah menjalani terapi/ }).getByLabel('Belum pernah').check()
    await page.getByLabel('Layanan yang Ingin Dituju').selectOption({ label: 'Klinik Tumbuh Kembang & Terapi Wicara Anak' })
    await page.getByRole('button', { name: 'Lanjut ke Periksa & Review' }).click()
    await page.getByLabel(/menyatakan bahwa data/).check()
    await page.getByRole('button', { name: 'Kirim pengajuan' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'sudah diterima untuk pemeriksaan Admin UAT' })).toBeVisible()

    await login(page, 'admin_klinik')
    await page.goto('/admin/registrations')
    await page.getByRole('searchbox').fill(name)
    await page.getByRole('button', { name: /Cari/ }).click()
    const registration = page.getByRole('row').filter({ hasText: name })
    await expect(registration).toBeVisible()
    const registrationDetailResponse = page.waitForResponse(response => /\/api\/admin\/patient-registrations\/\d+$/.test(new URL(response.url()).pathname) && response.request().method() === 'GET')
    await registration.getByRole('button', { name: 'Periksa' }).click()
    expect((await registrationDetailResponse).status(), 'registration detail endpoint returns successfully').toBe(200)
    const registrationDialog = page.getByRole('dialog', { name: 'Periksa pendaftaran' })
    await expect(registrationDialog).toHaveAttribute('aria-modal', 'true')
    await expect(registrationDialog.getByLabel('Tutup')).toBeFocused()
    await scanResponsiveDialog(page, 'Registration review drawer')
    await page.keyboard.press('Shift+Tab')
    await expect(registrationDialog.getByRole('button', { name: 'Buat pasien DEMO' })).toBeFocused()
    await page.keyboard.press('Tab')
    await expect(registrationDialog.getByLabel('Tutup')).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(registrationDialog).toHaveCount(0)
    await expect(registration.getByRole('button', { name: 'Periksa' })).toBeFocused()
    const reopenedDetailResponse = page.waitForResponse(response => /\/api\/admin\/patient-registrations\/\d+$/.test(new URL(response.url()).pathname) && response.request().method() === 'GET')
    await registration.getByRole('button', { name: 'Periksa' }).click()
    expect((await reopenedDetailResponse).status()).toBe(200)
    await page.getByRole('button', { name: 'Buat pasien DEMO' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'berhasil dibuat tanpa No. RM resmi' })).toBeVisible()

    await page.goto('/admin/registrations')
    const openIntakeButton = page.getByRole('button', { name: /Input pendaftaran/ })
    await openIntakeButton.click()
    const intakeDialog = page.getByRole('dialog', { name: 'Input pendaftaran' })
    await expect(intakeDialog).toHaveAttribute('aria-modal', 'true')
    await expect(intakeDialog.getByRole('button', { name: 'Tutup' })).toBeFocused()
    await scanResponsiveDialog(page, 'Registration intake dialog')
    await page.keyboard.press('Shift+Tab')
    await expect(intakeDialog.getByRole('button', { name: 'Simpan pendaftaran', exact: true })).toBeFocused()
    await page.keyboard.press('Tab')
    await expect(intakeDialog.getByRole('button', { name: 'Tutup' })).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(intakeDialog).toHaveCount(0)
    await expect(openIntakeButton).toBeFocused()
    await openIntakeButton.click()
    await expect(intakeDialog).toBeVisible()
    await intakeDialog.getByLabel('Nama lengkap', { exact: true }).fill(name)
    await page.getByLabel('Jenis Kelamin').selectOption('P')
    await page.getByLabel('Tempat dan Tanggal Lahir').fill('Kota Sintetis, 2019-04-05')
    await page.getByLabel('Nama lengkap & Pihak terdekat').fill('Wali Sintetis UAT')
    await page.getByLabel('Nomor Telp/HP Pihak terdekat').fill('+6281200000198')
    await page.getByRole('button', { name: 'Simpan pendaftaran', exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Periksa pendaftaran' })).toBeVisible()
    await page.goto('/admin/registrations')
    await page.getByRole('searchbox').fill(name)
    await page.getByRole('button', { name: /Cari/ }).click()
    const duplicateRegistration = page.getByRole('row').filter({ hasText: name }).filter({ hasText: 'Perlu diperiksa' })
    await expect(duplicateRegistration).toBeVisible()
    const duplicateDetailTrigger = duplicateRegistration.getByRole('button', { name: 'Periksa' })
    await duplicateDetailTrigger.click()
    await page.getByRole('button', { name: 'Cari pasien yang sudah terdaftar' }).click()
    const candidateTrigger = page.locator('.candidate-list').getByRole('button', { name: 'Bandingkan', exact: true }).first()
    await candidateTrigger.click()
    const comparisonDialog = page.getByRole('dialog', { name: 'Bandingkan kandidat pasien' })
    await expect(comparisonDialog).toHaveAttribute('aria-modal', 'true')
    await expect(comparisonDialog.getByLabel('Tutup')).toBeFocused()
    await scanResponsiveDialog(page, 'Synthetic patient comparison dialog')
    await page.keyboard.press('Escape')
    await expect(comparisonDialog).toHaveCount(0)
    await expect(candidateTrigger).toBeFocused()
    await candidateTrigger.click()
    await expect(comparisonDialog).toBeVisible()
    await expect(page.getByText('DEMO-UAT-', { exact: false }).last()).toBeVisible()
    await page.getByLabel(/Saya sudah mencocokkan identitas/).check()
    const associationResponse = page.waitForResponse(response => response.url().endsWith('/associate') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Gunakan pasien DEMO ini' }).click()
    expect((await associationResponse).status()).toBe(200)
    await expect(page.getByRole('status').filter({ hasText: 'profil pasien tidak digabung atau diubah' })).toBeVisible()
    await page.getByRole('button', { name: 'Tutup' }).last().click()
    await expect(page.getByRole('dialog', { name: 'Periksa pendaftaran' })).toHaveCount(0)

    await page.goto('/admin/exploratory-uat')
    await expect(page.getByRole('heading', { name: 'Exploratory UAT' })).toBeVisible()
    await page.getByRole('button', { name: 'Pasien & penugasan' }).click()
    await page.getByLabel('Cari pasien DEMO').fill(name)
    const patientSearchResponse = page.waitForResponse(response => response.url().includes('/api/provisional-uat/patients?')
      && new URL(response.url()).searchParams.get('q') === name)
    await page.getByRole('button', { name: 'Cari', exact: true }).click()
    const patientSearchResult = await (await patientSearchResponse).json()
    expect(patientSearchResult.data.data.map((patient: {full_name:string}) => patient.full_name), 'server-side patient search returns the newly confirmed synthetic patient').toContain(name)
    const registeredPatient = page.getByRole('row').filter({ hasText: name })
    await expect(registeredPatient).toBeVisible()
    await registeredPatient.getByRole('button', { name: 'Buka detail' }).click()
    await expect(page.getByRole('heading', { name: new RegExp(name) })).toBeVisible()
    await page.getByLabel('Telepon kontak utama').fill('+6281200000200')
    await page.getByLabel('Nama wali utama').fill('Wali hasil koreksi sintetis')
    await page.getByLabel('Hubungan').selectOption('mother')
    await page.getByLabel('Telepon wali utama').fill('+6281200000201')
    const contactUpdateResponse = page.waitForResponse(response => response.url().endsWith(`/api/provisional-uat/patients/${patientSearchResult.data.data[0].id}/contacts`)
      && response.request().method() === 'PUT')
    await page.getByRole('button', { name: 'Simpan kontak DEMO' }).click()
    expect((await contactUpdateResponse).status()).toBe(200)
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    await expect(page.locator('.detail')).toContainText('Wali hasil koreksi sintetis')
    const enrollmentForm = page.getByRole('button', { name: 'Daftarkan layanan sintetis' }).locator('xpath=..')
    await enrollmentForm.getByLabel('Layanan').selectOption({ label: 'Synthetic UAT Occupational Therapy' })
    await page.getByRole('button', { name: 'Daftarkan layanan sintetis' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    const qualifiedPractitioner = page.getByLabel('Praktisi ber-kualifikasi DEMO')
    expect(await qualifiedPractitioner.locator('option').count()).toBeGreaterThan(1)
    await page.getByRole('button', { name: 'Tugaskan praktisi' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    const previousPractitionerId = await qualifiedPractitioner.inputValue()
    const previousPractitionerName = (await qualifiedPractitioner.locator(`option[value="${previousPractitionerId}"]`).textContent())?.split(' · ')[0]
    const qualifiedIds = await qualifiedPractitioner.locator('option').evaluateAll(options => options.map(option => (option as HTMLOptionElement).value).filter(Boolean))
    const nextPractitionerId = qualifiedIds.find(id => id !== previousPractitionerId)
    expect(nextPractitionerId, 'a second active synthetic practitioner is qualified for this service').toBeTruthy()
    const previousAssignment = page.locator('.detail ul li').filter({ hasText: previousPractitionerName! })
    await page.getByLabel('Alasan pencabutan / transfer').fill('Transfer penugasan sintetis untuk validasi UAT')
    const revokeAssignmentResponse = page.waitForResponse(response => /\/api\/provisional-uat\/assignments\/\d+\/revoke$/.test(response.url()) && response.request().method() === 'POST')
    await previousAssignment.getByRole('button', { name: 'Cabut penugasan' }).click()
    expect((await revokeAssignmentResponse).status()).toBe(200)
    await expect(previousAssignment).toContainText('revoked')
    await qualifiedPractitioner.selectOption(nextPractitionerId!)
    const replacementPractitionerName = (await qualifiedPractitioner.locator(`option[value="${nextPractitionerId}"]`).textContent())?.split(' · ')[0]
    await page.getByRole('button', { name: 'Tugaskan praktisi' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    await expect(page.locator('.detail ul li').filter({ hasText: replacementPractitionerName! }).filter({ hasText: 'active' })).toBeVisible()
    await expect(page.locator('.assignment-history')).toContainText('assigned')
    await expect(page.locator('.assignment-history')).toContainText('revoked')
    await expect(page.locator('.assignment-history')).toContainText('Transfer penugasan sintetis untuk validasi UAT')
    await page.getByRole('button', { name: 'Pembayaran' }).click()
    await page.getByLabel('Nominal (IDR)').fill('200')
    const invoiceResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/invoices') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Buat invoice simulasi' }).click()
    const invoice = (await (await invoiceResponse).json()).data as {invoice_code:string}
    const invoiceRow = page.getByRole('row').filter({ hasText: invoice.invoice_code }).last()
    await expect(invoiceRow).toBeVisible()
    await page.getByLabel('Nominal catatan pembayaran simulasi (IDR)').fill('75')
    await invoiceRow.getByRole('button', { name: 'Catat pembayaran simulasi' }).click()
    await expect(invoiceRow).toContainText('pending_verification')
    await invoiceRow.getByRole('button', { name: 'Verifikasi simulasi' }).click()
    await expect(invoiceRow).toContainText('verified')
    const reconciliationRow = page.getByRole('row').filter({ hasText: invoice.invoice_code }).first()
    await expect(page.getByRole('heading', { name: 'Rekonsiliasi pembayaran sintetis' })).toBeVisible()
    await expect(reconciliationRow).toContainText('partial')
    await invoiceRow.getByRole('button', { name: 'Reversal simulasi' }).click()
    await expect(invoiceRow).toContainText('reversed')
    await expect(reconciliationRow).toContainText('unpaid')
    await page.getByRole('button', { name: 'Import sintetis' }).click()
    await expect(page.getByRole('heading', { name: 'Import CSV sintetis' })).toBeVisible()
    const importName = `Imported UAT ${stamp}`
    const importFilename = `uat-import-alias-${stamp}.csv`
    await page.getByLabel('Pilih CSV sintetis').setInputFiles({ name: importFilename, mimeType: 'text/csv', buffer: Buffer.from(`Nama Pasien,Tanggal Lahir,Gender,Kontak,Catatan\r\n${importName},2019-03-02,female,+6281200000188,"baris satu\r\nbaris ""dua"""\r\n`) })
    await expect(page.getByText('1 baris dibaca')).toBeVisible()
    await page.getByLabel('Kolom nama pasien').selectOption('Nama Pasien')
    await page.getByLabel('Kolom tanggal lahir').selectOption('Tanggal Lahir')
    await page.getByLabel('Kolom jenis kelamin').selectOption('Gender')
    await page.getByLabel('Kolom nomor kontak').selectOption('Kontak')
    await page.getByRole('button', { name: 'Validasi dry-run' }).click()
    const batch = page.getByRole('row').filter({ hasText: importFilename })
    await expect(batch).toContainText('1')
    await batch.getByRole('button', { name: 'Rincian' }).click()
    await expect(page.getByRole('heading', { name: /Audit batch/ })).toContainText('1 baris')
    await batch.getByRole('button', { name: 'Commit DEMO' }).click()
    await expect(batch).toContainText('committed')
    await page.getByLabel('Alasan rollback (wajib)').fill('Batch sintetis dibuat untuk alur E2E.')
    await batch.getByRole('button', { name: 'Rollback' }).click()
    await expect(batch).toContainText('reverted')
    await expect(page.getByText('Alasan: Batch sintetis dibuat untuk alur E2E.')).toBeVisible()
    await page.getByLabel('Cari kode batch atau nama file').fill(importFilename)
    await page.getByRole('button', { name: 'Cari batch' }).click()
    await expect(page.getByRole('row').filter({ hasText: importFilename })).toContainText('reverted')
    await page.getByLabel('Cari kode batch atau nama file').fill('')
    await page.getByRole('button', { name: 'Cari batch' }).click()
    const invalidFilename = `uat-import-invalid-${stamp}.csv`
    await page.getByLabel('Pilih CSV sintetis').setInputFiles({ name: invalidFilename, mimeType: 'text/csv', buffer: Buffer.from('Nama Pasien,Tanggal Lahir,Gender,Kontak\n,not-a-date,unknown,+6281200000187\n') })
    await page.getByRole('button', { name: 'Validasi dry-run' }).click()
    const invalidBatch = page.getByRole('row').filter({ hasText: invalidFilename })
    await expect(invalidBatch).toContainText('1')
    await invalidBatch.getByRole('button', { name: 'Rincian' }).click()
    await expect(page.getByText(/Nama wajib diisi/)).toBeVisible()
    const errorDownload = page.waitForEvent('download')
    await page.getByRole('button', { name: 'Unduh CSV kesalahan' }).click()
    expect((await errorDownload).suggestedFilename()).toContain('errors.csv')
    const demoPatients = ((await (await page.request.get('/api/provisional-uat/patients?per_page=100')).json()).data.data as Array<{id:number;demo_code:string}>)
    const reminderPatient = demoPatients.find(patient => patient.demo_code === 'DEMO-UAT-0001')
    const reminderAppointments = ((await (await page.request.get('/api/provisional-uat/operations/appointments')).json()).data as Array<{id:number;patient_id:number}>)
    const reminderAppointment = reminderAppointments.find(appointment => appointment.patient_id === reminderPatient?.id)
    expect(reminderAppointment, 'seeded reminder fixture has a synthetic appointment').toBeTruthy()
    await page.getByRole('button', { name: 'Pasien & penugasan' }).click()
    await page.getByLabel('Cari pasien DEMO').fill('DEMO-UAT-0001')
    await page.getByRole('button', { name: 'Cari', exact: true }).click()
    const demoPatientRow = page.getByRole('row').filter({ has: page.getByRole('cell', { name: 'DEMO-UAT-0001', exact: true }) })
    await expect(demoPatientRow).toBeVisible()
    const patientDetailResponse = page.waitForResponse(response => response.url().endsWith(`/api/provisional-uat/patients/${reminderPatient!.id}`) && response.request().method() === 'GET')
    await demoPatientRow.getByRole('button', { name: 'Buka detail' }).click()
    const patientDetail = await patientDetailResponse
    expect(patientDetail.status()).toBe(200)
    const reminderPatientDetail = await patientDetail.json()
    expect(reminderPatientDetail.data.demo_code).toBe('DEMO-UAT-0001')
    await expect(page.getByRole('heading', { name: /DEMO-UAT-0001/ })).toBeVisible()
    await expect(page.getByRole('heading', { name: /Riwayat administrasi · \d+ peristiwa/ })).toBeVisible()
    await expect(page.getByText('appointment_created').first()).toBeVisible()
    const consentToggle = page.getByRole('button', { name: 'Opt-in sintetis' })
    if (await consentToggle.count()) {
      const consentResponse = page.waitForResponse(response => response.url().includes('/reminder-consent'))
      await consentToggle.click()
      expect((await consentResponse).ok()).toBeTruthy()
      await expect(page.getByRole('button', { name: 'Opt-out sintetis' })).toBeVisible()
    }
    await expect(page.getByText('synthetic_opt_in').last()).toBeVisible()
    await page.getByRole('button', { name: 'Pengingat' }).click()
    await page.getByLabel('Janji sintetis').selectOption(String(reminderAppointment!.id))
    const reminderTemplateCode = `UAT_REMINDER_E2E_${stamp.toString().slice(-6)}`
    await page.getByLabel('Kode template UAT').fill(reminderTemplateCode)
    await page.getByLabel('Nama template').fill('Template pengingat eksplorasi')
    await page.getByLabel('Isi template').first().fill('Halo {{guardian_name}}, pengingat {{patient_name}} pada {{appointment_date}} pukul {{appointment_time}} untuk {{service_name}}. Pesan sintetis ini tidak dikirim.')
    const reminderTemplateResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/reminder-templates') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Buat template sintetis' }).click()
    const reminderTemplate = await reminderTemplateResponse
    expect(reminderTemplate.status()).toBe(201)
    const reminderTemplateId = (await reminderTemplate.json()).data.id as number
    await page.getByLabel('Template aktif').selectOption(String(reminderTemplateId))
    const reminderQueueResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/reminders') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Buat pratinjau' }).click()
    const queuedReminder = await reminderQueueResponse
    expect(queuedReminder.status()).toBe(201)
    const queuedReminderPayload = await queuedReminder.json()
    expect(queuedReminderPayload.data.template_code).toBe(reminderTemplateCode)
    expect(queuedReminderPayload.data.message_preview).toContain(reminderPatientDetail.data.full_name)
    expect(queuedReminderPayload.data.message_preview).not.toContain('{{')
    const reminderRow = page.getByRole('row').filter({ has: page.getByRole('cell', { name: 'DEMO-UAT-0001', exact: true }) }).first()
    await expect(reminderRow).toContainText('synthetic_opt_in')
    await reminderRow.getByRole('button', { name: 'Simulasikan terkirim' }).click()
    await expect(page.getByRole('row').filter({ has: page.getByRole('cell', { name: 'DEMO-UAT-0001', exact: true }) }).filter({ hasText: 'simulated_delivered' }).first()).toBeVisible()
    await page.getByRole('button', { name: 'Pasien & penugasan' }).click()
    await page.getByLabel('Cari pasien DEMO').fill(name)
    await page.getByRole('button', { name: 'Cari', exact: true }).click()
    const newlyRegisteredPatient = page.getByRole('row').filter({ hasText: name })
    await newlyRegisteredPatient.getByRole('button', { name: 'Buka detail' }).click()
    const patientId = patientSearchResult.data.data[0].id as number
    const enrolled = await (await page.request.get(`/api/provisional-uat/patients/${patientId}`)).json()
    const activeEnrollment = enrolled.data.service_enrollments.find((item: {status:string}) => item.status === 'active')
    expect(activeEnrollment, 'the synthetic registration flow created an active service enrollment').toBeTruthy()
    await page.getByLabel('Alasan penutupan layanan').fill('Layanan selesai untuk eksplorasi UAT')
    const closeEnrollmentResponse = page.waitForResponse(response => response.url().endsWith(`/api/provisional-uat/patients/${patientId}/enrollments/${activeEnrollment.id}/close`)
      && response.request().method() === 'POST')
    await page.locator('.enrollment-history li').filter({ hasText: activeEnrollment.service_name }).getByRole('button', { name: 'Akhiri layanan' }).click()
    expect((await closeEnrollmentResponse).status()).toBe(200)
    await expect(page.locator('.enrollment-history li').filter({ hasText: activeEnrollment.service_name })).toContainText('closed')
    await page.setViewportSize({ width: 390, height: 844 })
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBeTruthy()
  })

  test('adult registration enters the admin review queue and becomes a synthetic patient', async ({ page }) => {
    const stamp = Date.now()
    const name = `UAT Demo Adult ${stamp}`
    await page.goto('/pendaftaran/dewasa')
    await page.getByLabel('Nama Lengkap').fill(name)
    await page.getByLabel('Tempat Lahir').fill('Kota Sintetis')
    await page.getByLabel('Tanggal Lahir').fill('1990-06-15')
    await page.getByLabel('Alamat Domisili Saat Ini').fill('Alamat UAT sintetis dewasa')
    await page.getByLabel('Nomor HP yang Dapat Dihubungi').fill('+6281200000299')
    await page.getByRole('button', { name: /^Lanjut →$/ }).click()
    await page.getByLabel('Kebutuhan yang Ingin Dikonsultasikan').fill('Konsultasi sintetis untuk menguji jalur pendaftaran dewasa.')
    await page.getByLabel('Layanan yang Ingin Ditanyakan').selectOption('Psikologi Dewasa')
    await page.getByRole('button', { name: /Lanjut ke Periksa & Review/ }).click()
    await page.getByLabel(/menyatakan bahwa data/).check()
    await page.getByRole('button', { name: /Kirim pengajuan/ }).click()
    await expect(page.getByRole('status').filter({ hasText: 'sudah diterima untuk pemeriksaan Admin UAT' })).toBeVisible()

    await login(page, 'admin_klinik')
    await page.goto('/admin/registrations')
    await page.getByRole('searchbox').fill(name)
    await page.getByRole('button', { name: /Cari/ }).click()
    const registration = page.getByRole('row').filter({ hasText: name })
    await expect(registration).toBeVisible()
    await registration.getByRole('button', { name: 'Periksa' }).click()
    await page.getByRole('button', { name: 'Buat pasien DEMO' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'berhasil dibuat tanpa No. RM resmi' })).toBeVisible()
  })

  test('admin schedules a synthetic appointment and records attendance', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.goto('/admin/exploratory-uat')
    await expect(page.getByRole('heading', { name: 'Exploratory UAT' })).toBeVisible()
    await page.getByRole('button', { name: 'Janji & kehadiran' }).click()
    await page.getByRole('button', { name: 'Daftar janji' }).click()
    const appointmentFilterFrom = new Date(Date.now() - 10 * 86400000).toISOString().slice(0,10)
    const appointmentFilterTo = new Date(Date.now() + 1100 * 86400000).toISOString().slice(0,10)
    await page.getByLabel('Dari', { exact: true }).fill(appointmentFilterFrom)
    await page.getByLabel('Sampai', { exact: true }).fill(appointmentFilterTo)
    await page.getByLabel('Pasien DEMO').fill('DEMO-UAT-0001')
    await page.getByRole('button', { name: 'Terapkan filter' }).click()
    const assignmentOptions = page.getByLabel('Pasien, layanan & praktisi').locator('option')
    const seededAssignment = assignmentOptions.filter({ hasText: 'SYN-PAT-1 · SYN-UAT-OT' }).first()
    await page.getByLabel('Pasien, layanan & praktisi').selectOption(await seededAssignment.getAttribute('value')!)
    const choiceResponse = await page.request.get('/api/provisional-uat/operations/appointments/options')
    const choice = ((await choiceResponse.json()).data as Array<{patient_reference:string;service_code:string;patient_id:number;practitioner_profile_id:number}>).
      find(item => item.patient_reference === 'SYN-PAT-1' && item.service_code === 'SYN-UAT-OT')!
    const appointmentTime = await findUnbookedWeekday(page, choice.patient_id, choice.practitioner_profile_id,
      new Date(Date.now() + 30 * 86400000))
    const localDate = uatDate(appointmentTime)
    await page.getByLabel('Waktu janji').fill(`${localDate}T10:00`)
    const scheduleResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/operations/appointments') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Buat janji DEMO' }).click()
    const scheduled = await scheduleResponse
    expect(scheduled.status(), JSON.stringify(await scheduled.json())).toBe(201)
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    await page.getByLabel('Alasan koreksi kehadiran').fill('Synthetic UAT attendance record')
    const existingPastAppointment = page.getByRole('row').nth(1)
    await expect(existingPastAppointment).toContainText('scheduled')
    await existingPastAppointment.getByRole('button', { name: 'Simpan kehadiran' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    await expect(page.getByRole('row').nth(1)).toContainText('present')
  })

  test('admin reschedules and cancels a synthetic appointment', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.goto('/admin/exploratory-uat')
    await page.getByRole('button', { name: 'Janji & kehadiran' }).click()
    await page.getByRole('button', { name: 'Daftar janji' }).click()
    const optionsResponse = await page.request.get('/api/provisional-uat/operations/appointments/options')
    const assignmentChoice = ((await optionsResponse.json()).data as Array<{patient_reference:string;service_code:string;patient_id:number;practitioner_profile_id:number}>).
      find(item => item.patient_reference === 'SYN-PAT-1' && item.service_code === 'SYN-UAT-OT')!
    const firstDate = await findUnbookedWeekday(page, assignmentChoice.patient_id, assignmentChoice.practitioner_profile_id,
      new Date(Date.now() + 450 * 86400000))
    const formatDate = uatDate
    const initialDate = formatDate(firstDate)
    await page.getByLabel('Dari', {exact:true}).fill(initialDate)
    const rangeEnd = new Date(firstDate); rangeEnd.setDate(rangeEnd.getDate()+4)
    await page.getByLabel('Sampai', {exact:true}).fill(formatDate(rangeEnd))
    await page.getByLabel('Pasien DEMO').fill('DEMO-UAT-0001')
    await page.getByRole('button',{name:'Terapkan filter'}).click()
    await page.getByLabel('Pasien, layanan & praktisi').selectOption({index:1})
    await page.getByLabel('Waktu janji').fill(`${initialDate}T11:00`)
    const createResponse = page.waitForResponse(response=>response.url().endsWith('/api/provisional-uat/operations/appointments')&&response.request().method()==='POST')
    await page.getByRole('button',{name:'Buat janji DEMO'}).click()
    const created = await createResponse
    expect(created.status()).toBe(201)
    const appointment = (await created.json()).data as {id:number;starts_at:string}
    const row = page.getByTestId(`appointment-${appointment.id}`)
    await expect(row).toBeVisible()
    const rescheduledDate = await findUnbookedWeekday(page, assignmentChoice.patient_id, assignmentChoice.practitioner_profile_id,
      new Date(firstDate.getTime()+86400000))
    await page.getByLabel('Waktu janji').fill(`${formatDate(rescheduledDate)}T13:00`)
    await page.getByLabel('Alasan jadwal').fill('Synthetic UAT reschedule validation')
    const rescheduleResponse = page.waitForResponse(response=>response.url().includes('/api/provisional-uat/operations/appointments/')&&response.url().endsWith('/reschedule')&&response.request().method()==='POST')
    await row.getByRole('button',{name:'Jadwalkan ulang'}).click()
    const rescheduleResult=await rescheduleResponse
    expect(rescheduleResult.status()).toBe(201)
    const replacement=(await rescheduleResult.json()).data as {id:number;starts_at:string}
    await page.getByRole('button',{name:'Terapkan filter'}).click()
    await expect(row).toContainText('rescheduled')
    const replacementRow = page.getByTestId(`appointment-${replacement.id}`)
    const scheduledReplacementRow = replacementRow.filter({hasText:'scheduled'})
    await expect(scheduledReplacementRow).toContainText('scheduled')
    const cancelResponse = page.waitForResponse(response=>response.url().includes('/api/provisional-uat/operations/appointments/')&&response.url().endsWith('/cancel')&&response.request().method()==='POST')
    await scheduledReplacementRow.getByRole('button',{name:'Batalkan'}).click()
    expect((await cancelResponse).status()).toBe(200)
    await expect(replacementRow).toContainText('cancelled')
    await replacementRow.getByRole('button', { name: 'Riwayat' }).click()
    await expect(replacementRow.getByLabel(/Riwayat janji/)).toContainText('created')
    await expect(replacementRow.getByLabel(/Riwayat janji/)).toContainText('cancelled')
    await expect(replacementRow.getByLabel(/Riwayat janji/)).toContainText('Synthetic UAT reschedule validation')
  })

  test('admin manages synthetic practitioner profile and qualification lifecycle', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.goto('/admin/exploratory-uat')
    await expect(page.getByRole('heading', { name: 'Exploratory UAT' })).toBeVisible()
    await page.getByRole('button', { name: 'Praktisi', exact: true }).click()
    const card = page.locator('.practitioner-card').first()
    await expect(card).toBeVisible({ timeout: 15000 })
    await expect(page.getByText(/bukan verifikasi kredensial nyata/)).toBeVisible()

    await card.getByLabel('Label kualifikasi sintetis').fill(`Kualifikasi browser UAT ${Date.now()}`)
    await card.getByRole('button', { name: 'Simpan kualifikasi' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    const qualification = card.locator('li').filter({ hasText: 'Kualifikasi browser UAT' }).last()
    await expect(qualification).toContainText('active')
    await qualification.getByRole('button', { name: 'Nonaktifkan' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    await expect(card.locator('li').filter({ hasText: 'Kualifikasi browser UAT' }).last()).toContainText('inactive')
    await card.locator('li').filter({ hasText: 'Kualifikasi browser UAT' }).last().getByRole('button', { name: 'Aktifkan' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Perubahan simulasi tersimpan' })).toBeVisible()
    await expect(card.locator('li').filter({ hasText: 'Kualifikasi browser UAT' }).last()).toContainText('active')

    const marker=Date.now(), email=`practitioner-${marker}@example.invalid`, initialPassword='Synthetic-UAT!123'
    const createForm=page.locator('.practitioner-create')
    await createForm.getByLabel('Nama praktisi').fill(`Praktisi baru UAT ${marker}`)
    await createForm.getByLabel('Email akun').fill(email)
    await createForm.getByLabel('Kata sandi awal').fill(initialPassword)
    await createForm.getByLabel('Ulangi kata sandi').fill(initialPassword)
    await createForm.getByRole('button',{name:'Buat akun sintetis'}).click()
    await expect(page.getByRole('status').filter({hasText:'Perubahan simulasi tersimpan'})).toBeVisible()
    await page.getByLabel('Cari praktisi').fill(email)
    await page.getByRole('button',{name:'Cari',exact:true}).click()
    const createdCard=page.locator('.practitioner-card').filter({hasText:email})
    await expect(createdCard).toContainText('Belum ditandai terverifikasi')
    await expect(createdCard).toContainText('Akun aktif')
    await createdCard.getByRole('button',{name:'Tandai verifikasi sintetis'}).click()
    await expect(createdCard).toContainText('Label verifikasi sintetis')
    await createdCard.getByRole('button',{name:'Aktifkan operasional'}).click()
    await expect(createdCard).toContainText('Aktif operasional')
    await createdCard.getByRole('button',{name:'Tangguhkan akun'}).click()
    await expect(createdCard).toContainText('Akun ditangguhkan')
    await expect(createdCard).toContainText('Nonaktif operasional')
    await createdCard.getByRole('button',{name:'Aktifkan akun'}).click()
    await expect(createdCard).toContainText('Akun aktif')
    await createdCard.getByRole('button',{name:'Reset kredensial'}).click()
    const replacementPassword='Replacement-UAT!456'
    await createdCard.getByLabel('Kata sandi baru',{exact:true}).fill(replacementPassword)
    await createdCard.getByLabel('Ulangi kata sandi baru',{exact:true}).fill(replacementPassword)
    await createdCard.getByRole('button',{name:'Ganti kata sandi'}).click()
    await expect(page.getByRole('status').filter({hasText:'Kata sandi diganti; akun ditangguhkan sampai Admin mengaktifkannya kembali.'})).toBeVisible()
    await expect(createdCard).toContainText('Akun ditangguhkan')
    await expect(createdCard).toContainText('Nonaktif operasional')
    await createdCard.getByRole('button',{name:'Aktifkan akun'}).click()
    await expect(createdCard).toContainText('Akun aktif')
  })

  test('therapist creates a synthetic session draft and appends an edited version', async ({ page }) => {
    test.setTimeout(60000)
    const draftMarker = `UAT-${Date.now()}`
    const initialNote = `Catatan sesi sintetis ${draftMarker}`
    const revisedNote = `Revisi catatan sesi sintetis ${draftMarker}`
    await login(page, 'terapis')
    await page.goto('/terapis')
    await expect(page.getByText('DATA DEMO UAT · TANPA RM RESMI')).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Janji hari ini & berikutnya' })).toBeVisible()
    await expect(page.getByText('Pasien ditugaskan')).toBeVisible()
    await page.goto('/terapis/schedule')
    await expect(page.getByRole('heading', { name: 'Jadwal & catatan sesi' })).toBeVisible()
    const candidateVisit = page.locator('.visit').filter({ hasText: /present|late/i }).first()
    await expect(candidateVisit).toBeVisible()
    const visit = page.locator(`#${await candidateVisit.getAttribute('id')}`)
    await visit.getByRole('button', { name: 'Tidak hadir tanpa kabar' }).click()
    await expect(page.getByRole('alert')).toContainText('Alasan koreksi kehadiran wajib diisi minimal 5 karakter.')
    await visit.getByLabel('Alasan koreksi kehadiran').fill('Koreksi status untuk pengujian UAT.')
    await visit.getByRole('button', { name: 'Tidak hadir tanpa kabar' }).click()
    await expect(visit).toContainText('no_show')
    await expect(page.getByRole('status')).toContainText('Koreksi kehadiran sintetis tersimpan.')
    await visit.getByLabel('Alasan koreksi kehadiran').fill('Status hadir dikoreksi untuk pengujian UAT.')
    await visit.getByRole('button', { name: 'Hadir', exact: true }).click()
    await expect(visit).toContainText('present')
    await expect(page.getByRole('status')).toContainText('Koreksi kehadiran sintetis tersimpan.')
    await visit.getByLabel('Ringkasan sesi sintetis').fill(initialNote)
    await visit.getByLabel('Rencana tindak lanjut sintetis').fill('Lanjutkan eksplorasi aktivitas sintetis.')
    await visit.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft sintetis tersimpan sebagai versi 1' })).toBeVisible()
    const draft = page.locator('.history article').filter({ hasText: initialNote }).last()
    await expect(draft).toContainText('Versi 1')
    await draft.getByRole('button', { name: 'Edit draft jadi versi baru' }).click()
    await visit.getByLabel('Ringkasan sesi sintetis').fill(revisedNote)
    await visit.getByRole('button', { name: 'Simpan revisi draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Revisi sintetis tersimpan sebagai versi 2' })).toBeVisible()
    const revised = page.locator('.history article').filter({ hasText: revisedNote }).last()
    await expect(revised).toContainText('Versi 2')
    await expect(revised.locator('.version-line')).toHaveCount(2)
    await revised.getByRole('button', { name: 'Bandingkan ke versi saat ini' }).first().click()
    await expect(revised.locator('.version-diff')).toContainText(initialNote)
    await expect(revised.locator('.version-diff')).toContainText(revisedNote)
    await revised.getByRole('button', { name: 'Pulihkan sebagai versi baru' }).first().click()
    await expect(page.getByRole('status').filter({ hasText: 'dipulihkan sebagai versi baru 3' })).toBeVisible()
    const restored = page.locator('.history article').filter({ hasText: initialNote }).last()
    await expect(restored).toContainText('Versi 3')
    await expect(restored.locator('.version-line')).toHaveCount(3)
    await restored.getByRole('button', { name: 'Simulasikan tanda tangan UAT' }).click()
    const signDialog=page.getByRole('dialog',{name:'Sign dokumen sesi?'})
    await expect(signDialog).toBeVisible()
    await expect(signDialog.getByRole('button',{name:'Sign sekarang'})).toBeDisabled()
    await scanResponsiveDialog(page,'clinical document sign confirmation')
    await page.keyboard.press('Tab')
    await expect(signDialog.getByRole('button',{name:'Tutup'})).toBeFocused()
    await page.keyboard.press('Shift+Tab')
    await expect(signDialog.getByRole('button',{name:'Batal'})).toBeFocused()
    await page.keyboard.press('Escape')
    await expect(signDialog).toBeHidden()
    await restored.getByRole('button', { name: 'Simulasikan tanda tangan UAT' }).click()
    await signDialog.getByLabel('Saya telah meninjau dokumen dan seluruh catatan terkait.').check()
    await signDialog.getByRole('button',{name:'Sign sekarang'}).click()
    await expect(page.getByRole('status').filter({ hasText: 'bukan tanda tangan profesional atau legal' })).toBeVisible()
    const signed = page.locator('.history article').filter({ hasText: initialNote }).last()
    await expect(signed).toContainText('Versi 4')
    await expect(signed.locator('.version-line').filter({ hasText: 'uat_signed' })).toContainText('Simulasi ditandatangani')
    await signed.getByRole('button', { name: 'Buat amendemen UAT' }).click()
    await visit.getByLabel('Alasan amendemen UAT').fill('Perjelas ringkasan sintetis untuk pengujian.')
    await visit.getByLabel('Ringkasan sesi sintetis').fill(`Amendemen ${draftMarker}`)
    await visit.getByRole('button', { name: 'Simpan draft amendemen UAT' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft amendemen UAT dibuat sebagai versi 5' })).toBeVisible()
    const amended = page.locator('.history article').filter({ hasText: `Amendemen ${draftMarker}` }).last()
    await expect(amended.locator('.version-line').filter({ hasText: 'Amendemen dari versi 4' })).toContainText('Perjelas ringkasan sintetis')
    await amended.getByRole('button', { name: 'Simulasikan tanda tangan UAT' }).click()
    const amendmentSignDialog=page.getByRole('dialog',{name:'Sign dokumen sesi?'})
    await amendmentSignDialog.getByLabel('Saya telah meninjau dokumen dan seluruh catatan terkait.').check()
    await amendmentSignDialog.getByRole('button',{name:'Sign sekarang'}).click()
    await expect(page.getByRole('status').filter({ hasText: 'versi 6' })).toBeVisible()
    await visit.getByLabel('Jenis dokumen UAT').selectOption('therapy_evaluation')
    await visit.getByLabel('Evaluation period start').fill('2026-11-01')
    await visit.getByLabel('Evaluation period end').fill('2026-11-11')
    await visit.getByLabel('Synthetic baseline summary').fill('Baseline aktivitas sintetis untuk validasi form.')
    await visit.getByLabel('Functional strengths').fill('Kekuatan aktivitas sintetis teramati.')
    await visit.getByLabel('Progress since baseline').fill('Kemajuan latihan sintetis pada tugas UAT.')
    await visit.getByLabel('Draft plan for review').fill('Rencana tindak lanjut sintetis untuk ditinjau.')
    await visit.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft sintetis tersimpan sebagai versi 1' })).toBeVisible()
    await expect(page.locator('.history article').filter({hasText:'Baseline aktivitas sintetis'}).last()).toContainText('Evaluasi terapi · Versi 1')
    await visit.getByLabel('Jenis dokumen UAT').selectOption('therapy_daily_progress')
    await visit.getByLabel('Session focus').fill('Fokus sesi sintetis untuk UAT.')
    await visit.getByLabel('Intervention summary').fill('Intervensi latihan sintetis dan non-klinis.')
    await visit.getByLabel('Synthetic response observed').fill('Respons sintetis untuk verifikasi alur.')
    await visit.getByLabel('Progress marker').selectOption('Stabil')
    await visit.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft sintetis tersimpan sebagai versi 1' })).toBeVisible()
    await expect(page.locator('.history article').filter({hasText:'Fokus sesi sintetis'}).last()).toContainText('Progress harian · Versi 1')
  })

  test('psychologist creates an assigned synthetic observation with scoped patient access', async ({ page }) => {
    await login(page, 'psikolog')
    const deniedAdminImport = await page.request.get('/api/provisional-uat/imports')
    expect(deniedAdminImport.status()).toBe(403)
    const scopedPatients = await page.request.get('/api/provisional-uat/patients')
    expect(scopedPatients.ok()).toBeTruthy()
    expect((await scopedPatients.json()).data.data.map((row:{demo_code:string})=>row.demo_code)).toContain('DEMO-UAT-0001')
    await page.goto('/psikolog')
    await expect(page.getByText('DATA DEMO UAT · TANPA RM RESMI')).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Janji hari ini & berikutnya' })).toBeVisible()
    await page.goto('/psikolog/schedule')
    await expect(page.getByRole('heading', { name: 'Jadwal & dokumen pemeriksaan' })).toBeVisible()
    const visit = page.locator('.visit').filter({ hasText: /present|late/i }).first()
    await expect(visit).toBeVisible()
    await visit.getByRole('link', { name: 'Buka detail kasus' }).click()
    await expect(page.getByRole('heading', { name: 'Detail kasus & dokumen' })).toBeVisible()
    await visit.getByLabel('Synthetic examination context').fill('Konteks observasi sintetis untuk alur psikolog UAT.')
    await visit.getByLabel('Behavioral observation').fill('Observasi perilaku sintetis non-instrumental.')
    await visit.getByLabel('Follow-up draft').fill('Tinjau kembali draft sintetis pada sesi uji berikutnya.')
    await visit.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft sintetis tersimpan sebagai versi 1' })).toBeVisible()
    const draft = page.locator('.history article').filter({ hasText: 'Observasi perilaku sintetis non-instrumental.' }).filter({ hasText: /Observasi · Versi 1/ }).last()
    await expect(draft).toBeVisible()
    await expect(draft).toContainText('DEMO-UAT-0001')
    await visit.getByLabel('Jenis dokumen UAT').selectOption('psychology_case_draft')
    await visit.getByLabel('Examination context').fill('Konteks pemeriksaan sintetis untuk eksplorasi.')
    await visit.getByLabel('Behavioral observations').fill('Observasi perilaku sintetis non-instrumental.')
    await visit.getByLabel('Formulation draft for professional review').fill('Formulasi contoh sintetis yang menunggu tinjauan profesional.')
    await visit.getByLabel('Recommendations draft').fill('Rekomendasi contoh sintetis untuk review.')
    await visit.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft sintetis tersimpan sebagai versi 1' })).toBeVisible()
    await expect(page.locator('.history article').filter({hasText:'Formulasi contoh sintetis'}).last()).toContainText('Draft kasus · Versi 1')
    const caseDraft = page.locator('.history article').filter({hasText:'Formulasi contoh sintetis'}).last()
    await caseDraft.getByRole('button', { name: 'Edit draft jadi versi baru' }).click()
    await visit.getByLabel('Formulation draft for professional review').fill('Revisi formulasi sintetis yang siap ditinjau profesional.')
    await visit.getByRole('button', { name: 'Simpan revisi draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Revisi sintetis tersimpan sebagai versi 2' })).toBeVisible()
    await expect(page.locator('.history article').filter({hasText:'Revisi formulasi sintetis'}).last()).toContainText('Versi 2')
    await visit.getByLabel('Jenis dokumen UAT').selectOption('psychology_referral_draft')
    await visit.getByLabel('Referral purpose').fill('Tujuan rujukan sintetis untuk UAT.')
    await visit.getByLabel('Summary for receiving professional').fill('Ringkasan sintetis tanpa data klinis nyata.')
    await visit.getByLabel('Requested follow-up').fill('Tindak lanjut contoh untuk peninjauan.')
    await visit.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft sintetis tersimpan sebagai versi 1' })).toBeVisible()
    await expect(page.locator('.history article').filter({hasText:'Tujuan rujukan sintetis'}).last()).toContainText('Draft rujukan · Versi 1')
    await visit.getByLabel('Jenis dokumen UAT').selectOption('psychology_progress_draft')
    await visit.getByLabel('Progress period').fill('Periode latihan Oktober 2026')
    await visit.getByLabel('Support focus (synthetic)').fill('Fokus dukungan contoh sintetis.')
    await visit.getByLabel('Observed change').fill('Perubahan perilaku contoh yang dapat diamati.')
    await visit.getByLabel('Synthetic participant response').fill('Respons partisipan sintetis selama sesi.')
    await visit.getByLabel('Next review draft').fill('Tinjau kembali pada sesi sintetis berikutnya.')
    await visit.getByRole('button', { name: 'Simpan draft' }).click()
    await expect(page.getByRole('status').filter({ hasText: 'Draft sintetis tersimpan sebagai versi 1' })).toBeVisible()
    await expect(page.locator('.history article').filter({hasText:'Periode latihan Oktober 2026'}).last()).toContainText('Progress psikologi · Versi 1')
  })

  test('admin allocates, consumes and reverses a synthetic package session', async ({ page }) => {
    test.setTimeout(90000)
    await login(page, 'admin_klinik')
    const appointmentOptions = (await (await page.request.get('/api/provisional-uat/operations/appointments/options')).json()).data as Array<{patient_id:number;service_id:number;practitioner_profile_id:number;assignment_id:number;patient_reference:string;service_code:string}>
    const to = uatDate(new Date())
    const fromDate = new Date()
    fromDate.setDate(fromDate.getDate() - 30)
    const from = uatDate(fromDate)
    const appointmentRows = (await (await page.request.get(`/api/provisional-uat/operations/appointments?from=${from}&to=${to}`)).json()).data as Array<{id:number;patient_id:number;service_id:number;attendance:string|null}>
    const firstPackagePage = (await (await page.request.get('/api/provisional-uat/packages?page=1')).json()).data
    const packagePages = [firstPackagePage]
    for (let pageNumber = 2; pageNumber <= firstPackagePage.last_page; pageNumber++) {
      packagePages.push((await (await page.request.get(`/api/provisional-uat/packages?page=${pageNumber}`)).json()).data)
    }
    const packageRows = packagePages.flatMap(packagePage => packagePage.data) as Array<{ledger:Array<{appointment_id:number|null;event_type:string}>}>
    const consumedAppointmentIds = new Set(packageRows.flatMap(pkg => pkg.ledger.filter(event => event.event_type === 'consumption' && event.appointment_id).map(event => event.appointment_id)))
    const choiceByPatientService = new Map(appointmentOptions.map(option => [`${option.patient_id}:${option.service_id}`, option]))
    const attended = appointmentRows.find(row => choiceByPatientService.has(`${row.patient_id}:${row.service_id}`)
      && ['present','late'].includes(row.attendance ?? '') && !consumedAppointmentIds.has(row.id))
    const choice = attended && choiceByPatientService.get(`${attended.patient_id}:${attended.service_id}`)
    expect(choice, 'a DEMO patient with a synthetic assignment and an attended appointment remains available').toBeTruthy()
    expect(attended, 'an unconsumed attended appointment matches the selected patient and service').toBeTruthy()
    const patientResponse = await page.request.get(`/api/provisional-uat/patients/${attended!.patient_id}`)
    expect(patientResponse.ok(), 'selected attended appointment belongs to a readable synthetic patient').toBeTruthy()
    const patient = (await patientResponse.json()).data as {id:number;demo_code:string;full_name:string}
    const optionData = (await (await page.request.get('/api/provisional-uat/patients/options')).json()).data
    const service = optionData.services.find((row:{id:number}) => row.id === attended!.service_id)
    expect(patient).toBeTruthy()
    expect(service).toBeTruthy()
    await page.goto('/admin/exploratory-uat')
    await expect(page.getByText('Memuat data sandbox…')).toHaveCount(0)
    await page.getByRole('button', { name: 'Pasien & penugasan' }).click()
    await page.getByLabel('Cari pasien DEMO').fill(patient.demo_code)
    await page.getByRole('button', { name: 'Cari', exact: true }).click()
    await expect(page.getByRole('row').filter({ hasText: patient.demo_code })).toBeVisible()
    await page.getByRole('button', { name: 'Janji & kehadiran' }).click()
    const appointmentFilters = page.locator('form.appointment-filters')
    await appointmentFilters.getByLabel('Dari').fill(from)
    await appointmentFilters.getByLabel('Sampai').fill(to)
    await appointmentFilters.getByLabel('Pasien DEMO').fill(patient.demo_code)
    await appointmentFilters.getByRole('button', { name: 'Terapkan filter' }).click()
    await page.getByRole('button', { name: 'Daftar janji' }).click()
    await expect(page.getByTestId(`appointment-${attended!.id}`)).toContainText(attended!.attendance!)
    await page.getByRole('button', { name: 'Paket terapi' }).click()
    await page.getByLabel('Layanan sintetis').selectOption(String(service.id))
    const catalogCode = `E2E-${Date.now()}`
    const catalogName = 'Paket eksplorasi browser'
    await page.getByLabel('Kode template').fill(catalogCode)
    await page.getByLabel('Nama paket').fill(catalogName)
    await page.getByLabel('Jumlah sesi', { exact: true }).fill('3')
    await page.getByLabel('Masa berlaku (hari)', { exact: true }).fill('30')
    const catalogResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/package-catalog') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Buat template' }).click()
    const catalogResponseResult = await catalogResponse
    expect(catalogResponseResult.status()).toBe(201)
    const createdCatalog = (await catalogResponseResult.json()).data as {id:number}
    await expect(page.getByRole('row').filter({ hasText: catalogCode })).toBeVisible()
    const allocationForm = page.locator('form.inline-form').filter({ has: page.getByRole('button', { name: 'Alokasikan paket DEMO' }) })
    await allocationForm.getByLabel('Pasien DEMO').selectOption(String(patient.id))
    await allocationForm.getByRole('combobox').nth(1).selectOption(String(createdCatalog.id))
    const allocationResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/packages') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Alokasikan paket DEMO' }).click()
    const allocation = await allocationResponse
    expect(allocation.ok()).toBeTruthy()
    const createdPackage = (await allocation.json()).data as {package_code:string}
    await page.getByRole('button', { name: 'Ringkasan' }).click()
    await page.getByRole('button', { name: 'Paket terapi' }).click()
    const packageRow = page.getByRole('row').filter({ hasText: createdPackage.package_code })
    await expect(packageRow).toBeVisible()
    await page.getByLabel('Alasan perubahan administrasi paket').fill('Synthetic expiry correction E2E')
    const expiryResponse = page.waitForResponse(response => /\/api\/provisional-uat\/packages\/\d+\/expiry$/.test(response.url()) && response.request().method() === 'PATCH')
    const expiryField = packageRow.locator('input[type="date"]')
    await expiryField.fill(new Date(Date.now()+45*86400000).toISOString().slice(0,10))
    expect((await expiryResponse).ok()).toBeTruthy()
    await expect(packageRow).toContainText('Synthetic expiry correction E2E')
    await page.getByLabel('Janji hadir untuk konsumsi').selectOption(String(attended!.id))
    const consumeResponse = page.waitForResponse(response => response.url().endsWith(`/api/provisional-uat/packages/${createdPackage.package_code}/consume`) || /\/api\/provisional-uat\/packages\/\d+\/consume$/.test(response.url()))
    await packageRow.getByRole('button', { name: 'Konsumsi 1 sesi' }).click()
    expect((await consumeResponse).status()).toBe(200)
    await expect(packageRow).toContainText('2 / 3')
    await packageRow.getByRole('button', { name: 'Balikkan konsumsi' }).click()
    await expect(packageRow).toContainText('3 / 3')
    await expect(packageRow.getByRole('button', { name: 'Sudah dibalik' })).toBeDisabled()
  })

  test('admin filters operational reports, exports synthetic CSV and opens help and activity history', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.request.get('/sanctum/csrf-cookie')
    const preferenceXsrf = (await page.context().cookies()).find(cookie => cookie.name === 'XSRF-TOKEN')
    expect(preferenceXsrf).toBeTruthy()
    const preferenceReset = await page.request.put('/api/provisional-uat/notifications/preferences', {
      data: { in_app_enabled: true }, headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(preferenceXsrf!.value) },
    })
    expect(preferenceReset.status()).toBe(200)
    await page.goto('/admin/exploratory-uat')
    await page.getByRole('button', { name: 'Laporan' }).click()
    const today = new Date().toISOString().slice(0, 10)
    await page.getByLabel('Dari tanggal').fill(today)
    await page.getByLabel('Sampai tanggal').fill(today)
    await page.getByRole('button', { name: 'Muat laporan' }).click()
    await expect(page.getByText(/appointment|janji/i).first()).toBeVisible()
    const csvDownload = page.waitForEvent('download')
    await page.getByRole('button', { name: 'Unduh CSV sintetis' }).click()
    expect((await csvDownload).suggestedFilename()).toContain('synthetic-report.csv')
    await page.getByRole('button', { name: 'Panduan' }).click()
    await expect(page.getByRole('heading', { name: 'Panduan UAT' })).toBeVisible()
    await expect(page.getByText(/WhatsApp or another provider/i)).toBeVisible()
    await page.getByRole('button', { name: 'Notifikasi', exact: true }).click()
    await expect(page.getByRole('heading', { name: /riwayat aktivitas/ })).toBeVisible()
    const markAllRead = page.getByRole('button', { name: /Tandai semua dibaca/ })
    if (await markAllRead.count()) await markAllRead.click()
    const inAppPreference = page.getByRole('checkbox', { name: 'Tampilkan notifikasi dalam aplikasi' })
    await expect(inAppPreference).toBeChecked()
    const disablePreference = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/notifications/preferences') && response.request().method() === 'PUT')
    await inAppPreference.uncheck()
    expect((await disablePreference).status()).toBe(200)
    await expect(page.getByText('Notifikasi dalam aplikasi sedang dinonaktifkan.')).toBeVisible()
    const enablePreference = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/notifications/preferences') && response.request().method() === 'PUT')
    await inAppPreference.check()
    expect((await enablePreference).status()).toBe(200)
    await expect(page.getByText('Notifikasi dalam aplikasi sedang dinonaktifkan.')).toHaveCount(0)
  })

  test('admin workspace module links deep-link into interactive synthetic UAT panels', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.goto('/preview/admin/pembayaran')
    await expect(page).toHaveURL(/\/admin\/exploratory-uat\?module=payments$/)
    await expect(page.getByRole('heading', { name: 'Pembayaran simulasi' })).toBeVisible()
    await page.getByRole('button', { name: 'Paket terapi' }).click()
    await expect(page).toHaveURL(/module=packages$/)
    await expect(page.getByRole('heading', { name: 'Paket terapi sintetis' })).toBeVisible()
    await page.goto('/admin/appointments')
    await expect(page.getByRole('heading', { name: 'Janji & kehadiran sintetis' })).toBeVisible()
    await page.getByRole('button', { name: 'Laporan' }).click()
    await expect(page).toHaveURL(/module=reports$/)
    await expect(page.getByRole('heading', { name: 'Laporan operasional' })).toBeVisible()
    const patientId = await page.evaluate(async () => {
      const response = await fetch('/api/provisional-uat/patients?per_page=1')
      const payload = await response.json()
      return payload.data.data[0].id as number
    })
    await page.goto(`/admin/patients/${patientId}/report`)
    await expect(page).toHaveURL(new RegExp(`/admin/exploratory-uat\\?module=patients&patientId=${patientId}$`))
    await expect(page.getByRole('heading', { name: new RegExp(`DEMO-UAT-.*·`) })).toBeVisible()
  })

  test('admin records and reconciles an append-only partial synthetic refund', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.goto('/admin/exploratory-uat?module=payments')
    await page.getByLabel('Nominal (IDR)').fill('150')
    const invoiceResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/invoices') && response.request().method() === 'POST')
    await page.getByRole('button', { name: 'Buat invoice simulasi' }).click()
    const invoice = (await (await invoiceResponse).json()).data as {invoice_code:string}
    let row = page.getByRole('row').filter({ hasText: invoice.invoice_code }).last()
    await page.getByLabel('Nominal catatan pembayaran simulasi (IDR)').fill('75')
    await row.getByRole('button', { name: 'Catat pembayaran simulasi' }).click()
    row = page.getByRole('row').filter({ hasText: invoice.invoice_code }).last()
    await row.getByRole('button', { name: 'Verifikasi simulasi' }).click()
    row = page.getByRole('row').filter({ hasText: invoice.invoice_code }).last()
    await page.getByLabel('Nominal refund simulasi (IDR)').fill('25')
    await page.getByLabel('Alasan refund simulasi').fill('Refund parsial sintetis untuk UAT')
    await row.getByRole('button', { name: /Refund simulasi/ }).click()
    row = page.getByRole('row').filter({ hasText: invoice.invoice_code }).last()
    await expect(row).toContainText('SIM-REF-')
    await expect(row).toContainText('Refund parsial sintetis untuk UAT')
    await expect(row).toContainText('verified')
    await expect(row).toContainText(/Rp\s*50/)
    const reconciliationRow = page.getByRole('row').filter({ hasText: invoice.invoice_code }).first()
    await expect(reconciliationRow).toContainText(/Rp\s*25/)
    await expect(reconciliationRow).toContainText('partial')
  })

  test('profile settings expose password change and reject an incorrect current password', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.goto('/admin/exploratory-uat?module=settings')
    await expect(page.getByRole('heading', { name: 'Profil & kebijakan jadwal UAT' })).toBeVisible()
    await page.getByLabel('Kata sandi saat ini').fill('Intentionally-wrong-synthetic-password')
    await page.getByLabel('Kata sandi baru', { exact: true }).fill('Replacement-Synthetic-Password-123')
    await page.getByLabel('Konfirmasi kata sandi baru', { exact: true }).fill('Replacement-Synthetic-Password-123')
    const profileResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/profile') && response.request().method() === 'PUT')
    await page.getByRole('button', { name: 'Ubah kata sandi' }).click()
    expect((await profileResponse).status()).toBe(422)
    await expect(page.getByRole('alert')).toContainText('Data tidak memenuhi validasi alur UAT.')
  })

  test('therapist and psychologist can manage their own profile, notification preference and UAT help', async ({ page }) => {
    await login(page, 'psikolog')
    await page.goto('/psikolog/account?tab=profile')
    await expect(page.getByRole('heading', { name: 'Akun & preferensi' })).toBeVisible()
    await expect(page.getByLabel('Nama tampilan')).toHaveValue(/.+/)
    await page.getByRole('button', { name: 'Notifikasi', exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Notifikasi dalam aplikasi' })).toBeVisible()
    const clinicalPreference = page.getByLabel('Dokumen klinis')
    await expect(clinicalPreference).toBeChecked()
    const categoryPreferenceResponse = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/notifications/preferences') && response.request().method() === 'PUT')
    await clinicalPreference.uncheck()
    expect((await categoryPreferenceResponse).status()).toBe(200)
    await expect(clinicalPreference).not.toBeChecked()
    const restoreCategoryPreference = page.waitForResponse(response => response.url().endsWith('/api/provisional-uat/notifications/preferences') && response.request().method() === 'PUT')
    await clinicalPreference.check()
    expect((await restoreCategoryPreference).status()).toBe(200)
    await page.getByRole('button', { name: 'Panduan', exact: true }).click()
    await expect(page.getByRole('heading', { name: 'Panduan eksplorasi UAT' })).toBeVisible()
    await expect(page.getByText(/Do not use UAT drafts for care decisions/i)).toBeVisible()

    await login(page, 'terapis')
    await page.goto('/terapis/account?tab=profile')
    await expect(page.getByRole('heading', { name: 'Akun & preferensi' })).toBeVisible()
    await page.getByRole('link', { name: 'Panduan', exact: true }).click()
    await expect(page).toHaveURL(/\/terapis\/account\?tab=help/)
    await expect(page.getByRole('heading', { name: 'Panduan eksplorasi UAT' })).toBeVisible()
    await page.getByRole('link', { name: 'Pengaturan', exact: true }).click()
    await expect(page).toHaveURL(/\/terapis\/account\?tab=profile/)
  })

  test('public and authentication screens pass WCAG serious/critical and responsive layout checks', async ({ page }) => {
    test.setTimeout(180_000)
    const routes = [
      '/', '/login', '/support', '/forgot-password', '/reset-password',
      '/pendaftaran/anak', '/pendaftaran/dewasa',
    ]
    for (const route of routes) {
      for (const viewport of [
        { width: 1280, height: 900 }, { width: 768, height: 1024 },
        { width: 390, height: 844 }, { width: 320, height: 740 },
      ]) {
        await page.setViewportSize(viewport)
        await page.goto(route)
        await expect(page.locator('body')).toBeVisible()
        await expectNoHorizontalOverflow(page, `${route} at ${viewport.width}px`)
        await expectNoSeriousA11yViolations(page, `${route} at ${viewport.width}px`)
      }
    }
  })

  test('public navigation and authentication controls follow visible keyboard order', async ({ page }) => {
    for (const route of ['/', '/login', '/support', '/forgot-password', '/reset-password']) {
      await page.goto(route)
      await expect(page.locator('main h1').first()).toBeVisible()
      const count = await page.evaluate(() => {
        const selector = 'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        const candidates = [...document.querySelectorAll<HTMLElement>(selector)].filter(element => element.tabIndex >= 0)
        candidates.forEach((element, index) => element.setAttribute('data-public-focus-audit', String(index)))
        return candidates.length
      })
      expect(count, `${route} exposes keyboard-reachable controls`).toBeGreaterThan(0)
      for (let index = 0; index < count; index++) {
        await page.keyboard.press('Tab')
        const active = page.locator(':focus')
        await expect(active, `${route} focus stop ${index}`).toHaveAttribute('data-public-focus-audit', String(index))
        expect(await active.evaluate(element => element.matches(':focus-visible')), `${route} focus stop ${index} is visible`).toBeTruthy()
      }
    }
  })

  test('admin UAT modules pass WCAG serious/critical and desktop/mobile layout checks', async ({ page }) => {
    test.setTimeout(240_000)
    await login(page, 'admin_klinik')
    const urls = ['/admin/exploratory-uat?module=overview', '/admin/exploratory-uat?module=patients', '/admin/exploratory-uat?module=practitioners', '/admin/exploratory-uat?module=appointments', '/admin/exploratory-uat?module=packages', '/admin/exploratory-uat?module=payments', '/admin/exploratory-uat?module=reminders', '/admin/exploratory-uat?module=reports', '/admin/exploratory-uat?module=imports', '/admin/exploratory-uat?module=settings', '/admin/exploratory-uat?module=notifications', '/admin/exploratory-uat?module=help']
    for (const url of urls) {
      for (const viewport of [{ width: 1280, height: 900 }, { width: 768, height: 1024 }, { width: 390, height: 844 }, { width: 320, height: 740 }]) {
        await page.setViewportSize(viewport)
        await page.goto(url)
        await expect(page.locator('main h1').first()).toBeVisible()
        const overflow = await page.evaluate(() => ({
          pageWidth: document.documentElement.scrollWidth,
          offenders: [...document.querySelectorAll('body *')].map(element => {
            const rect = element.getBoundingClientRect()
            return { tag: element.tagName, className: typeof element.className === 'string' ? element.className : '', right: Math.round(rect.right), width: Math.round(rect.width) }
          }).filter(item => item.right > window.innerWidth + 1).slice(0, 8),
        }))
        expect(overflow.pageWidth <= viewport.width, `${url} at ${viewport.width}px overflow: ${JSON.stringify(overflow)}`).toBeTruthy()
        await page.addScriptTag({ path: resolve(process.cwd(), 'e2e/axe.min.js') })
        const serious = await page.evaluate(async () => {
          const report = await (window as any).axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] } })
          return report.violations.filter((violation: any) => violation.impact === 'critical' || violation.impact === 'serious')
            .map((violation: any) => ({ id: violation.id, impact: violation.impact, nodes: violation.nodes.map((node: any) => ({ target: node.target, summary: node.failureSummary })) }))
        })
        expect(serious, `${url} at ${viewport.width}px`).toEqual([])
      }
    }
  })

  test('therapist and psychologist UAT modules pass WCAG serious/critical and desktop/mobile layout checks', async ({ page }) => {
    test.setTimeout(300_000)
    for (const workspace of [
      { role: 'terapis', urls: ['/terapis', '/terapis/schedule', '/terapis/forms', '/terapis/forms/FORM-014/preview', '/terapis/account?tab=profile'] },
      { role: 'psikolog', urls: ['/psikolog', '/psikolog/schedule', '/psikolog/forms', '/psikolog/forms/FORM-008/preview', '/psikolog/account?tab=profile'] },
    ]) {
      await login(page, workspace.role)
      for (const url of workspace.urls) {
        for (const viewport of [{ width: 1280, height: 900 }, { width: 768, height: 1024 }, { width: 390, height: 844 }, { width: 320, height: 740 }]) {
          await page.setViewportSize(viewport)
          await page.goto(url)
          await expect(page.locator('main h1').first()).toBeVisible()
          const overflow = await page.evaluate(() => ({
            pageWidth: document.documentElement.scrollWidth,
            offenders: [...document.querySelectorAll('body *')].map(element => {
              const rect = element.getBoundingClientRect()
              return { tag: element.tagName, className: typeof element.className === 'string' ? element.className : '', right: Math.round(rect.right), width: Math.round(rect.width) }
            }).filter(item => item.right > window.innerWidth + 1).slice(0, 8),
          }))
          expect(overflow.pageWidth <= viewport.width, `${workspace.role} ${url} at ${viewport.width}px overflow: ${JSON.stringify(overflow)}`).toBeTruthy()
          await page.addScriptTag({ path: resolve(process.cwd(), 'e2e/axe.min.js') })
          const serious = await page.evaluate(async () => {
            const report = await (window as any).axe.run(document, { runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'] } })
            return report.violations.filter((violation: any) => violation.impact === 'critical' || violation.impact === 'serious')
              .map((violation: any) => ({ id: violation.id, impact: violation.impact, nodes: violation.nodes.map((node: any) => ({ target: node.target, summary: node.failureSummary })) }))
          })
          expect(serious, `${workspace.role} ${url} at ${viewport.width}px`).toEqual([])
        }
      }
    }
  })

  test('admin can navigate the UAT module bar with keyboard focus and visible focus indication', async ({ page }) => {
    await login(page, 'admin_klinik')
    await page.goto('/admin/exploratory-uat?module=overview')
    const nav = page.getByRole('navigation', { name: 'Modul UAT' })
    const tabs = nav.getByRole('button')
    const expected = ['Ringkasan', 'Pasien & penugasan', 'Praktisi', 'Janji & kehadiran', 'Paket terapi', 'Pembayaran',
      'Pengingat', 'Laporan', 'Import sintetis', 'Pengaturan', 'Notifikasi', 'Panduan']
    await expect(tabs).toHaveCount(expected.length)
    await expect(tabs.first()).toBeEnabled()
    await tabs.first().focus()
    for (const label of expected.slice(1)) {
      await page.keyboard.press('Tab')
      const active = page.locator(':focus')
      await expect(active).toHaveText(label)
      const focusStyle = await active.evaluate(element => ({
        visible: element.matches(':focus-visible'),
        outlineStyle: getComputedStyle(element).outlineStyle,
        outlineWidth: getComputedStyle(element).outlineWidth,
      }))
      expect(focusStyle.visible, `${label} is visibly keyboard-focused`).toBeTruthy()
      expect(focusStyle.outlineStyle).not.toBe('none')
      expect(focusStyle.outlineWidth).not.toBe('0px')
      if (label === 'Janji & kehadiran') {
        await page.keyboard.press('Enter')
        await expect(nav.getByRole('button', { name: label })).toHaveAttribute('aria-current', 'page')
        await expect(page.getByRole('heading', { name: 'Janji & kehadiran sintetis', exact: true })).toBeVisible()
      }
    }
  })

  test('admin can tab through every visible control in all UAT modules in document order', async ({ page }) => {
    test.setTimeout(180_000)
    await login(page, 'admin_klinik')
    await page.goto('/admin/exploratory-uat?module=overview')
    const nav = page.getByRole('navigation', { name: 'Modul UAT' })
    const modules = ['Ringkasan', 'Pasien & penugasan', 'Praktisi', 'Janji & kehadiran', 'Paket terapi', 'Pembayaran',
      'Pengingat', 'Laporan', 'Import sintetis', 'Pengaturan', 'Notifikasi', 'Panduan']

    for (const [moduleIndex, label] of modules.entries()) {
      const tab = nav.getByRole('button', { name: label, exact: true })
      await tab.click()
      await expect(tab).toHaveAttribute('aria-current', 'page')
      await expect(page.locator('main h1').first()).toBeVisible()

      const focusableCount = await page.evaluate(() => {
        const selector = 'a[href],button,input:not([type="hidden"]),select,textarea,[tabindex]'
        const controls = Array.from(document.querySelectorAll<HTMLElement>(selector)).filter(element => {
          const style = getComputedStyle(element)
          return element.tabIndex >= 0 && !element.matches(':disabled') && style.display !== 'none'
            && style.visibility !== 'hidden' && element.getClientRects().length > 0
        })
        controls.forEach((element, index) => element.dataset.uatKeyboardAudit = String(index))
        return controls.length
      })
      expect(focusableCount, `${label} has keyboard reachable controls`).toBeGreaterThan(0)

      const controls = page.locator('[data-uat-keyboard-audit]')
      await controls.first().focus()
      await page.keyboard.press('Shift+Tab')
      await page.keyboard.press('Tab')
      for (let controlIndex = 0; controlIndex < focusableCount; controlIndex++) {
        if (controlIndex > 0) await page.keyboard.press('Tab')
        const active = page.locator(':focus')
        await expect(active).toHaveAttribute('data-uat-keyboard-audit', String(controlIndex))
        const focusStyle = await active.evaluate(element => ({
          visible: element.matches(':focus-visible'),
          outlineStyle: getComputedStyle(element).outlineStyle,
          outlineWidth: getComputedStyle(element).outlineWidth,
        }))
        expect(focusStyle.visible, `${label} control ${controlIndex} has visible keyboard focus`).toBeTruthy()
        expect(focusStyle.outlineStyle).not.toBe('none')
        expect(focusStyle.outlineWidth).not.toBe('0px')
      }
    }
  })

  test('public registration and every clinical draft form expose visible focus in document order', async ({ page }) => {
    test.setTimeout(120_000)
    await page.goto('/pendaftaran/anak')
    await expect(page.getByRole('heading', { name: 'Pendaftaran pasien anak' })).toBeVisible()
    const childFields = ['jmc-child_name', 'jmc-child_birth_place', 'jmc-child_birth_date', 'jmc-child_sex', 'jmc-child_address', 'jmc-child_school', 'jmc-child_grade']
    const orderedChildFields = childFields
    for (let index = 0; index < orderedChildFields.length; index++) {
      const field = page.locator(`#${orderedChildFields[index]}`)
      await field.focus()
      await expect(field).toBeFocused()
      expect(await field.evaluate(element => element.matches(':focus-visible')), `${orderedChildFields[index]} has visible keyboard focus`).toBeTruthy()
      if (index > 0) {
        const follows = await page.evaluate(([previousId, currentId]) => {
          const previous = document.getElementById(previousId)!
          const current = document.getElementById(currentId)!
          return Boolean(previous.compareDocumentPosition(current) & Node.DOCUMENT_POSITION_FOLLOWING)
        }, [orderedChildFields[index - 1], orderedChildFields[index]])
        expect(follows, `${orderedChildFields[index]} follows its predecessor in keyboard order`).toBeTruthy()
      }
    }
    await page.locator('#jmc-child_grade').focus()
    await page.keyboard.press('Tab')
    await expect(page.locator(':focus')).toHaveAccessibleName(/Kembali ke Beranda/)
    await page.keyboard.press('Tab')
    await expect(page.locator(':focus')).toHaveAccessibleName('Simpan draft')
    await page.keyboard.press('Tab')
    await expect(page.locator(':focus')).toHaveAccessibleName('Lanjut →')
    await page.keyboard.press('Enter')
    await expect(page.locator('#jmc-child_name')).toBeFocused()
    await expect(page.getByRole('heading', { name: 'Masukkan rincian identitas anak.' })).toBeVisible()

    await page.goto('/pendaftaran/dewasa')
    await expect(page.getByRole('heading', { name: 'Pendaftaran pasien dewasa' })).toBeVisible()
    const adultFields = ['adult_name', 'adult_birth_place', 'adult_birth_date', 'adult_address', 'adult_phone']
    for (let index = 0; index < adultFields.length; index++) {
      const field = page.locator(`#jmc-${adultFields[index]}`)
      await field.focus()
      await expect(field).toBeFocused()
      expect(await field.evaluate(element => element.matches(':focus-visible')), `${adultFields[index]} has visible keyboard focus`).toBeTruthy()
      if (index > 0) {
        const follows = await page.evaluate(([previousId, currentId]) => {
          const previous = document.getElementById(`jmc-${previousId}`)!
          const current = document.getElementById(`jmc-${currentId}`)!
          return Boolean(previous.compareDocumentPosition(current) & Node.DOCUMENT_POSITION_FOLLOWING)
        }, [adultFields[index - 1], adultFields[index]])
        expect(follows, `${adultFields[index]} follows its predecessor in keyboard order`).toBeTruthy()
      }
    }
    await page.locator('#jmc-adult_name').focus()
    for (const fieldId of adultFields.slice(1, 3)) {
      await page.keyboard.press('Tab')
      await expect(page.locator(':focus')).toHaveAttribute('id', `jmc-${fieldId}`)
      expect(await page.locator(':focus').evaluate(element => element.matches(':focus-visible')),
        `${fieldId} receives visible focus through real Tab navigation`).toBeTruthy()
    }
    let dateTabStops = 0
    while (dateTabStops < 5) {
      const focusedId = await page.evaluate(() => (document.activeElement as HTMLElement|null)?.id ?? '')
      if (focusedId === 'jmc-adult_address') break
      expect(focusedId, 'Tab stays within the native date control until moving to the next field')
        .toBe('jmc-adult_birth_date')
      await page.keyboard.press('Tab')
      dateTabStops++
    }
    expect(dateTabStops, 'Native date input advances to the next field within five Tab presses').toBeGreaterThan(0)
    await expect(page.locator('#jmc-adult_address')).toBeFocused()
    expect(await page.locator('#jmc-adult_address').evaluate(element => element.matches(':focus-visible')),
      'Tab navigation leaves the native date editor with visible focus on the next field').toBeTruthy()
    for (const fieldId of adultFields.slice(4)) {
      await page.keyboard.press('Tab')
      await expect(page.locator(':focus')).toHaveAttribute('id', `jmc-${fieldId}`)
      expect(await page.locator(':focus').evaluate(element => element.matches(':focus-visible')),
        `${fieldId} receives visible focus through real Tab navigation`).toBeTruthy()
    }
    await page.keyboard.press('Tab')
    await expect(page.locator(':focus')).toHaveAccessibleName(/Kembali ke Beranda/)

    await login(page, 'terapis')
    await page.goto('/terapis/schedule')
    await expect(page.getByRole('heading', { name: 'Jadwal & catatan sesi' })).toBeVisible()
    const visit = page.locator('.visit').filter({ hasText: /present|late/i }).first()
    const attendance = visit.getByRole('button', { name: 'Hadir', exact: true })
    await expect(attendance).toBeVisible()
    await attendance.focus()
    for (const name of ['Terlambat', 'Tidak hadir', 'Izin', 'Tidak hadir tanpa kabar', 'Alasan koreksi kehadiran', 'Jenis dokumen UAT']) {
      await page.keyboard.press('Tab')
      if (name === 'Alasan koreksi kehadiran') {
        await expect(page.locator(':focus')).toHaveAttribute('placeholder', 'Jelaskan alasan koreksi')
      } else {
        await expect(page.locator(':focus')).toHaveAccessibleName(name)
      }
      expect(await page.locator(':focus').evaluate(element => element.matches(':focus-visible')), `${name} has visible keyboard focus`).toBeTruthy()
    }
    await page.keyboard.press('Tab')
    const firstClinicalField = page.locator(':focus')
    expect(await firstClinicalField.evaluate(element => element.tagName !== 'BODY')).toBeTruthy()
    expect(await firstClinicalField.evaluate(element => element.matches(':focus-visible'))).toBeTruthy()

    const auditDraftFieldOrder = async (form: ReturnType<typeof page.locator>, kindLabel: string, expectedLabels: string[]) => {
      const count = await form.evaluate(element => {
        const selector = 'a[href],button,input:not([type="hidden"]),select,textarea,[tabindex]'
        const controls = Array.from(element.querySelectorAll<HTMLElement>(selector)).filter(control => {
          const style = getComputedStyle(control)
          return control.tabIndex >= 0 && !control.matches(':disabled') && style.display !== 'none'
            && style.visibility !== 'hidden' && control.getClientRects().length > 0
        })
        controls.forEach((control, index) => control.dataset.clinicalKeyboardAudit = String(index))
        return controls.length
      })
      expect(count, `${kindLabel} has visible keyboard controls`).toBeGreaterThan(0)
      const controls = form.locator('[data-clinical-keyboard-audit]')
      const renderedLabels = await controls.evaluateAll(elements => elements.map(element => {
        const label = element.closest('label')
        const directText = label && Array.from(label.childNodes).find(node => node.nodeType === Node.TEXT_NODE)?.textContent?.trim()
        return directText || (element as HTMLElement).innerText?.trim() || ''
      }))
      expect(renderedLabels, `${kindLabel} controls render in their intended sequence`).toEqual(expectedLabels)
      let previousPosition = -1
      for (let index = 0; index < count; index++) {
        const control = controls.nth(index)
        const position = await control.evaluate(element => {
          ;(element as HTMLElement).focus()
          return Array.from(element.ownerDocument.querySelectorAll('[data-clinical-keyboard-audit]')).indexOf(element)
        })
        expect(position, `${kindLabel} control ${index} follows document order`).toBeGreaterThan(previousPosition)
        previousPosition = position
        await expect(control).toBeFocused()
        const visibleFocus = await control.evaluate(element => element.matches(':focus-visible')
          && getComputedStyle(element).outlineStyle !== 'none' && getComputedStyle(element).outlineWidth !== '0px')
        expect(visibleFocus, `${kindLabel} control ${index} shows visible keyboard focus`).toBeTruthy()
      }
    }

    const therapistForm = page.locator('.visit').filter({ has: page.getByLabel('Jenis dokumen UAT') }).first().locator('form.draft')
    const therapistFields: Record<string, string[]> = {
      therapy_session_note: ['Jenis dokumen UAT', 'Ringkasan sesi sintetis', 'Rencana tindak lanjut sintetis', 'Simpan draft'],
      therapy_evaluation: ['Jenis dokumen UAT', 'Evaluation period start', 'Evaluation period end', 'Synthetic baseline summary',
        'Functional strengths', 'Progress since baseline', 'Barriers or support needs', 'Draft plan for review', 'Simpan draft'],
      therapy_daily_progress: ['Jenis dokumen UAT', 'Session focus', 'Intervention summary', 'Synthetic response observed',
        'Progress marker', 'Next step draft', 'Simpan draft'],
    }
    for (const kind of ['therapy_session_note', 'therapy_evaluation', 'therapy_daily_progress']) {
      await therapistForm.getByLabel('Jenis dokumen UAT').selectOption(kind)
      await auditDraftFieldOrder(therapistForm, `Therapist ${kind}`, therapistFields[kind])
    }

    await login(page, 'psikolog')
    await page.goto('/psikolog/schedule')
    await expect(page.getByRole('heading', { name: 'Jadwal & dokumen pemeriksaan' })).toBeVisible()
    const psychologistVisit = page.locator('.visit').filter({ hasText: /present|late/i }).first()
    await expect(psychologistVisit).toBeVisible()
    const psychologistForm = psychologistVisit.locator('form.draft')
    const psychologistFields: Record<string, string[]> = {
      psychology_observation: ['Jenis dokumen UAT', 'Synthetic examination context', 'Behavioral observation', 'Environmental context', 'Follow-up draft', 'Simpan draft'],
      psychology_progress_draft: ['Jenis dokumen UAT', 'Progress period', 'Support focus (synthetic)', 'Observed change', 'Synthetic participant response', 'Next review draft', 'Simpan draft'],
      psychology_case_draft: ['Jenis dokumen UAT', 'Examination context', 'Behavioral observations', 'Formulation draft for professional review',
        'Safety observation (synthetic)', 'Recommendations draft', 'Simpan draft'],
      psychology_referral_draft: ['Jenis dokumen UAT', 'Referral purpose', 'Summary for receiving professional', 'Requested follow-up', 'Simpan draft'],
    }
    for (const kind of ['psychology_observation', 'psychology_progress_draft', 'psychology_case_draft', 'psychology_referral_draft']) {
      await psychologistForm.getByLabel('Jenis dokumen UAT').selectOption(kind)
      await auditDraftFieldOrder(psychologistForm, `Psychologist ${kind}`, psychologistFields[kind])
    }
  })

  test('every child and adult registration step follows visible keyboard focus order', async ({ page }) => {
    const auditTabOrder = async (rootSelector: string, label: string) => {
      const root = page.locator(rootSelector)
      const count = await root.evaluate(element => {
        const candidates = Array.from(element.querySelectorAll<HTMLElement>(
          'a[href],button,input:not([type="hidden"]):not([type="file"]),select,textarea,[tabindex]'))
        const seenRadioGroups = new Set<string>()
        const controls = candidates.filter(control => {
          const style = getComputedStyle(control)
          if (control.tabIndex < 0 || control.matches(':disabled') || style.display === 'none'
            || style.visibility === 'hidden' || control.getClientRects().length === 0) return false
          if (control instanceof HTMLInputElement && control.type === 'radio') {
            if (seenRadioGroups.has(control.name)) return false
            seenRadioGroups.add(control.name)
          }
          return true
        })
        controls.forEach((control, index) => control.dataset.registrationFocusAudit = String(index))
        return controls.length
      })
      expect(count, `${label} exposes keyboard controls`).toBeGreaterThan(0)
      const controls = root.locator('[data-registration-focus-audit]')
      await page.keyboard.press('Tab')
      await controls.first().focus()
      for (let index = 0; index < count; index++) {
        const control = controls.nth(index)
        if (index > 0) {
          let attempts = 0
          while (await controls.nth(index - 1).evaluate(element => element === document.activeElement)
            && attempts < 5) {
            await page.keyboard.press('Tab')
            attempts++
          }
        }
        await expect(control, `${label} control ${index} receives keyboard focus`).toBeFocused()
        const visible = await control.evaluate(element => element.matches(':focus-visible')
          && getComputedStyle(element).outlineStyle !== 'none' && getComputedStyle(element).outlineWidth !== '0px')
        expect(visible, `${label} control ${index} displays visible focus`).toBeTruthy()
      }
    }

    await page.goto('/pendaftaran/anak')
    await page.getByLabel('Nama Lengkap Anak').fill('Keyboard UAT Child')
    await page.getByLabel('Tempat Lahir').fill('Kota Sintetis')
    await page.getByLabel('Tanggal Lahir').fill('2018-03-02')
    await page.getByLabel('Jenis Kelamin').selectOption('P')
    await page.getByLabel('Alamat Tempat Tinggal Saat Ini').fill('Alamat Sintetis')
    await page.locator('.form-step input[type="checkbox"]').check()
    await auditTabOrder('.form-step', 'Child identity step')
    await page.getByRole('button', { name: /Lanjut/ }).click()
    await page.getByLabel('Nama Orang Tua / Wali').fill('Wali Sintetis')
    await page.getByLabel('Hubungan dengan Anak').fill('Orang tua')
    await page.getByLabel('Nomor HP / WhatsApp').fill('081200000001')
    await auditTabOrder('.form-step', 'Child guardian step')
    await page.getByRole('button', { name: /Lanjut/ }).click()
    await page.getByLabel('Keluhan atau Kebutuhan Utama').fill('Catatan sintetis untuk uji keyboard.')
    await page.getByRole('radio', { name: 'Pernah', exact: true }).check()
    await page.getByLabel('Layanan yang Ingin Dituju').selectOption({ index: 1 })
    await auditTabOrder('.form-step', 'Child service step')
    await page.getByRole('button', { name: /Tarik & lepas berkas Anda/ }).focus()
    await page.keyboard.press('Tab')
    await expect(page.locator(':focus')).toHaveAccessibleName(/Kembali ke langkah sebelumnya/)
    await expect(page.locator('#supporting-files')).not.toBeFocused()
    await page.getByRole('button', { name: /Lanjut/ }).click()
    await auditTabOrder('.review-step', 'Child review step')

    await page.goto('/pendaftaran/dewasa')
    await page.getByLabel('Nama Lengkap').fill('Keyboard UAT Adult')
    await page.getByLabel('Tempat Lahir').fill('Kota Sintetis')
    await page.getByLabel('Tanggal Lahir').fill('1990-03-02')
    await page.getByLabel('Alamat Domisili Saat Ini').fill('Alamat Sintetis')
    await page.getByLabel('Nomor HP yang Dapat Dihubungi').fill('081200000002')
    await auditTabOrder('.form-step', 'Adult identity step')
    await page.getByRole('button', { name: /Lanjut/ }).click()
    await page.getByLabel('Kebutuhan yang Ingin Dikonsultasikan').fill('Catatan sintetis untuk uji keyboard.')
    await page.getByLabel('Layanan yang Ingin Ditanyakan').selectOption({ index: 1 })
    await auditTabOrder('.form-step', 'Adult service step')
    await page.getByRole('button', { name: /Lanjut/ }).click()
    await auditTabOrder('.review-step', 'Adult review step')
  })

  test('cross-role and cross-practitioner document access stays denied in the browser session', async ({ page, browser }) => {
    await login(page, 'terapis')
    const visits = ((await (await page.request.get('/api/provisional-uat/clinical/appointments')).json()).data as Array<{id:number;attendance:string|null}>)
    const visit = visits.find(row => row.attendance === 'present' || row.attendance === 'late')
    expect(visit, 'therapist has an attended synthetic assignment').toBeTruthy()
    const templates = ((await (await page.request.get('/api/provisional-uat/clinical/templates')).json()).data as Array<{code:string;version_id:number}>)
    const template = templates.find(row => row.code === 'UAT-THERAPY-NOTE')
    expect(template).toBeTruthy()
    const csrfResponse = await page.request.get('/sanctum/csrf-cookie')
    expect(csrfResponse.status()).toBe(204)
    const xsrf = (await page.context().cookies()).find(cookie => cookie.name === 'XSRF-TOKEN')
    expect(xsrf).toBeTruthy()
    const created = await page.request.post('/api/provisional-uat/clinical/documents', { data: {
      appointment_id: visit!.id, template_version_id: template!.version_id, document_kind: 'therapy_session_note',
      content: { session_summary: 'Draft sintetis untuk uji batas akses.', next_step: 'Tidak untuk penggunaan klinis.' },
    }, headers: { Accept:'application/json', 'X-XSRF-TOKEN': decodeURIComponent(xsrf!.value) } })
    expect(created.status()).toBe(201)
    const documentId = (await created.json()).data.id as number

    const psychologistContext = await browser.newContext({ baseURL: process.env.PLAYWRIGHT_BASE_URL ?? 'http://127.0.0.1:5174' })
    const psychologistPage = await psychologistContext.newPage()
    await login(psychologistPage, 'psikolog')
    const crossRead = ((await (await psychologistPage.request.get('/api/provisional-uat/clinical/documents')).json()).data as Array<{id:number}>)
    expect(crossRead.some(row => row.id === documentId)).toBeFalsy()
    const psychCsrfResponse = await psychologistPage.request.get('/sanctum/csrf-cookie')
    expect(psychCsrfResponse.status()).toBe(204)
    const psychXsrf = (await psychologistContext.cookies()).find(cookie => cookie.name === 'XSRF-TOKEN')
    expect(psychXsrf).toBeTruthy()
    const crossMutation = await psychologistPage.request.patch(`/api/provisional-uat/clinical/documents/${documentId}`, { data: {
      content: { session_summary: 'Percobaan akses lintas praktisi.', next_step: '' },
    }, headers: { Accept:'application/json', 'X-XSRF-TOKEN': decodeURIComponent(psychXsrf!.value) } })
    expect(crossMutation.status()).toBe(404)
    const adminPanel = await psychologistPage.request.get('/api/provisional-uat/imports')
    expect(adminPanel.status()).toBe(403)
    await psychologistPage.goto('/admin/exploratory-uat?module=payments')
    await expect(psychologistPage).toHaveURL(/\/psikolog$/)
    await psychologistContext.close()
  })

})
