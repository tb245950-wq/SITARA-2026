import { describe, expect, it } from 'vitest'
import { createSSRApp } from 'vue'
import { renderToString } from 'vue/server-renderer'
import ClinicalFormRenderer from '../src/components/ClinicalFormRenderer.vue'
import { getFormProgress, groupFieldsBySection, isRenderableTemplate, validateClinicalPayload, type ClinicalFormTemplate } from '../src/clinicalForms/schema'

const template: ClinicalFormTemplate = {
  code: 'FORM-SYNTHETIC',
  name: 'Synthetic test form',
  version: 'reviewed-v1',
  status: 'active',
  approval_status: 'approved',
  patient_category: 'adult',
  service_category: 'synthetic',
  sections: ['Context', 'Assessment', 'Measures'],
  allowed_roles: ['synthetic_reviewer'],
  required_appointment_context: false,
  signature_requirement: 'required',
  source_reference: 'Synthetic unit-test template',
  validation_schema: { server_owned: true },
  field_schema: {
    patient_reference: { label: 'Patient reference', type: 'text', required: true, section: 'Context', max_length: 50 },
    score: { label: 'Score', type: 'number', required: false, section: 'Assessment', min: 0, max: 10 },
    service: { label: 'Service', type: 'select', required: false, options: ['OT', 'Speech'], section: 'Assessment' },
    response: { label: 'Response', type: 'radio', required: false, options: ['Yes', 'No'], section: 'Assessment' },
    supports: { label: 'Supports', type: 'checkbox', required: false, options: ['Visual', 'Verbal'], section: 'Assessment' },
    observations: {
      label: 'Observations', type: 'repeatable_group', required: false, section: 'Assessment',
      items: { note: { label: 'Note', type: 'clinical_notes', required: true } },
    },
    measures: {
      label: 'Measures', type: 'structured_table', required: false, section: 'Measures',
      items: { amount: { label: 'Amount', type: 'number', required: true } },
    },
  },
}

describe('clinical template render guard', () => {
  it('keeps proposed and malformed templates out of the renderer', () => {
    expect(isRenderableTemplate({ ...template, status: 'proposed' })).toBe(false)
    expect(isRenderableTemplate({ ...template, approval_status: 'unapproved' })).toBe(false)
    expect(isRenderableTemplate({ ...template, field_schema: { value: { label: 'Value', type: 'arbitrary', required: true } } })).toBe(false)
    expect(isRenderableTemplate({ ...template, field_schema: { value: { label: 'Value', type: 'text', required: true, section: 'Unknown' } } })).toBe(false)
  })

  it('accepts a server-approved field schema and groups fields by reviewed section', () => {
    expect(isRenderableTemplate(template)).toBe(true)
    expect(groupFieldsBySection(template).map(section => [section.name, section.fields.map(([key]) => key)])).toEqual([
      ['Context', ['patient_reference']],
      ['Assessment', ['score', 'service', 'response', 'supports', 'observations']],
      ['Measures', ['measures']],
    ])
  })

  it('validates required, text, number, select, radio, and checkbox values', () => {
    const missing = validateClinicalPayload(template, {})
    expect(missing.patient_reference).toContain('This field is required.')

    const invalid = validateClinicalPayload(template, {
      patient_reference: 'x'.repeat(51), score: 11, service: 'Unknown', response: 'Maybe', supports: ['Visual', 'Unknown'],
    })
    expect(invalid.patient_reference).toContain('Value exceeds the maximum length.')
    expect(invalid.score).toContain('Value exceeds the maximum.')
    expect(invalid.service).toContain('Value does not match the approved field type.')
    expect(invalid.response).toContain('Value does not match the approved field type.')
    expect(invalid.supports).toContain('Value does not match the approved field type.')
  })

  it('validates repeatable groups, structured tables, and nested validation errors', () => {
    expect(validateClinicalPayload(template, {
      patient_reference: 'Synthetic patient', observations: [{}], measures: [{ amount: 'invalid' }],
    })).toMatchObject({
      'observations.0.note': ['This field is required.'],
      'measures.0.amount': ['Value does not match the approved field type.'],
    })
    expect(validateClinicalPayload(template, {
      patient_reference: 'Synthetic patient', observations: [{ note: 'Synthetic note' }], measures: [{ amount: 2 }],
    })).toEqual({})
  })

  it('calculates progress from top-level fields and excludes fields with errors', () => {
    expect(getFormProgress(template, { patient_reference: 'synthetic', score: 3 }, { score: ['Invalid'] })).toEqual({ completed: 1, total: 7, percent: 14 })
  })

  it('renders accessible controls, section navigation, and read-only fields', async () => {
    const html = await renderToString(createSSRApp(ClinicalFormRenderer, {
      template, modelValue: { patient_reference: 'Synthetic patient', observations: [{ note: 'Saved' }] }, readOnly: true,
      errors: { 'observations.0.note': ['Review this note.'] },
    }))
    expect(html).toContain('role="tablist"')
    expect(html).not.toContain('aria-readonly')
    expect(html).toContain('Dokumen hanya dapat dibaca.')
    expect(html).toContain('readonly')
    expect(html).toContain('id="FORM-SYNTHETIC-patient_reference"')
    expect(html).toContain('for="FORM-SYNTHETIC-patient_reference"')
    expect(html).toContain('role="alert"')
    expect(html).toContain('<select')
    expect(html).toContain('type="radio"')
    expect(html).toContain('type="checkbox"')
    expect(html).toContain('<table')
    expect(html).toContain('disabled')
  })

  it('shows distinct loading, error, empty, and rejects unapproved templates', async () => {
    const loading = await renderToString(createSSRApp(ClinicalFormRenderer, { template: null, loading: true }))
    const failed = await renderToString(createSSRApp(ClinicalFormRenderer, { template: null, error: 'Synthetic load error' }))
    const empty = await renderToString(createSSRApp(ClinicalFormRenderer, { template: null }))
    const unapproved = await renderToString(createSSRApp(ClinicalFormRenderer, { template: { ...template, approval_status: 'unapproved' } }))
    expect(loading).toContain('Memuat formulir')
    expect(failed).toContain('Synthetic load error')
    expect(empty).toContain('menunggu persetujuan')
    expect(unapproved).toContain('menunggu persetujuan')
    expect(isRenderableTemplate({ ...template, field_schema: { unsafe: { label: 'Invalid', type: 'text', required: true, section: 4 } } })).toBe(false)
  })
})
