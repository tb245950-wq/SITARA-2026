export const clinicalFieldTypes = [
  'text', 'textarea', 'date', 'number', 'select', 'radio', 'checkbox', 'boolean',
  'repeatable_group', 'structured_table', 'clinical_notes',
] as const

export type ClinicalFieldType = typeof clinicalFieldTypes[number]

export interface ClinicalFieldSchema {
  label: string
  type: ClinicalFieldType
  required: boolean
  section?: string
  options?: string[]
  max_length?: number
  min?: number
  max?: number
  items?: Record<string, ClinicalFieldSchema>
}

export interface ClinicalFormTemplate {
  code: string
  name: string
  version: string
  status: string
  approval_status: string
  patient_category: 'child' | 'adult' | 'any'
  service_category: string
  sections: string[]
  allowed_roles: string[]
  required_appointment_context: boolean
  signature_requirement: 'required' | 'optional' | 'none'
  source_reference: string
  field_schema: Record<string, ClinicalFieldSchema>
  validation_schema: Record<string, unknown>
  activation_eligible?: boolean
}

function isFieldSchema(value: unknown, sections: string[]): value is ClinicalFieldSchema {
  if (!value || typeof value !== 'object' || Array.isArray(value)) return false
  const field = value as Partial<ClinicalFieldSchema>
  const type = field.type as ClinicalFieldType
  const allowedKeys = ['label', 'type', 'required', 'section', 'options', 'max_length', 'min', 'max', 'items']
  if (Object.keys(value).some(key => !allowedKeys.includes(key))) return false
  if (typeof field.label !== 'string' || !field.label.trim() || !clinicalFieldTypes.includes(type) || typeof field.required !== 'boolean') return false
  if (field.section !== undefined && (typeof field.section !== 'string' || !field.section.trim() || !sections.includes(field.section))) return false
  if (field.max_length !== undefined && (!Number.isInteger(field.max_length) || field.max_length < 1 || !['text', 'textarea', 'clinical_notes'].includes(type))) return false
  if (field.min !== undefined && (typeof field.min !== 'number' || !Number.isFinite(field.min) || type !== 'number')) return false
  if (field.max !== undefined && (typeof field.max !== 'number' || !Number.isFinite(field.max) || type !== 'number')) return false
  if (field.min !== undefined && field.max !== undefined && field.min > field.max) return false
  if (field.options !== undefined && (!Array.isArray(field.options) || field.options.some(option => typeof option !== 'string') || new Set(field.options).size !== field.options.length)) return false
  if (['select', 'radio', 'checkbox'].includes(type) && (!field.options?.length || field.options.some(option => typeof option !== 'string' || !option.trim()))) return false
  if (field.options !== undefined && !['select', 'radio', 'checkbox'].includes(type)) return false
  if (field.items !== undefined && !['repeatable_group', 'structured_table'].includes(type)) return false
  if (['repeatable_group', 'structured_table'].includes(type)) {
    if (!field.items || typeof field.items !== 'object' || Array.isArray(field.items) || Object.keys(field.items).length === 0) return false
    if (!Object.entries(field.items).every(([key, child]) => /^[a-z][a-z0-9_]*$/.test(key) && isFieldSchema(child, sections))) return false
  }
  return true
}

export function isRenderableTemplate(value: unknown): value is ClinicalFormTemplate {
  if (!value || typeof value !== 'object') return false
  const template = value as Partial<ClinicalFormTemplate>
  if (template.status !== 'active' || template.approval_status !== 'approved' || !hasValidTemplateShape(template)) return false

  return true
}

/** A catalog-built, non-persistent local preview; it is never a published template. */
export function isPreviewableDraft(value: unknown): value is ClinicalFormTemplate {
  if (!value || typeof value !== 'object') return false
  const template = value as Partial<ClinicalFormTemplate>
  return template.status === 'draft-preview'
    && template.approval_status === 'unapproved'
    && template.activation_eligible === false
    && hasValidTemplateShape(template)
}

function hasValidTemplateShape(template: Partial<ClinicalFormTemplate>): boolean {
  if (typeof template.code !== 'string' || !template.code.trim() || typeof template.name !== 'string' || !template.name.trim() || typeof template.version !== 'string' || !template.version.trim()) return false
  if (!['child', 'adult', 'any'].includes(template.patient_category ?? '') || typeof template.service_category !== 'string' || !template.service_category.trim()) return false
  if (!Array.isArray(template.allowed_roles) || template.allowed_roles.length === 0 || !template.allowed_roles.every(role => typeof role === 'string' && role.trim())) return false
  if (typeof template.required_appointment_context !== 'boolean' || !['required', 'optional', 'none'].includes(template.signature_requirement ?? '') || !template.source_reference) return false
  if (!Array.isArray(template.sections) || template.sections.length === 0 || !template.sections.every(section => typeof section === 'string' && section.trim()) || new Set(template.sections).size !== template.sections.length) return false
  if (!template.validation_schema || typeof template.validation_schema !== 'object' || Array.isArray(template.validation_schema) || Object.keys(template.validation_schema).length === 0) return false
  if (!template.field_schema || typeof template.field_schema !== 'object' || Array.isArray(template.field_schema) || Object.keys(template.field_schema).length === 0) return false

  return Object.entries(template.field_schema).every(([key, field]) => {
    return /^[a-z][a-z0-9_]*$/.test(key) && isFieldSchema(field, template.sections!)
  })
}

