import { expect, test, type Page } from '@playwright/test'
import { randomUUID } from 'node:crypto'

type Role = 'admin_klinik' | 'terapis' | 'psikolog' | null

const accounts = {
  admin_klinik: { email: 'admin@sitara.test', workspace: 'admin' },
  terapis: { email: 'terapis@sitara.test', workspace: 'tka' },
  psikolog: { email: 'psikolog@sitara.test', workspace: 'psychologist' },
} as const

const forms = [{
  code: 'FORM-001', title: 'Preliminary Anak', source: 'JMC source copy',
  source_sha256: 'synthetic-source-checksum', approval_status: 'SOURCE VERIFIED · NOT CLINICALLY APPROVED',
  fields: [{ key: 'patient_name', label: 'Nama Pasien', type: 'text', required: true, max_length: 120, source: 'Synthetic test mapping' }],
  excluded: {},
}]

const registration = {
  id: 401, status: 'PENDING_VERIFICATION', form_code: 'FORM-001', form_title: 'Preliminary Anak',
  answers: { patient_name: 'Synthetic Patient E2E' }, identity: { patient_name: 'Synthetic Patient E2E' },
  created_at: '2026-11-07T00:00:00Z', updated_at: '2026-11-07T00:00:00Z', rm_number: null,
}

async function mockApplication(page: Page, initialRole: Role = null) {
  let activeRole = initialRole
  let registrationAnswers = { ...registration.answers }
  const calls: Array<{ method: string; path: string; body: string }> = []

  await page.route('**/sanctum/csrf-cookie', route => route.fulfill({ status: 204, headers: { 'set-cookie': 'XSRF-TOKEN=synthetic; Path=/; SameSite=Lax' } }))
  await page.route('**/api/**', async route => {
    const request = route.request()
    const url = new URL(request.url())
    const path = url.pathname
    const body = request.postData() ?? ''
    calls.push({ method: request.method(), path, body })
    const user = activeRole ? { id: 1, email: accounts[activeRole].email, demo_workspace: accounts[activeRole].workspace } : null
    const json = (data: unknown, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(data) })

    if (path === '/api/auth/user') return user ? json({ user }) : json({ error: { status: 401, message: 'Unauthenticated' } }, 401)
    if (path === '/api/auth/login' && request.method() === 'POST') {
      const payload = JSON.parse(body) as { email?: string }
      const match = Object.entries(accounts).find(([, account]) => account.email === payload.email)
      if (!match) return json({ error: { status: 422, message: 'Invalid credentials' } }, 422)
      activeRole = match[0] as Exclude<Role, null>
      return json({ user: { id: 1, email: match[1].email, demo_workspace: match[1].workspace } })
    }
    if (path === '/api/auth/logout') { activeRole = null; return route.fulfill({ status: 204 }) }
    if (!activeRole) return json({ error: { status: 401, message: 'Unauthenticated' } }, 401)
    if (path === '/api/admin/access') {
      return json({ permissions: activeRole === 'admin_klinik' ? [
        'patients.registration.read', 'patients.registration.create', 'patients.registration.update',
      ] : [] })
    }
    if (path === '/api/admin/patient-registrations/forms') return activeRole === 'admin_klinik' ? json({ data: forms }) : json({ error: { status: 403 } }, 403)
    if (path === '/api/admin/patient-registrations' && request.method() === 'GET') return activeRole === 'admin_klinik' ? json({ data: [{ ...registration, patient_name: registrationAnswers.patient_name }] }) : json({ error: { status: 403 } }, 403)
    if (path === '/api/admin/patient-registrations/401' && request.method() === 'GET') return activeRole === 'admin_klinik' ? json({ data: { ...registration, answers: registrationAnswers, identity: registrationAnswers }, confirmation: { enabled: false, blockers: ['confirmation_disabled', 'identity_fields_not_approved', 'rm_format_not_approved_or_configured'] } }) : json({ error: { status: 403 } }, 403)
    if (path === '/api/admin/patient-registrations' && request.method() === 'POST') {
      const payload = JSON.parse(body) as { answers?: Record<string, string> }
      if (!payload.answers?.patient_name || payload.answers.patient_name === 'invalid') return json({ error: { status: 422, message: 'Validation failed' } }, 422)
      registrationAnswers = { patient_name: payload.answers.patient_name }
      return json({ data: { ...registration, id: 401, answers: registrationAnswers }, confirmation: { enabled: false, blockers: ['confirmation_disabled'] }, replayed: false }, 201)
    }
    if (path === '/api/admin/patient-registrations/401' && request.method() === 'PATCH') {
      const payload = JSON.parse(body) as { answers?: Record<string, string> }
      if (!payload.answers?.patient_name || payload.answers.patient_name === 'invalid') return json({ error: { status: 422, message: 'Validation failed' } }, 422)
      registrationAnswers = { ...registrationAnswers, ...payload.answers }
      return json({ data: { ...registration, answers: registrationAnswers, identity: registrationAnswers } })
    }
    if (path === '/api/admin/patient-registrations/401/confirm') return json({ error: { status: 503, message: 'Confirmation disabled' } }, 503)
    return json({ error: { status: 404, message: 'Not found' } }, 404)
  })
  return { calls, expire: () => { activeRole = null } }
}

