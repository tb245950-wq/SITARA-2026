// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils'
import { afterEach, describe, expect, it, vi } from 'vitest'
import AdminRegistrations from '../src/views/AdminRegistrations.vue'

const localUatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
vi.mock('vue-router', () => ({ useRoute: () => ({ query: {} }) }))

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
  afterEach(() => vi.unstubAllGlobals())

  it('never issues an official RM; local UAT may create a DEMO patient without one', async () => {
    vi.stubGlobal('fetch', vi.fn((input: RequestInfo | URL, init?: RequestInit) => Promise.resolve(defaultFetch(String(input), init))))
    const wrapper = mountPage()
    await flushPromises()
    expect(wrapper.text()).toContain('Menunggu verifikasi')
    expect(wrapper.text()).toContain('Synthetic Child')
    expect(wrapper.text()).toContain('41')
    expect(wrapper.text()).toContain('1 / 3')

    await wrapper.get('.inspect-button').trigger('click')
    await flushPromises()
    expect(wrapper.text()).toContain(localUatEnabled ? 'Konfirmasi membuat pasien DEMO tanpa No. RM resmi.' : 'No. RM belum diterbitkan.')
    if (!localUatEnabled) {
      expect(wrapper.text()).toContain('Persetujuan field identitas belum tersedia.')
      expect(wrapper.text()).toContain('Format resmi No. RM belum disetujui dan dikonfigurasi.')
    }
    expect(wrapper.text()).not.toContain('No. RM:')
    const confirm = wrapper.findAll('button').find(button => button.text() === (localUatEnabled ? 'Buat pasien DEMO' : 'Buat pasien baru'))
    expect(confirm).toBeDefined()
    expect(confirm?.attributes('disabled') !== undefined).toBe(!localUatEnabled)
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
    expect(wrapper.text()).toContain('Perubahan data administratif tersimpan.')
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

  it('shows loading state while registration requests are pending', async () => {
    const releases: Array<() => void> = []
    vi.stubGlobal('fetch', vi.fn(() => new Promise<Response>(resolve => {
      releases.push(() => resolve(jsonResponse(200, { data: [] })))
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
