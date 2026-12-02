import type { ClinicalFieldSchema, ClinicalFormTemplate } from './schema'

export type FormAvailability = 'preview' | 'blocked' | 'restricted' | 'unavailable'
export type WorkspaceClinicalRole = 'terapis' | 'psikolog'

export interface ClinicalCatalogEntry {
  code: string
  name: string
  description: string
  role: WorkspaceClinicalRole
  service: string
  category: 'therapy' | 'psychology' | 'restricted'
  availability: FormAvailability
  sourceReference: string
  sourceSha256?: string
  sourceRevisionStatus: string
  clinicalApproval: 'unapproved' | 'blocked' | 'restricted'
}

const sourceStatus = 'Salinan backup dengan checksum tercatat; revisi kanonik JMC belum diverifikasi.'
const entries = ([
  { code: 'FORM-003', name: 'Assessment Psikolog Anak', description: 'Assessment psikologi anak.', role: 'psikolog', service: 'Psikologi', category: 'psychology', availability: 'preview', sourceReference: 'Psikolog Anak · Form Assessment Psikolog Anak.docx', sourceSha256: 'a388339410f4f13cdc952fb7f0bd29c281903e9d1162d2c2dc9a1023944d8c5b', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-004', name: 'Hasil Assessment Tumbuh Kembang Anak', description: 'Hasil assessment tumbuh kembang anak.', role: 'psikolog', service: 'Psikologi', category: 'psychology', availability: 'preview', sourceReference: 'Psikolog Anak · Form Hasil Assessment Psikolog Anak.docx', sourceSha256: '11d274d53f431dacb727ddf5aedff72b3968918aa13480f7f5d7ac3c5c493af3', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-005', name: 'Pemeriksaan Awal Psikologi Dewasa', description: 'Pemeriksaan psikologi dewasa.', role: 'psikolog', service: 'Psikologi', category: 'psychology', availability: 'preview', sourceReference: 'Psikolog Dewasa · Form Pemeriksaan Awal Psikolog Dewasa.docx', sourceSha256: '4d28a4a9ed0c4fc102782ad4be060280e80499a15a834f2cae00f3ed6985a9e6', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-006', name: 'Rekam Psikologis Dewasa Lanjutan', description: 'Rekam psikologis dewasa lanjutan.', role: 'psikolog', service: 'Psikologi', category: 'psychology', availability: 'preview', sourceReference: 'Psikolog Dewasa · Lanjutan Konsultasi Psikolog Dewasa.docx', sourceSha256: 'cebc0fbe5051270f979a5bc50c8313e2860cd0568582b8da3376c4200a0eaf5f', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-007', name: 'ADHD Self Report Scale', description: 'Instrumen eksternal. Isi dan perhitungan instrumen tidak ditampilkan.', role: 'psikolog', service: 'Instrumen eksternal', category: 'restricted', availability: 'restricted', sourceReference: 'ADHD SCALE (1).pdf', sourceRevisionStatus: sourceStatus, clinicalApproval: 'restricted' },
  { code: 'FORM-008', name: 'Asesmen Psikologis ADHD Dewasa', description: 'Asesmen psikologis ADHD dewasa.', role: 'psikolog', service: 'Psikologi', category: 'psychology', availability: 'preview', sourceReference: 'Psikolog Dewasa · FORM ASESMEN PSIKOLOGIS ADHD DEWASA.docx', sourceSha256: '63c820cdd7047aa2885cea1eadf6681393ae591ba83bf1ef2787e341b9c33194', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-009', name: 'Assessment Terapi Okupasi', description: 'Assessment terapi okupasi.', role: 'terapis', service: 'Terapi Okupasi', category: 'therapy', availability: 'preview', sourceReference: 'Terapi · FORM ASESSMENT TERAPI OKUPASI.docx', sourceSha256: '416a95090e652765d2b9419acb5ba54296bb4ba9f5ee8803fe807d53aa8e7412', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-010', name: 'Assessment Terapi Perilaku', description: 'Assessment terapi perilaku.', role: 'terapis', service: 'Terapi Perilaku', category: 'therapy', availability: 'preview', sourceReference: 'Terapi · FORM ASESSMENT TERAPI PERILAKU.docx', sourceSha256: 'edbe86abb564cd2e343e1050fe2c83631e1b60fec9503fea8ce7937adb751314', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-011', name: 'Assessment Terapi Wicara', description: 'Assessment terapi wicara.', role: 'terapis', service: 'Terapi Wicara', category: 'therapy', availability: 'preview', sourceReference: 'Terapi · FORM ASSESSMENT TERAPI WICARA.docx', sourceSha256: 'dd1976ccf4cdcbb600e6cf63733853fad3a719abcb0a70393e87e531eb302d40', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-012', name: 'Assessment Pedagogik', description: 'Assessment pedagogik; pemetaan masih memerlukan review.', role: 'terapis', service: 'Pedagogik', category: 'therapy', availability: 'preview', sourceReference: 'Terapi · Format Assessment Pedagogik.docx', sourceSha256: 'b577e18d41ff9238f9837950ff2822b83386c1c95d6199eaaa6494be6309220b', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-013', name: 'Laporan Terapi Harian', description: 'Laporan terapi harian; kebutuhan appointment dan attendance belum ditetapkan.', role: 'terapis', service: 'Terapi', category: 'therapy', availability: 'preview', sourceReference: 'Terapi · Laporan Terapi Harian.pdf', sourceSha256: 'e05a57232b03732de8dc08a2e66df9fd695f3e9955791b7ab2b7bc122b8385ea', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-014', name: 'Evaluasi Terapi Okupasi', description: 'Evaluasi terapi okupasi.', role: 'terapis', service: 'Terapi Okupasi', category: 'therapy', availability: 'preview', sourceReference: 'Terapi · Form Evaluasi Terapi.docx', sourceSha256: '80c98da1a831a7864201b9535840da9b45a7805e5cfeb46d57fac0fb60021992', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-015', name: 'Evaluasi Wicara dan Perilaku', description: 'Diblokir: sumber yang ditemukan duplikat dari Form Evaluasi Terapi Okupasi.', role: 'terapis', service: 'Wicara / Perilaku', category: 'therapy', availability: 'blocked', sourceReference: 'Form Evaluasi Terapi.docx · konflik dengan FORM-014', sourceRevisionStatus: 'Konflik sumber belum diselesaikan.', clinicalApproval: 'blocked' },
  { code: 'FORM-016', name: 'Evaluasi Pedagogik', description: 'Evaluasi terapi pedagogik.', role: 'terapis', service: 'Pedagogik', category: 'therapy', availability: 'preview', sourceReference: 'Terapi · Format Evaluasi Pedagogik.docx', sourceSha256: '2f75fd8f69a0261485568c61a0de655ee24e7821c7b97bf7915bbc0e0f938dd2', sourceRevisionStatus: sourceStatus, clinicalApproval: 'unapproved' },
  { code: 'FORM-017A', name: 'Tes Artikulasi', description: 'Instrumen eksternal. Pratinjau isi tidak disediakan.', role: 'terapis', service: 'Instrumen eksternal', category: 'restricted', availability: 'restricted', sourceReference: 'Form Tes Artikulasi.docx', sourceRevisionStatus: sourceStatus, clinicalApproval: 'restricted' },
  { code: 'FORM-017B', name: 'Evaluasi Kemampuan Bahasa', description: 'Instrumen eksternal. Pratinjau isi tidak disediakan.', role: 'terapis', service: 'Instrumen eksternal', category: 'restricted', availability: 'restricted', sourceReference: 'form evaluasi bahasa.pdf', sourceRevisionStatus: sourceStatus, clinicalApproval: 'restricted' },
] satisfies ClinicalCatalogEntry[])

export function catalogForRole(role: WorkspaceClinicalRole): ClinicalCatalogEntry[] {
  return entries.filter(entry => entry.role === role)
}

export function catalogEntry(code: string, role: WorkspaceClinicalRole): ClinicalCatalogEntry | undefined {
  return entries.find(item => item.code === code && item.role === role)
}

export async function loadRoleSchemas(role: WorkspaceClinicalRole): Promise<Record<string, unknown>> {
  if (role === 'terapis') return (await import('./therapySchemas')).default
  return (await import('./psychologySchemas')).default
}

export function catalogPreviewTemplate(entry: ClinicalCatalogEntry, sourceSchema?: unknown): { template: ClinicalFormTemplate | null; unsupported: string[] } {
  if (entry.availability !== 'preview' || !sourceSchema) return { template: null, unsupported: [] }
  const schema = asRecord(sourceSchema)
  const properties = asRecord(schema.properties)
  const required = new Set(Array.isArray(schema.required) ? schema.required.filter((item): item is string => typeof item === 'string') : [])
  const sections: string[] = []
  const fieldSchema: Record<string, ClinicalFieldSchema> = {}
  const unsupported: string[] = []

  for (const [sourceKey, rawField] of Object.entries(properties)) {
    const field = asRecord(rawField)
    const type = field.type
    const label = typeof field.title === 'string' && field.title.trim() ? field.title : sourceKey
    const sourceLocator = typeof field['x-source-locator'] === 'string' ? field['x-source-locator'] : 'Lokator sumber tidak tersedia'
    const locator = sourceLocator.split(';')[0].trim()
    if (/printed|dicetak/i.test(sourceLocator)) {
      unsupported.push(`${label} (teks tercetak; tidak dijadikan input)`)
      continue
    }
    if (typeof type !== 'string' || !['string', 'number', 'integer', 'boolean'].includes(type) || sourceKey.includes('[]')) {
      unsupported.push(label)
      continue
    }
    const safeKey = sourceKey.replace(/[^a-zA-Z0-9_]/g, '_').replace(/_+/g, '_').replace(/^_|_$/g, '').toLowerCase()
    if (!/^[a-z][a-z0-9_]*$/.test(safeKey) || fieldSchema[safeKey]) {
      unsupported.push(label)
      continue
    }
    if (!sections.includes(locator)) sections.push(locator)
    const options = Array.isArray(field.enum) ? field.enum.filter((value): value is string => typeof value === 'string') : undefined
    const fieldType: ClinicalFieldSchema['type'] = options?.length ? 'select' : type === 'boolean' ? 'boolean' : type === 'number' || type === 'integer' ? 'number' : 'text'
    const sourceRequired = required.has(sourceKey) && typeof field['x-required-status'] === 'string' && /required|wajib/i.test(field['x-required-status'])
    fieldSchema[safeKey] = {
      label, type: fieldType, required: sourceRequired, section: locator,
      ...(options?.length ? { options } : {}),
      ...(typeof field.maxLength === 'number' ? { max_length: field.maxLength } : {}),
      ...(fieldType === 'number' && typeof field.minimum === 'number' ? { min: field.minimum } : {}),
      ...(fieldType === 'number' && typeof field.maximum === 'number' ? { max: field.maximum } : {}),
    }
  }

  if (!Object.keys(fieldSchema).length) return { template: null, unsupported }
  const template: ClinicalFormTemplate = {
    code: entry.code, name: entry.name, version: 'Draft source schema', status: 'draft-preview', approval_status: 'unapproved',
    patient_category: 'any', service_category: entry.service, sections, allowed_roles: [entry.role],
    required_appointment_context: false, signature_requirement: 'none', source_reference: entry.sourceReference,
    field_schema: fieldSchema, validation_schema: { preview_only: true }, activation_eligible: false,
  }
  return { template, unsupported }
}

function asRecord(value: unknown): Record<string, unknown> {
  return value && typeof value === 'object' && !Array.isArray(value) ? value as Record<string, unknown> : {}
}