async function login(page: Page, account: keyof typeof accounts) {
  await page.goto('/login')
  await page.getByLabel('Email').fill(accounts[account].email)
  await page.locator('#password').fill(`${randomUUID()}-Synthetic!`)
  await page.getByRole('button', { name: 'Masuk' }).click()
}

async function loginWithDisposablePassword(page: Page, account: keyof typeof accounts) {
  const password = process.env.FT04_TEST_ACCOUNT_PASSWORD
  if (!password) throw new Error('FT04_TEST_ACCOUNT_PASSWORD must be provided from the disposable test environment.')
  await page.goto('/login')
  await page.getByLabel('Email').fill(accounts[account].email)
  await page.locator('#password').fill(password)
  await page.getByRole('button', { name: 'Masuk' }).click()
}

test('Admin Klinik can log in, review/edit pending registration, and sees closed RM gate', async ({ page }) => {
  const { calls } = await mockApplication(page)
  await login(page, 'admin_klinik')
  await expect(page).toHaveURL(/\/preview\/admin$/)
  await page.goto('/admin/registrations')
  await expect(page.getByRole('heading', { name: 'Pendaftaran Pasien' })).toBeVisible()
  await expect(page.getByText('Synthetic Patient E2E')).toBeVisible()
  await page.getByRole('button', { name: /Synthetic Patient E2E/ }).click()
  await expect(page.getByText('Konfirmasi registrasi masih dinonaktifkan.')).toBeVisible()
  const confirm = page.getByRole('button', { name: 'Konfirmasi pendaftaran' })
  await expect(confirm).toBeDisabled()
  await confirm.click({ force: true })
  expect(calls.some(call => call.path.endsWith('/confirm'))).toBe(false)

  const name = page.getByLabel('Nama Pasien').last()
  await name.fill('invalid')
  await page.getByRole('button', { name: 'Simpan perubahan' }).click()
  await expect(page.getByRole('alert')).toContainText('Periksa kembali data formulir')
  await name.fill('Synthetic Patient Updated')
  await page.getByRole('button', { name: 'Simpan perubahan' }).click()
  await expect(page.getByText('Perubahan pendaftaran tersimpan.')).toBeVisible()
  await page.getByRole('button', { name: 'Keluar' }).click()
  await expect(page).toHaveURL(/\/login$/)
  expect(calls.filter(call => call.path === '/api/auth/logout')).toHaveLength(1)
  expect(calls.some(call => call.path.includes('password'))).toBe(false)
})

test('Admin Klinik intake has required-field validation and cannot issue RM from intake', async ({ page }) => {
  const { calls } = await mockApplication(page, 'admin_klinik')
  await page.goto('/admin/registrations')
  await page.getByRole('button', { name: 'Pendaftaran baru' }).click()
  const name = page.getByLabel('Nama Pasien')
  await expect(name).toHaveAttribute('required', '')
  await page.getByRole('button', { name: 'Simpan pendaftaran', exact: true }).click()
  await expect(page.getByRole('button', { name: 'Simpan pendaftaran', exact: true })).toBeVisible()
  expect(calls.some(call => call.method === 'POST' && call.path === '/api/admin/patient-registrations')).toBe(false)
  await name.fill('Synthetic New Registration')
  await page.getByRole('button', { name: 'Simpan pendaftaran', exact: true }).click()
  await expect(page.getByText('No. RM belum diterbitkan.')).toBeVisible()
  expect(calls.some(call => call.path.endsWith('/confirm'))).toBe(false)
})