export type ClinicalFormErrors = Record<string, string[]>

/** Client-side feedback only. The server must repeat validation against its approved schema. */
export function validateClinicalPayload(template: ClinicalFormTemplate, payload: Record<string, unknown>): ClinicalFormErrors {
  const errors: ClinicalFormErrors = {}
  const schema = template.field_schema

  for (const unknown of Object.keys(payload).filter(key => !(key in schema))) {
    errors[unknown] = ['Unknown field.']
  }

  for (const [name, field] of Object.entries(schema)) {
    validateValue(name, payload[name], Object.hasOwn(payload, name), field, errors)
  }
  return errors
}

function validateValue(path: string, value: unknown, present: boolean, field: ClinicalFieldSchema, errors: ClinicalFormErrors): void {
  const emptyArray = Array.isArray(value) && value.length === 0
  if (!present || value === null || value === '' || emptyArray) {
    if (field.required) addError(errors, path, 'This field is required.')
    return
  }

  let valid = true
  switch (field.type) {
    case 'text': case 'textarea': case 'clinical_notes':
      if (typeof value !== 'string') valid = false
      else if (field.max_length !== undefined && value.length > field.max_length) addError(errors, path, 'Value exceeds the maximum length.')
      break
    case 'date':
      if (typeof value !== 'string' || !/^\d{4}-\d{2}-\d{2}$/.test(value)) valid = false
      else {
        const date = new Date(`${value}T00:00:00Z`)
        valid = !Number.isNaN(date.getTime()) && date.toISOString().slice(0, 10) === value
      }
      break
    case 'number':
      if (typeof value !== 'number' || !Number.isFinite(value)) valid = false
      else {
        if (field.min !== undefined && value < field.min) addError(errors, path, 'Value is below the minimum.')
        if (field.max !== undefined && value > field.max) addError(errors, path, 'Value exceeds the maximum.')
      }
      break
    case 'boolean':
      valid = typeof value === 'boolean'
      break
    case 'select': case 'radio':
      valid = typeof value === 'string' && (field.options ?? []).includes(value)
      break
    case 'checkbox':
      valid = Array.isArray(value) && value.every(item => typeof item === 'string' && (field.options ?? []).includes(item))
      break
    case 'repeatable_group': case 'structured_table':
      if (!Array.isArray(value)) valid = false
      else {
        value.forEach((row, index) => {
          const rowPath = `${path}.${index}`
          if (!row || typeof row !== 'object' || Array.isArray(row)) {
            addError(errors, rowPath, 'Each row must be an object.')
            return
          }
          const rowValues = row as Record<string, unknown>
          for (const unknown of Object.keys(rowValues).filter(key => !(key in (field.items ?? {})))) {
            addError(errors, `${rowPath}.${unknown}`, 'Unknown field.')
          }
          for (const [childName, child] of Object.entries(field.items ?? {})) {
            validateValue(`${rowPath}.${childName}`, rowValues[childName], Object.hasOwn(rowValues, childName), child, errors)
          }
        })
      }
      break
  }

  if (!valid) addError(errors, path, 'Value does not match the approved field type.')
}

function addError(errors: ClinicalFormErrors, path: string, message: string): void {
  errors[path] = [...(errors[path] ?? []), message]
}

export function getFormProgress(template: ClinicalFormTemplate, values: Record<string, unknown>, errors: ClinicalFormErrors): { completed: number; total: number; percent: number } {
  const fields = Object.entries(template.field_schema)
  const completed = fields.filter(([name]) => {
    const value = values[name]
    const hasValue = value !== undefined && value !== null && value !== '' && (!Array.isArray(value) || value.length > 0)
    const hasError = Object.keys(errors).some(path => path === name || path.startsWith(`${name}.`))
    return hasValue && !hasError
  }).length
  return { completed, total: fields.length, percent: fields.length ? Math.round((completed / fields.length) * 100) : 0 }
}

export function groupFieldsBySection(template: ClinicalFormTemplate): Array<{ name: string; fields: Array<[string, ClinicalFieldSchema]> }> {
  const groups = template.sections.map(name => ({ name, fields: [] as Array<[string, ClinicalFieldSchema]> }))
  const fallback = groups[0]
  for (const entry of Object.entries(template.field_schema)) {
    const group = groups.find(section => section.name === entry[1].section) ?? fallback
    group.fields.push(entry)
  }
  return groups.filter(group => group.fields.length > 0)
}
