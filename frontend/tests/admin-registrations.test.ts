// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import AdminRegistrations from '../src/views/AdminRegistrations.vue'

const localUatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
const { route, replace } = vi.hoisted(() => ({ route: { query: {} as Record<string, string> }, replace: vi.fn() }))
vi.mock('vue-router', () => ({ useRoute: () => route, useRouter: () => ({ replace }) }))

const form = {
  code: 'FORM-001', title: 'Preliminary Anak', source: 'synthetic://form-001', source_sha256: 'a'.repeat(64),
  approval_status: 'SOURCE VERIFIED; FORM APPROVAL NOT VERIFIED', required_fields: [], excluded: {},
  fields: [{ key: 'child_full_name', label: 'Nama lengkap', source: 'PDF p.1; identitas', type: 'text', required: false, max_length: 255 }],
}
const pending = { id: 11, status: 'PENDING_VERIFICATION', form_code: 'FORM-001', form_title: form.title,
  answers: { child_full_name: 'Synthetic Child' }, identity: { patient_name: 'Synthetic Child' }, created_at: '2026-11-06T00:00:00Z', updated_at: '2026-11-06T00:00:00Z', rm_number: null }
const gate = { enabled: false, blockers: ['confirmation_disabled', 'identity_fields_not_approved', 'required_identity_fields_not_configured', 'rm_format_not_approved_or_configured'] }

function jsonResponse(status: number, body: unknown): Response {
  return { ok: status >= 200 && status < 300, status, json: async () => body } as Response
}

function mountPage() {
  return mount(AdminRegistrations, { global: { stubs: {
    AppLayout: { template: '<div><slot /></div>', props: ['workspace'] },
    AppButton: { template: '<button :type="type" :disabled="disabled"><slot /></button>', props: ['type', 'disabled'] },
    StateMessage: { template: '<div :role="role"><slot /></div>', props: ['kind', 'role'] },
  } } })
}

function defaultFetch(path: string, init?: RequestInit): Response {
  if (path.startsWith('/api/admin/patient-registrations?')) return jsonResponse(200, { data: [{ ...pending, patient_name: 'Synthetic Child' }], meta: { current_page: 1, last_page: 3, total: 41 } })
  if (path === '/api/admin/patient-registrations/forms') return jsonResponse(200, { data: [form] })
  if (path === '/api/admin/patient-registrations') return jsonResponse(200, { data: [{ ...pending, patient_name: 'Synthetic Child' }], meta: { current_page: 1, last_page: 1, total: 1 } })
  if (path === '/api/admin/patient-registrations/11') return jsonResponse(200, { data: pending, confirmation: gate })
  if (path === '/sanctum/csrf-cookie') return jsonResponse(204, null)
  if (path === '/api/admin/patient-registrations/11' && init?.method === 'PATCH') return jsonResponse(200, { data: pending })
  return jsonResponse(404, { error: { status: 404 } })
}