test('Terapis dashboard, catalog, preview validation, unsaved warning, and restricted form boundary', async ({ page }) => {
  const { calls } = await mockApplication(page)
  await login(page, 'terapis')
  await expect(page).toHaveURL(/\/terapis$/)
  await expect(page.getByRole('heading', { name: 'Dashboard Terapis' })).toBeVisible()
  await page.getByRole('link', { name: 'Buka katalog' }).click()
  await expect(page.getByRole('heading', { name: 'Formulir Terapis' })).toBeVisible()
  await page.getByRole('link', { name: 'Buka preview lokal' }).first().click()
  await expect(page.getByText('Preview lokal saja.')).toBeVisible()
  const field = page.getByRole('textbox').first()
  await field.fill('Synthetic preview only')
  await expect(page.getByText('Perubahan belum disimpan.')).toBeVisible()
  await page.getByRole('button', { name: 'Validasi preview' }).click()
  await expect(page.getByText('Tidak ditemukan masalah pada field yang didukung. Ini bukan hasil verifikasi klinis.')).toBeVisible()
  expect(await page.evaluate(() => [localStorage.length, sessionStorage.length])).toEqual([0, 0])
  expect(calls.some(call => /clinical-documents|clinical_documents/.test(call.path))).toBe(false)
  await page.goto('/terapis/forms/FORM-015/preview')
  await expect(page.getByRole('heading', { name: 'Preview tidak tersedia' })).toBeVisible()
  await expect(page.getByText(/diblokir atau terbatas/)).toBeVisible()
})

test('Psikolog catalog keeps FORM-006 unsupported and external instruments unavailable', async ({ page }) => {
  await mockApplication(page)
  await login(page, 'psikolog')
  await expect(page).toHaveURL(/\/psikolog$/)
  await expect(page.getByRole('heading', { name: 'Dashboard Psikolog' })).toBeVisible()
  await page.getByRole('link', { name: 'Buka katalog' }).click()
  await expect(page.getByRole('heading', { name: 'Formulir Psikolog' })).toBeVisible()
  await page.goto('/psikolog/forms/FORM-006/preview')
  await expect(page.getByRole('heading', { name: 'Preview tidak tersedia' })).toBeVisible()
  await expect(page.getByText(/Schema hanya memuat struktur yang belum didukung/)).toBeVisible()
  await page.goto('/psikolog/forms/FORM-007/preview')
  await expect(page.getByRole('heading', { name: 'Preview tidak tersedia' })).toBeVisible()
  await expect(page.getByText(/Instrumen eksternal/)).toBeVisible()
})

test('Direct cross-role route access redirects and mobile layout remains within viewport', async ({ page }) => {
  await mockApplication(page)
  await login(page, 'terapis')
  await page.goto('/psikolog/forms')
  await expect(page).toHaveURL(/\/terapis$/)
  await page.goto('/terapis/forms')
  await page.setViewportSize({ width: 375, height: 812 })
  await expect(page.getByRole('heading', { name: 'Formulir Terapis' })).toBeVisible()
  const widths = await page.evaluate(() => ({ body: document.body.scrollWidth, viewport: document.documentElement.clientWidth }))
  expect(widths.body).toBeLessThanOrEqual(widths.viewport + 1)
  await page.keyboard.press('Tab')
  await expect(page.locator(':focus')).toBeVisible()
})

test('live disposable API: Admin Klinik intake stays pending with RM gate closed and logout ends session', async ({ page }) => {
  test.skip(!process.env.FT04_TEST_ACCOUNT_PASSWORD, 'Requires explicitly provisioned accounts on an isolated disposable PostgreSQL database.')
  await loginWithDisposablePassword(page, 'admin_klinik')
  await expect(page).toHaveURL(/\/preview\/admin$/)
  await page.goto('/admin/registrations')
  await expect(page.getByRole('heading', { name: 'Pendaftaran Pasien' })).toBeVisible()
  await page.getByRole('button', { name: 'Pendaftaran baru' }).click()
  const field = page.getByLabel(/Nama Lengkap/)
  await field.fill(`Synthetic FT04 ${randomUUID()}`)
  await page.getByRole('button', { name: 'Simpan pendaftaran', exact: true }).click()
  await expect(page.getByText('Pendaftaran tersimpan dan masuk antrean pemeriksaan.')).toBeVisible()
  await expect(page.getByText('No. RM belum diterbitkan.')).toBeVisible()
  await expect(page.getByRole('button', { name: 'Konfirmasi pendaftaran' })).toBeDisabled()
  expect(await page.evaluate(() => [localStorage.length, sessionStorage.length])).toEqual([0, 0])
  await page.getByRole('button', { name: 'Keluar' }).click()
  await expect(page).toHaveURL(/\/login$/)
  await page.goto('/api/auth/user')
  await expect(page.getByText(/Unauthenticated|"status":401/)).toBeVisible()
})

test('expired session is rechecked on focus and protected page returns to login', async ({ page }) => {
  const { expire } = await mockApplication(page)
  await login(page, 'terapis')
  await expect(page).toHaveURL(/\/terapis$/)
  expire()
  await page.evaluate(() => window.dispatchEvent(new Event('focus')))
  await expect(page).toHaveURL(/\/login\?/)
  expect(new URL(page.url()).searchParams.get('expired')).toBe('1')
})
