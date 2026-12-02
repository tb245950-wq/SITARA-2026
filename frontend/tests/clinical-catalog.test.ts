// @vitest-environment happy-dom
import { describe, expect, it, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ClinicalFormRenderer from '../src/components/ClinicalFormRenderer.vue'
import { catalogEntry, catalogForRole, catalogPreviewTemplate, loadRoleSchemas } from '../src/clinicalForms/catalog'
import { isPreviewableDraft, isRenderableTemplate, validateClinicalPayload } from '../src/clinicalForms/schema'

describe('role-specific clinical form catalog', () => {
  it('separates therapist and psychologist forms by registry role', () => {
    expect(catalogForRole('terapis').map(entry => entry.code)).toEqual([
      'FORM-009', 'FORM-010', 'FORM-011', 'FORM-012', 'FORM-013', 'FORM-014', 'FORM-015', 'FORM-016', 'FORM-017A', 'FORM-017B',
    ])
    expect(catalogForRole('psikolog').map(entry => entry.code)).toEqual(['FORM-003', 'FORM-004', 'FORM-005', 'FORM-006', 'FORM-007', 'FORM-008'])
  })

  it('labels source and approval states separately and keeps blocked or restricted entries non-previewable', async () => {
    const adultPsych = catalogEntry('FORM-005', 'psikolog')!
    const psychSchemas = await loadRoleSchemas('psikolog')
    const draft = catalogPreviewTemplate(adultPsych, psychSchemas[adultPsych.code])
    expect(adultPsych.sourceSha256).toBe((psychSchemas[adultPsych.code] as Record<string, unknown>)['x-source-sha256'])
    expect(adultPsych.clinicalApproval).toBe('unapproved')
    expect(adultPsych.sourceSha256).toMatch(/^[a-f0-9]{64}$/)
    expect(adultPsych.sourceRevisionStatus).toContain('revisi kanonik JMC belum diverifikasi')
    expect(draft.template?.approval_status).toBe('unapproved')
    expect(draft.template?.activation_eligible).toBe(false)
    expect(isPreviewableDraft(draft.template)).toBe(true)
    expect(isRenderableTemplate(draft.template)).toBe(false)

    for (const [code, role, state] of [
      ['FORM-015', 'terapis', 'blocked'], ['FORM-007', 'psikolog', 'restricted'], ['FORM-017A', 'terapis', 'restricted'], ['FORM-017B', 'terapis', 'restricted'],
    ] as const) {
      const entry = catalogEntry(code, role)!
      expect(entry.availability).toBe(state)
      expect(catalogPreviewTemplate(entry).template).toBeNull()
    }
    expect(Object.keys(psychSchemas)).not.toContain('FORM-007')
    expect(Object.keys(await loadRoleSchemas('terapis'))).not.toContain('FORM-017A')
  })

  it('renders only schema-supported fields and identifies unsupported repeated structures', async () => {
    const therapySchemas = await loadRoleSchemas('terapis')
    const psychSchemas = await loadRoleSchemas('psikolog')
    const occupational = catalogPreviewTemplate(catalogEntry('FORM-009', 'terapis')!, therapySchemas['FORM-009'])
    expect(occupational.template).not.toBeNull()
    expect(Object.keys(occupational.template!.field_schema)).toContain('patient_name')
    expect(occupational.unsupported.length).toBeGreaterThan(0)
    const followUp = catalogPreviewTemplate(catalogEntry('FORM-006', 'psikolog')!, psychSchemas['FORM-006'])
    expect(followUp.template).toBeNull()
    expect(followUp.unsupported.length).toBeGreaterThan(0)
  })

  it('keeps preview input in component memory, validates draft fields, and does not call persistence', async () => {
    const psychSchemas = await loadRoleSchemas('psikolog')
    const template = catalogPreviewTemplate(catalogEntry('FORM-003', 'psikolog')!, psychSchemas['FORM-003']).template!
    const fetchSpy = vi.fn()
    vi.stubGlobal('fetch', fetchSpy)
    const wrapper = mount(ClinicalFormRenderer, {
      props: { template, previewMode: true, modelValue: {}, errors: {} },
    })
    try {
      expect(wrapper.text()).toContain('DRAFT · BELUM DISETUJUI')
      expect(wrapper.text()).toContain('Jangan masukkan data pasien')
      const firstField = Object.keys(template.field_schema)[0]!
      await wrapper.get(`#${template.code}-${firstField}`).setValue('synthetic preview value')
      expect(wrapper.emitted('update:modelValue')?.at(-1)?.[0]).toMatchObject({ [firstField]: 'synthetic preview value' })
      expect(validateClinicalPayload(template, { [firstField]: { invalid: true } })[firstField]).toContain('Value does not match the approved field type.')
      expect(fetchSpy).not.toHaveBeenCalled()
      expect(window.localStorage.length).toBe(0)
      expect(window.sessionStorage.length).toBe(0)
    } finally {
      wrapper.unmount()
      vi.unstubAllGlobals()
    }
  })

  it('warns before leaving with unsaved preview values and removes the warning on close', async () => {
    const schemas = await loadRoleSchemas('terapis')
    const template = catalogPreviewTemplate(catalogEntry('FORM-009', 'terapis')!, schemas['FORM-009']).template!
    const wrapper = mount(ClinicalFormRenderer, { props: { template, previewMode: true, modelValue: {}, errors: {} } })
    try {
      await wrapper.setProps({ modelValue: { patient_name: 'Synthetic only' } })
      const warning = new Event('beforeunload', { cancelable: true })
      window.dispatchEvent(warning)
      expect(warning.defaultPrevented).toBe(true)
    } finally {
      wrapper.unmount()
    }
    const afterClose = new Event('beforeunload', { cancelable: true })
    window.dispatchEvent(afterClose)
    expect(afterClose.defaultPrevented).toBe(false)
  })

  it('rejects a malformed or active-looking draft from the preview renderer', () => {
    const source = { $schema: 'local-synthetic', type: 'object', properties: { note: { type: 'string', title: 'Synthetic note', 'x-source-locator': 'Section' } }, required: [] }
    const template = catalogPreviewTemplate(catalogEntry('FORM-009', 'terapis')!, source).template!
    expect(isPreviewableDraft({ ...template, activation_eligible: true })).toBe(false)
    expect(isPreviewableDraft({ ...template, status: 'active', approval_status: 'approved' })).toBe(false)
  })
})