describe('Admin Klinik patient registrations', () => {
  afterEach(() => {
    route.query = {}
    replace.mockClear()
    vi.unstubAllGlobals()
  })

  it('opens a filtered registration and clears the detail link on close', async () => {
    route.query = { status: 'PENDING_VERIFICATION', registration: '11' }
    const fetch = vi.fn((input: RequestInfo | URL) => Promise.resolve(defaultFetch(String(input))))
    vi.stubGlobal('fetch', fetch)
    const wrapper = mountPage()
    await flushPromises()
    expect(wrapper.get('[aria-selected="true"]').text()).toContain('Perlu diperiksa')
    expect(fetch.mock.calls.map(([url]) => url)).toContain('/api/admin/patient-registrations/11')
    expect(wrapper.get('.registration-drawer').text()).toContain('Synthetic Child')
    await wrapper.get('.registration-drawer button[aria-label="Tutup"]').trigger('click')
    expect(replace).toHaveBeenCalledWith({ query: { status: 'PENDING_VERIFICATION' } })
    expect(wrapper.find('.registration-drawer').exists()).toBe(false)
    wrapper.unmount()
  })

  it('keeps the list available if a linked registration no longer exists', async () => {
    route.query = { registration: '999' }
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL) => Promise.resolve(defaultFetch(String(input)))))
    const wrapper = mountPage()
    await flushPromises()
    expect(wrapper.text()).toContain('Pendaftaran ini tidak ditemukan.')
    expect(wrapper.get('tbody').text()).toContain('Synthetic Child')
    wrapper.unmount()
  })

  it('never issues an official RM; local UAT may create a DEMO patient without one', async () => {
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL, init?: RequestInit) => Promise.resolve(defaultFetch(String(input), init))))
    const wrapper = mountPage()
    await flushPromises()
    expect(wrapper.get('tbody').text()).toContain('Perlu diperiksa')
    expect(wrapper.text()).toContain('Synthetic Child')
    expect(wrapper.text()).toContain('41')
    expect(wrapper.get('[aria-current="page"]').text()).toBe('1')
    expect(wrapper.get('[aria-label="Halaman 3"]').text()).toBe('3')

    await wrapper.get('.inspect-button').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain(localUatEnabled ? 'Konfirmasi membuat pasien DEMO tanpa No. RM resmi.' : 'No. RM belum diterbitkan.')
    if (!localUatEnabled) {
      expect(wrapper.text()).toContain('Kolom identitas pasien belum disetujui.')
      expect(wrapper.text()).toContain('Pengaturan nomor rekam medis belum lengkap.')
    }
    expect(wrapper.text()).not.toContain('No. RM:')
    const confirm = wrapper.findAll('button').find(button => button.text() === (localUatEnabled ? 'Buat pasien DEMO' : 'Buat pasien baru'))
    expect(confirm).toBeDefined()
    expect(confirm?.attributes('disabled') !== undefined).toBe(!localUatEnabled)
  })

  it('uses numbered pages and resets to page one after changing the page size', async () => {
    const total = 22
    const fetch = vi.fn((input: RequestInfo | URL) => {
      const path = String(input)
      if (!path.startsWith('/api/admin/patient-registrations?')) {
        return Promise.resolve(defaultFetch(path))
      }
      const query = new URL(path, 'http://localhost').searchParams
      const page = Number(query.get('page'))
      const pageSize = Number(query.get('per_page'))
      const offset = (page - 1) * pageSize
      const data = Array.from({ length: Math.min(pageSize, total - offset) }, (_, index) => {
        const id = total - offset - index
        return { ...pending, id, patient_name: `Pendaftar ${id}` }
      })
      return Promise.resolve(jsonResponse(200, {
        data, meta: { current_page: page, last_page: Math.ceil(total / pageSize), total },
      }))
    })
    vi.stubGlobal('fetch', fetch)
    const wrapper = mountPage()
    await flushPromises()
    const summary = wrapper.get('.table-footer [role="status"]')
    expect(wrapper.findAll('tbody tr')).toHaveLength(10)
    expect(summary.text()).toBe('Menampilkan 1–10 dari 22 pendaftaran')

    await wrapper.get('[aria-label="Halaman 2"]').trigger('click')
    await flushPromises()
    expect(summary.text()).toBe('Menampilkan 11–20 dari 22 pendaftaran')
    expect(wrapper.get('[aria-current="page"]').text()).toBe('2')

    await wrapper.get('.table-footer select').setValue('5')
    await flushPromises()
    expect(wrapper.findAll('tbody tr')).toHaveLength(5)
    expect(summary.text()).toBe('Menampilkan 1–5 dari 22 pendaftaran')
    expect(wrapper.get('[aria-current="page"]').text()).toBe('1')

    await wrapper.get('[aria-label="Halaman 5"]').trigger('click')
    await flushPromises()
    expect(fetch.mock.lastCall?.[0]).toContain('page=5&per_page=5')
    expect(summary.text()).toBe('Menampilkan 21–22 dari 22 pendaftaran')
    expect(wrapper.get('[aria-label="Halaman berikutnya"]').attributes('disabled')).toBeDefined()
    wrapper.unmount()
  })

  it('saves edits to a pending registration through the update endpoint', async () => {
    const calls: Array<{ path: string; method: string }> = []
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
      const path = String(input), method = init?.method ?? 'GET'
      calls.push({ path, method })
      if (method === 'PATCH') return Promise.resolve(jsonResponse(200, { data: { ...pending, answers: { child_full_name: 'Updated Synthetic Child' }, identity: { patient_name: 'Updated Synthetic Child' } } }))
      return Promise.resolve(defaultFetch(path, init))
    }))
    const wrapper = mountPage()
    await flushPromises()
    await wrapper.get('.inspect-button').trigger('click')
    await flushPromises()
    await wrapper.get('.edit-registration').trigger('click')
    await wrapper.get('#edit-child_full_name').setValue('Updated Synthetic Child')
    await wrapper.get('.drawer-edit-form').trigger('submit')
    await flushPromises()
    expect(calls).toContainEqual({ path: '/api/admin/patient-registrations/11', method: 'PATCH' })
    expect(wrapper.text()).toContain('Perubahan pendaftaran tersimpan.')
  })

  it('shows server validation errors when intake submission is rejected', async () => {
    vi.stubGlobal('crypto', { randomUUID: () => 'synthetic-key-0001' })
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
      const path = String(input)
      if (path === '/api/admin/patient-registrations' && init?.method === 'POST') return Promise.resolve(jsonResponse(422, { error: { status: 422 } }))
      return Promise.resolve(defaultFetch(path, init))
    }))
    const wrapper = mountPage()
    await flushPromises()
    await wrapper.get('button').trigger('click')
    await wrapper.get('.registration-modal form').trigger('submit')
    await flushPromises()
    expect(wrapper.get('[role="alert"]').text()).toContain('Ada kolom yang tidak didukung atau pilihan tidak valid.')
  })

  it('preserves an existing free-form choice and sends only edited answers', async () => {
    const childForm = {
      ...form,
      fields: [...form.fields, { ...form.fields[0], key: 'child_religion', label: 'Agama' },
        { ...form.fields[0], key: 'child_sex', label: 'Jenis Kelamin' }],
    }
    const stored = { ...pending, answers: { ...pending.answers, child_religion: 'Nilai lama' } }
    const payloads: unknown[] = []
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
      const path = String(input)
      if (path.endsWith('/forms')) return Promise.resolve(jsonResponse(200, { data: [childForm] }))
      if (init?.method === 'PATCH') {
        payloads.push(JSON.parse(String(init.body)))
        return Promise.resolve(jsonResponse(422, {}))
      }
      if (path.endsWith('/11')) return Promise.resolve(jsonResponse(200, { data: stored, confirmation: gate }))
      return Promise.resolve(defaultFetch(path, init))
    }))
    const wrapper = mountPage()
    await flushPromises()
    await wrapper.get('.inspect-button').trigger('click')
    await flushPromises()
    await wrapper.get('#edit-registration-action').trigger('click')
    const other = wrapper.get<HTMLInputElement>('#edit-other-child_religion')
    expect(other.element.value).toBe('Nilai lama')
    await other.setValue('Jawaban baru')
    await wrapper.get('.drawer-close').trigger('click')
    await wrapper.get('#edit-registration-action').trigger('click')
    expect(wrapper.get<HTMLInputElement>('#edit-other-child_religion').element.value).toBe('Nilai lama')
    await wrapper.get('#edit-child_sex').setValue('P')
    await wrapper.get('.drawer-edit-form').trigger('submit')
    await flushPromises()
    expect(payloads).toEqual([{ answers: { child_sex: 'P' } }])
    expect(wrapper.get('#edit-child_sex').element).toHaveProperty('value', 'P')
    expect(wrapper.get('[role="alert"]').text()).toContain('pilihan tidak valid')
    wrapper.unmount()
  })

  it('uses the same choices in new registrations and clears them when switching form', async () => {
    const childForm = {
      ...form,
      fields: [
        ...form.fields,
        { ...form.fields[0], key: 'child_nationality', label: 'Kewarganegaraan' },
        { ...form.fields[0], key: 'child_address', label: 'Alamat Tempat Tinggal (saat ini)' },
      ],
    }
    const adultForm = {
      ...form,
      code: 'FORM-002',
      fields: [
        { ...form.fields[0], key: 'sex', label: 'Jenis Kelamin', options: ['L', 'P'] },
        { ...form.fields[0], key: 'religion', label: 'Agama' },
      ],
    }
    const payloads: unknown[] = []
    vi.stubGlobal('crypto', { randomUUID: () => 'synthetic-key-0001' })
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL, init?: RequestInit) => {
      const path = String(input)
      if (path.endsWith('/forms')) return Promise.resolve(jsonResponse(200, { data: [childForm, adultForm] }))
      if (init?.method === 'POST') {
        payloads.push(JSON.parse(String(init.body)))
        return Promise.resolve(jsonResponse(422, {}))
      }
      return Promise.resolve(defaultFetch(path, init))
    }))
    const wrapper = mountPage()
    await flushPromises()
    await wrapper.get('#input-registration-action').trigger('click')
    expect(wrapper.get('label[for="intake-child_full_name"]').text()).toBe('Nama lengkap')
    expect(wrapper.get('#intake-child_full_name').attributes('aria-describedby')).toBe('intake-name-note')
    expect(wrapper.get('#intake-name-note').text()).toBe('Gunakan huruf kapital untuk nama lengkap.')
    expect(wrapper.get('label[for="intake-child_address"]').text()).toMatch(/^Alamat domisili$/i)
    await wrapper.get('#intake-child_nationality').setValue('__other__')
    await wrapper.get('#intake-other-child_nationality').setValue('Negara demo')
    await wrapper.get('#intake-form').setValue('FORM-002')
    expect(wrapper.find('#intake-other-child_nationality').exists()).toBe(false)
    expect(wrapper.get('#intake-sex').text()).toContain('Perempuan')
    expect(wrapper.get('#intake-sex').text()).not.toContain('Lainnya')
    await wrapper.get('#intake-sex').setValue('P')
    await wrapper.get('#intake-religion').setValue('__other__')
    expect(wrapper.get<HTMLInputElement>('#intake-other-religion').element.value).toBe('')
    await wrapper.get('#intake-other-religion').setValue('Pilihan demo')
    await wrapper.get('.registration-modal form').trigger('submit')
    await flushPromises()
    expect(payloads).toEqual([{ form_code: 'FORM-002', answers: { sex: 'P', religion: 'Pilihan demo' } }])
    wrapper.unmount()
  })

  it('shows loading state while registration requests are pending', async () => {
    const releases: Array<() => void> = []
    vi.stubGlobal('fetch', vi.fn(() => new Promise<Response>(resolve => {
      releases.push(() => resolve(jsonResponse(200, {
        data: [], meta: { current_page: 1, last_page: 1, total: 0 },
      })))
    })))
    const wrapper = mountPage()
    await wrapper.vm.$nextTick()
    expect(wrapper.get('[aria-live="polite"]').text()).toContain('Memuat pendaftaran')
    releases.forEach(release => release())
    await flushPromises()
  })

  it('shows an authorization error when the server denies registration access', async () => {
    vi.stubGlobal('fetch', vi.fn(() => Promise.resolve(jsonResponse(403, { error: { status: 403 } }))))
    const wrapper = mountPage()
    await flushPromises()
    expect(wrapper.get('[role="alert"]').text()).toContain('Akses Admin Klinik diperlukan')
  })
})
