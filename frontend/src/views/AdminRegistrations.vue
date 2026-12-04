<script setup lang="ts">
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import AppButton from '../components/AppButton.vue'
import AppLayout from '../components/AppLayout.vue'
import RegistrationIntakeField from '../components/RegistrationIntakeField.vue'
import StateMessage from '../components/StateMessage.vue'
import { ApiError, api } from '../auth'
import { useRoute, useRouter } from 'vue-router'

type IntakeField = {
  key: string
  label: string
  type: 'text'
  required: boolean
  max_length: number
  options?: string[]
  source: string
}
type IntakeForm = {
  code: string
  title: string
  source: string
  source_sha256: string
  approval_status: string
  fields: IntakeField[]
  excluded: Record<string, string>
}
type RegistrationListItem = {
  id: number
  status: string
  form_code: string
  patient_name: string | null
  category: string
  contact_name: string | null
  contact_phone: string | null
  created_at: string
}
type RegistrationDetail = {
  id: number
  status: string
  form_code: string
  form_title: string
  answers: Record<string, string | null>
  identity: Record<string, string | null>
  created_at: string
  updated_at: string
  rm_number: string | null
}
type ConfirmationGate = { enabled: boolean; blockers: string[] }
type RegistrationPage = { current_page: number; last_page: number; total: number }
type StatusFilter = 'ALL' | 'PENDING_VERIFICATION' | 'CONFIRMED' | 'REJECTED'
type PatientCandidate = {
  id: number
  full_name: string
  demo_code: string
  date_of_birth: string | null
}

const forms = ref<IntakeForm[]>([]),
  registrations = ref<RegistrationListItem[]>([])
const selected = ref<RegistrationDetail | null>(null),
  gate = ref<ConfirmationGate>({ enabled: false, blockers: [] })
const loading = ref(false),
  saving = ref(false),
  error = ref(''),
  notice = ref('')
const creating = ref(false),
  selectedForm = ref(''),
  answers = ref<Record<string, string | null>>({})
const route = useRoute()
const router = useRouter()
const statusFilter = computed<StatusFilter>(() => {
  const value = route.query.status
  return value === 'PENDING_VERIFICATION' || value === 'CONFIRMED' || value === 'REJECTED' ? value : 'ALL'
})
const statusTabs: { label: string; status: StatusFilter }[] = [
  { label: 'Semua', status: 'ALL' },
  { label: 'Perlu diperiksa', status: 'PENDING_VERIFICATION' },
  { label: 'Terkonfirmasi', status: 'CONFIRMED' },
  { label: 'Ditolak', status: 'REJECTED' },
]
const page = ref<RegistrationPage>({ current_page: 1, last_page: 1, total: 0 })
const pageSize = ref(10)
const listFailed = ref(false)
const pageNumbers = computed(() => {
  const start = Math.max(1, Math.min(page.value.current_page - 2, page.value.last_page - 4))
  return Array.from({ length: Math.min(5, page.value.last_page) }, (_, index) => start + index)
})
const pageSummary = computed(() => {
  if (loading.value) return 'Memuat pendaftaran…'
  if (listFailed.value) return 'Daftar belum dapat dimuat.'
  if (!registrations.value.length) return '0 pendaftaran'
  const first = (page.value.current_page - 1) * pageSize.value + 1
  return `Menampilkan ${first}–${first + registrations.value.length - 1} dari ${page.value.total} pendaftaran`
})
const search = ref(''),
  statusCounts = ref<Record<string, number>>({
    ALL: 0,
    PENDING_VERIFICATION: 0,
    CONFIRMED: 0,
    REJECTED: 0,
  })
const appliedSearch = ref('')
let countsForFilters: string | undefined
let lastRequestedPage = 1
const formFilter = ref(''),
  filterOpen = ref(false)
const candidates = ref<PatientCandidate[]>([]),
  candidate = ref<PatientCandidate | null>(null),
  candidateLoading = ref(false),
  candidateError = ref('')
const identityReviewed = ref(false)
const activeForm = computed(
  () => forms.value.find((form) => form.code === selectedForm.value) ?? null,
)
const editing = ref(false)
const otherFields = ref(new Set<string>())
const religions = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu', 'Penghayat kepercayaan']
const suggestedChoices: Record<string, string[]> = {
  child_religion: religions,
  religion: religions,
  marital_status: ['Belum menikah', 'Menikah', 'Cerai hidup', 'Cerai mati'],
  child_sex: ['L', 'P'],
  child_last_education: ['Belum sekolah', 'PAUD/TK', 'SD', 'SMP', 'SMA/SMK'],
  child_nationality: ['Indonesia'],
  guardian_relationship: ['Orang tua', 'Pasangan', 'Anak', 'Saudara kandung', 'Wali'],
}
const fieldGroups = computed(() => {
  const fields = activeForm.value?.fields ?? []
  const isContact = (field: IntakeField) =>
    field.key.startsWith('closest_contact_') || field.key.startsWith('guardian_') || field.key === 'phone'
  return [
    { title: 'Data pendaftar', fields: fields.filter((field) => !isContact(field)) },
    { title: 'Kontak atau penanggung jawab', fields: fields.filter(isContact) },
  ].filter((group) => group.fields.length)
})
const selectedName = computed(() =>
  selected.value?.identity.patient_name || selected.value?.answers.child_full_name ||
  selected.value?.answers.patient_name || 'Nama belum diisi',
)

function choicesFor(field: IntakeField) {
  return field.options ?? suggestedChoices[field.key]
}

function intakeFieldLabel(field: IntakeField) {
  switch (field.key) {
    case 'child_address': return 'Alamat Domisili'
    case 'child_full_name': return 'Nama lengkap'
    case 'religion':
    case 'child_religion': return 'Agama atau kepercayaan'
    default: return field.label
  }
}

function choiceLabel(field: IntakeField, value: string) {
  if (field.key !== 'sex' && field.key !== 'child_sex') return value
  return value === 'L' ? 'Laki-laki' : value === 'P' ? 'Perempuan' : value
}

function startEditing() {
  if (!selected.value || !activeForm.value) return
  answers.value = { ...selected.value.answers }
  otherFields.value = new Set(activeForm.value.fields.filter((field) => {
    const value = answers.value[field.key]
    return !field.options && value && suggestedChoices[field.key] && !suggestedChoices[field.key].includes(value)
  }).map((field) => field.key))
  editing.value = true
  error.value = ''
  notice.value = ''
  void nextTick(() => document.getElementById('edit-registration-title')?.focus())
}

function cancelEditing() {
  answers.value = { ...selected.value?.answers }
  otherFields.value.clear()
  editing.value = false
  error.value = ''
  void nextTick(() => document.getElementById('edit-registration-action')?.focus())
}

function setOtherChoice(key: string, isOther: boolean) {
  if (isOther) otherFields.value.add(key)
  else otherFields.value.delete(key)
}

function resetIntakeAnswers() {
  answers.value = {}
  otherFields.value.clear()
}

let registrationReturnFocusId: string | null = null
let listRequest = 0
const uatSynthetic = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
type OverlayElement = HTMLElement & { __uatOverlayCleanup?: () => void }
const vAccessibleDialog = {
  mounted(element: OverlayElement, binding: { value: () => void }) {
    const returnFocus =
      document.activeElement instanceof HTMLElement ? document.activeElement : null
    const returnFocusId = returnFocus?.id || null
    const focusable = () =>
      Array.from(
        element.querySelectorAll<HTMLElement>(
          'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
        ),
      ).filter((item) => item.getAttribute('aria-hidden') !== 'true' && item.offsetParent !== null)
    const onKeydown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        event.preventDefault()
        binding.value()
        return
      }
      if (event.key !== 'Tab') return
      const items = focusable()
      if (!items.length) {
        event.preventDefault()
        element.focus()
        return
      }
      const first = items[0],
        last = items[items.length - 1]
      if (
        event.shiftKey &&
        (document.activeElement === first || !element.contains(document.activeElement))
      ) {
        event.preventDefault()
        last.focus()
      } else if (
        !event.shiftKey &&
        (document.activeElement === last || !element.contains(document.activeElement))
      ) {
        event.preventDefault()
        first.focus()
      }
    }
    element.addEventListener('keydown', onKeydown)
    element.__uatOverlayCleanup = () => {
      element.removeEventListener('keydown', onKeydown)
      requestAnimationFrame(() => {
        const target = returnFocus?.isConnected
          ? returnFocus
          : returnFocusId
            ? document.getElementById(returnFocusId)
            : null
        if (target instanceof HTMLElement && target.isConnected) target.focus()
      })
    }
    requestAnimationFrame(() => (focusable()[0] ?? element).focus())
  },
  beforeUnmount(element: OverlayElement) {
    element.__uatOverlayCleanup?.()
    delete element.__uatOverlayCleanup
  },
}

function errorText(value: unknown): string {
  if (value instanceof ApiError) {
    if (value.status === 401) return 'Sesi berakhir. Silakan masuk kembali.'
    if (value.status === 403) return 'Akses Admin Klinik diperlukan untuk mengelola pendaftaran.'
    if (value.status === 429) return 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.'
    if (value.status === 409)
      return 'Pendaftaran berubah atau kunci pengiriman digunakan untuk data berbeda. Muat ulang daftar.'
    if (value.status === 422)
      return 'Periksa kembali data formulir. Ada kolom yang tidak didukung atau pilihan tidak valid.'
    if (value.status === 503)
      return 'Konfirmasi dan penerbitan No. RM belum tersedia karena persetujuan format RM atau field identitas wajib belum dikonfigurasi.'
  }
  return 'Layanan pendaftaran belum dapat dijangkau. Silakan coba lagi.'
}

function submitSearch(): void {
  appliedSearch.value = search.value.trim()
  void load()
}

function goToPage(pageNumber: number): void {
  if (pageNumber < 1 || pageNumber > page.value.last_page || pageNumber === page.value.current_page) return
  void load(pageNumber, true)
}

async function load(pageNumber = 1, reuseCounts = false): Promise<void> {
  const request = ++listRequest
  lastRequestedPage = pageNumber
  loading.value = true
  listFailed.value = false
  error.value = ''
  try {
    const activeStatus = statusFilter.value
    const filters = `search=${encodeURIComponent(appliedSearch.value)}&form_code=${encodeURIComponent(formFilter.value)}`
    const endpoint = '/api/admin/patient-registrations'
    const list = api(`${endpoint}?status=${activeStatus}&${filters}&page=${pageNumber}&per_page=${pageSize.value}`)
    const useCachedCounts = reuseCounts && countsForFilters === filters
    const [formRows, listResult, counts] = await Promise.all([
      forms.value.length
        ? forms.value
        : api('/api/admin/patient-registrations/forms').then((result) => result.data as IntakeForm[]),
      list,
      useCachedCounts
        ? null
        : Promise.all(statusTabs.map(async ({ status }) => {
            const result = await (status === activeStatus
              ? list
              : api(`${endpoint}?status=${status}&${filters}&page=1&per_page=1`))
            return [status, result.meta.total] as const
          })),
    ])
    if (request !== listRequest) return
    forms.value = formRows
    page.value = { current_page: 1, last_page: 1, total: 0, ...listResult.meta }
    if (counts) statusCounts.value = Object.fromEntries(counts)
    else statusCounts.value[activeStatus] = page.value.total
    countsForFilters = filters
    if (pageNumber > page.value.last_page) {
      await load(page.value.last_page, true)
      return
    }
    registrations.value = listResult.data
  } catch (caught) {
    if (request === listRequest) {
      listFailed.value = true
      error.value = errorText(caught)
    }
  } finally {
    if (request === listRequest) loading.value = false
  }
}

function startNew(): void {
  selected.value = null
  gate.value = { enabled: false, blockers: [] }
  selectedForm.value = forms.value[0]?.code ?? ''
  resetIntakeAnswers()
  creating.value = true
  error.value = ''
  notice.value = ''
}

function cancelEdit(): void {
  creating.value = false
  editing.value = false
  selected.value = null
  resetIntakeAnswers()
  notice.value = ''
  error.value = ''
}

function closeRegistration(): void {
  cancelEdit()
  const id = registrationReturnFocusId
  if (route.query.registration !== undefined) {
    const query = { ...route.query }
    delete query.registration
    void router.replace({ query })
  }
  void nextTick(() =>
    requestAnimationFrame(() => {
      const target =
        (id && document.getElementById(id)) || document.getElementById('registration-title')
      if (target instanceof HTMLElement && target.isConnected) target.focus()
    }),
  )
}

function closeCandidate(): void {
  candidate.value = null
  identityReviewed.value = false
}

async function openRegistration(id: number, fromLink = false): Promise<void> {
  registrationReturnFocusId = fromLink
    ? `registration-open-${id}`
    : document.activeElement instanceof HTMLElement
      ? document.activeElement.id || null
      : null
  error.value = ''
  notice.value = ''
  creating.value = false
  editing.value = false
  try {
    const result = await api(`/api/admin/patient-registrations/${id}`)
    selected.value = result.data
    gate.value = result.confirmation
    selectedForm.value = result.data.form_code
    answers.value = { ...result.data.answers }
  } catch (caught) {
    error.value =
      caught instanceof ApiError && caught.status === 404
        ? 'Pendaftaran ini tidak ditemukan. Kamu masih bisa membuka daftar pendaftaran.'
        : errorText(caught)
  }
}

async function save(): Promise<void> {
  if (!activeForm.value || saving.value) return
  if ([...otherFields.value].some((key) => !answers.value[key]?.trim())) {
    error.value = 'Isi pilihan Lainnya atau pilih Belum diisi.'
    return
  }
  saving.value = true
  error.value = ''
  notice.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    if (creating.value) {
      const result = await api(
        '/api/admin/patient-registrations',
        'POST',
        { form_code: selectedForm.value, answers: answers.value },
        { 'Idempotency-Key': crypto.randomUUID() },
      )
      creating.value = false
      await load()
      await openRegistration(result.data.id)
      notice.value = result.replayed
        ? 'Pengiriman yang sama sudah tercatat.'
        : 'Pendaftaran tersimpan dan masuk antrean pemeriksaan.'
    } else if (selected.value) {
      const original = selected.value.answers
      const updates = Object.fromEntries(
        Object.entries(answers.value).filter(([key, value]) =>
          (value?.trim() || null) !== (original[key]?.trim() || null),
        ),
      )
      if (!Object.keys(updates).length) {
        cancelEditing()
        return
      }
      const result = await api(`/api/admin/patient-registrations/${selected.value.id}`, 'PATCH', {
        answers: updates,
      })
      selected.value = result.data
      editing.value = false
      await nextTick()
      document.getElementById('edit-registration-action')?.focus()
      notice.value = 'Perubahan pendaftaran tersimpan.'
      await load(page.value.current_page)
    }
  } catch (caught) {
    error.value = errorText(caught)
  } finally {
    saving.value = false
  }
}

async function confirmRegistration(): Promise<void> {
  if (!selected.value || (!uatSynthetic && !gate.value.enabled)) return
  saving.value = true
  error.value = ''
  notice.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    const result = uatSynthetic
      ? await api(`/api/provisional-uat/registrations/${selected.value.id}/confirm`, 'POST', {})
      : await api(`/api/admin/patient-registrations/${selected.value.id}/confirm`, 'POST', {})
    notice.value = uatSynthetic
      ? `Pasien sintetis ${result.data.demo_code} berhasil dibuat tanpa No. RM resmi.`
      : `Pendaftaran terkonfirmasi. No. RM: ${result.data.rm_number}`
    const registrationId = selected.value.id
    await load(page.value.current_page)
    await openRegistration(registrationId)
    notice.value = uatSynthetic
      ? `Pasien sintetis ${result.data.demo_code} berhasil dibuat tanpa No. RM resmi.`
      : `Pendaftaran terkonfirmasi. No. RM: ${result.data.rm_number}`
  } catch (caught) {
    error.value = errorText(caught)
  } finally {
    saving.value = false
  }
}

function blockerText(code: string): string {
  return (
    (
      {
        confirmation_disabled: 'Konfirmasi registrasi masih dinonaktifkan.',
        identity_fields_not_approved: 'Kolom identitas pasien belum disetujui.',
        required_identity_fields_not_configured: 'Kolom identitas wajib belum ditentukan.',
        rm_format_not_approved_or_configured: 'Pengaturan nomor rekam medis belum lengkap.',
      } as Record<string, string>
    )[code] ?? 'Konfirmasi belum tersedia.'
  )
}

function statusLabel(status: string): string {
  return (
    (
      {
        PENDING_VERIFICATION: 'Perlu diperiksa',
        REJECTED: 'Ditolak',
        CONFIRMED: 'Terkonfirmasi',
      } as Record<string, string>
    )[status] ?? status
  )
}

function statusClass(status: string): string {
  return `status-${status.toLowerCase().replaceAll('_', '-')}`
}

function formatDate(value: string): string {
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(
    new Date(value),
  )
}

async function findCandidates(): Promise<void> {
  const patientName =
    selected.value?.identity.patient_name ??
    selected.value?.answers.child_full_name ??
    selected.value?.answers.patient_name
  if (!patientName) return
  candidateLoading.value = true
  candidateError.value = ''
  candidates.value = []
  candidate.value = null
  try {
    const result = await api(
      `/api/provisional-uat/patients?q=${encodeURIComponent(patientName)}&per_page=10&page=1`,
    )
    candidates.value = result.data.data
    if (!candidates.value.length)
      candidateError.value = 'Tidak ada pasien yang cocok dengan pencarian ini.'
  } catch (caught) {
    candidateError.value = errorText(caught)
  } finally {
    candidateLoading.value = false
  }
}

async function associateCandidate(): Promise<void> {
  if (!selected.value || !candidate.value || !identityReviewed.value || saving.value) return
  saving.value = true
  candidateError.value = ''
  error.value = ''
  notice.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    const result = await api(
      `/api/provisional-uat/registrations/${selected.value.id}/associate`,
      'POST',
      {
        patient_id: candidate.value.id,
        identity_confirmed: true,
      },
    )
    const registrationId = selected.value.id
    notice.value = `Pendaftaran ditautkan ke ${result.data.demo_code}; profil pasien tidak digabung atau diubah.`
    candidate.value = null
    identityReviewed.value = false
    await load(page.value.current_page)
    await openRegistration(registrationId)
    notice.value = `Pendaftaran ditautkan ke ${result.data.demo_code}; profil pasien tidak digabung atau diubah.`
  } catch (caught) {
    candidateError.value =
      caught instanceof ApiError && caught.status === 404
        ? 'Target tidak ditemukan sebagai pasien DEMO. Muat ulang kandidat dan periksa kembali.'
        : caught instanceof ApiError && caught.status === 409
          ? 'Pendaftaran sudah berubah status. Muat ulang dan periksa kembali.'
          : errorText(caught)
  } finally {
    saving.value = false
  }
}

function selectStatus(status: StatusFilter): void {
  const query = { ...route.query }
  if (status === 'ALL') delete query.status
  else query.status = status
  void router.replace({ query })
}

watch(statusFilter, () => load())

onMounted(async () => {
  const registration = route.query.registration
  await load()
  if (
    typeof registration === 'string' &&
    /^[1-9]\d*$/.test(registration) &&
    Number.isSafeInteger(Number(registration))
  ) {
    await openRegistration(Number(registration), true)
  } else if (route.query.new === '1' && forms.value.length) {
    startNew()
  }
})
</script>

<template>
  <AppLayout workspace="admin">
    <section class="registration-page" aria-labelledby="registration-title">
      <header class="registration-header">
        <div class="registration-heading">
          <p class="eyebrow">Administrasi Klinik</p>
          <h1 id="registration-title" tabindex="-1">Pendaftaran masuk</h1>
          <p>Catat pendaftaran baru dan periksa data yang sudah masuk.</p>
        </div>
        <button
          class="page-primary-action"
          id="input-registration-action"
          type="button"
          :disabled="loading || forms.length === 0"
          @click="startNew"
        ><span aria-hidden="true">＋</span> Input pendaftaran</button>
      </header>

      <div class="admin-notice">
        <span aria-hidden="true">!</span>
        <p>
          <strong>Pendaftaran masuk ke antrean pemeriksaan.</strong>
          Nomor rekam medis dan jadwal kunjungan diproses terpisah.
        </p>
      </div>

      <StateMessage v-if="error && !selected && !creating" kind="error" role="alert">{{ error }}</StateMessage>
      <StateMessage v-if="notice && !selected" kind="success" role="status">{{ notice }}</StateMessage>
      <section class="jmc-registration-table" aria-label="Daftar pendaftaran masuk">
        <div class="registration-tabs" role="tablist" aria-label="Filter status pendaftaran">
          <button
            v-for="tab in statusTabs"
            :key="tab.status"
            type="button"
            role="tab"
            :aria-selected="statusFilter === tab.status"
            :class="{ active: statusFilter === tab.status }"
            @click="selectStatus(tab.status)"
          >
            {{ tab.label }}
            <b>{{ statusCounts[tab.status]?.toLocaleString('id-ID') ?? 0 }}</b>
          </button>
        </div>
        <form class="registration-search" role="search" @submit.prevent="submitSearch">
          <input
            v-model="search"
            aria-label="Cari pendaftaran"
            type="search"
            placeholder="Cari nama, kode, atau kontak"
          />
          <button type="submit">⌕ <span class="sr-only">Cari</span>
          </button>
          <button
            type="button"
            class="filter-button"
            :aria-expanded="filterOpen"
            @click="filterOpen = !filterOpen"
          >☷ Filter</button>
          <label v-if="filterOpen" class="form-filter">Formulir<select v-model="formFilter" @change="load(1)">
              <option value="">Semua formulir</option>
              <option value="FORM-001">FORM-001 · Anak</option>
              <option value="FORM-002">FORM-002 · Dewasa</option>
            </select>
          </label>
        </form>
        <div class="table-scroll" role="region" aria-label="Tabel pendaftaran" tabindex="0">
          <table>
            <thead>
              <tr>
                <th>Kode</th>
                <th>Nama pendaftar</th>
                <th>Kategori</th>
                <th>Kontak utama</th>
                <th>Tanggal masuk</th>
                <th>Status</th>
                <th class="registration-row-action">Aksi</th>
              </tr>
            </thead>
            <tbody :aria-busy="loading">
              <tr v-if="loading || listFailed">
                <td colspan="7" class="empty-state">
                  {{ loading ? 'Memuat pendaftaran…' : 'Daftar belum dapat dimuat.' }}
                  <button
                    v-if="listFailed"
                    type="button"
                    class="inspect-button"
                    @click="load(lastRequestedPage)"
                  >Coba lagi</button>
                </td>
              </tr>
              <template v-else>
                <tr v-for="item in registrations" :key="item.id">
                  <td class="registration-code">REG-{{ String(item.id).padStart(4, '0') }}</td>
                  <td>
                    <b :id="`registration-name-${item.id}`">{{ item.patient_name || 'Nama belum diisi' }}</b>
                    <small>{{ item.form_code }}</small>
                  </td>
                  <td>
                    <span class="category-chip" :class="{ 'category-adult': item.category === 'Dewasa' }">
                      {{ item.category }}
                    </span>
                  </td>
                  <td>
                    {{ item.contact_name || item.contact_phone || 'Belum diisi' }}
                    <small v-if="item.contact_name && item.contact_phone">{{ item.contact_phone }}</small>
                  </td>
                  <td>
                    {{ new Date(item.created_at).toLocaleDateString('id-ID') }}<small>
                      {{
                        new Date(item.created_at).toLocaleTimeString('id-ID', {
                          hour: '2-digit',
                          minute: '2-digit',
                        })
                      }}
                    </small>
                  </td>
                  <td>
                    <span class="status-badge" :class="statusClass(item.status)">
                      {{ statusLabel(item.status) }}
                    </span>
                  </td>
                  <td class="registration-row-action">
                    <button
                      :id="`registration-open-${item.id}`"
                      type="button"
                      class="inspect-button"
                      :class="{ 'inspect-button-pending': item.status === 'PENDING_VERIFICATION' }"
                      :aria-describedby="`registration-name-${item.id}`"
                      @click="openRegistration(item.id)"
                    >{{ item.status === 'PENDING_VERIFICATION' ? 'Periksa' : 'Lihat detail' }}</button>
                  </td>
                </tr>
                <tr v-if="registrations.length === 0">
                  <td colspan="7" class="empty-state">Belum ada pendaftaran yang cocok. Pilih status lain atau ubah pencarian.</td>
                </tr>
              </template>
            </tbody>
          </table>
        </div>
        <footer class="table-footer">
          <span role="status" aria-live="polite">{{ pageSummary }}</span>
          <div class="table-page-controls">
            <label>
              Data per halaman
              <select v-model.number="pageSize" @change="load(1, true)">
                <option :value="5">5</option>
                <option :value="10">10</option>
              </select>
            </label>
            <nav v-if="page.last_page > 1" aria-label="Halaman pendaftaran">
              <button
                type="button"
                aria-label="Halaman sebelumnya"
                :disabled="page.current_page <= 1"
                @click="goToPage(page.current_page - 1)"
              >‹</button>
              <button
                v-for="number in pageNumbers"
                :key="number"
                type="button"
                :aria-label="`Halaman ${number}`"
                :aria-current="number === page.current_page ? 'page' : undefined"
                @click="goToPage(number)"
              >{{ number }}</button>
              <button
                type="button"
                aria-label="Halaman berikutnya"
                :disabled="page.current_page >= page.last_page"
                @click="goToPage(page.current_page + 1)"
              >›</button>
            </nav>
          </div>
        </footer>
      </section>

      <div v-if="creating" class="registration-overlay" @click.self="cancelEdit">
        <section
          class="registration-modal"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          v-accessible-dialog="cancelEdit"
          aria-labelledby="new-registration-title"
        >
          <header>
            <div>
              <h2 id="new-registration-title">Input pendaftaran</h2>
              <p>Isi data yang sudah diterima dari pendaftar.</p>
            </div>
            <button type="button" aria-label="Tutup" @click="cancelEdit">×</button>
          </header>
          <label for="intake-form">Jenis pendaftaran</label>
          <select id="intake-form" v-model="selectedForm" @change="resetIntakeAnswers">
            <option v-for="form in forms" :key="form.code" :value="form.code">
              {{ form.code === 'FORM-001' ? 'Anak' : form.code === 'FORM-002' ? 'Dewasa' : form.title }}
            </option>
          </select>
          <StateMessage v-if="error" kind="error" role="alert">{{ error }}</StateMessage>
          <form v-if="activeForm" @submit.prevent="save">
            <RegistrationIntakeField
              v-for="field in activeForm.fields"
              :key="field.key"
              v-model="answers[field.key]"
              prefix="intake"
              :field="field"
              :label="intakeFieldLabel(field)"
              :choices="choicesFor(field)"
              :other="otherFields.has(field.key)"
              @update:other="setOtherChoice(field.key, $event)"
            />
            <footer>
              <button type="button" class="secondary-button" @click="cancelEdit">Batal</button>
              <AppButton type="submit" :disabled="saving">
                {{ saving ? 'Menyimpan…' : 'Simpan pendaftaran' }}
              </AppButton>
            </footer>
          </form>
        </section>
      </div>

      <div v-if="selected" class="registration-overlay" @click.self="closeRegistration">
        <aside
          class="registration-drawer"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          v-accessible-dialog="closeRegistration"
          aria-labelledby="detail-title"
        >
          <header>
            <div>
              <h2 id="detail-title">
                {{ selected.status === 'PENDING_VERIFICATION' ? 'Periksa pendaftaran' : 'Detail pendaftaran' }}
              </h2>
              <strong class="drawer-name">{{ selectedName }}</strong>
              <p>REG-{{ String(selected.id).padStart(4, '0') }} · Masuk {{ formatDate(selected.created_at) }}</p>
              <span class="status-badge" :class="statusClass(selected.status)">{{ statusLabel(selected.status) }}</span>
            </div>
            <button type="button" aria-label="Tutup" @click="closeRegistration">×</button>
          </header>
          <div class="drawer-body">
            <StateMessage v-if="error" kind="error" role="alert">{{ error }}</StateMessage>
            <StateMessage v-if="notice" kind="success" role="status">{{ notice }}</StateMessage>
            <div v-if="selected.status === 'PENDING_VERIFICATION' && !editing" class="drawer-tools">
              <button
                v-if="activeForm"
                id="edit-registration-action"
                type="button"
                class="edit-registration"
                @click="startEditing"
              >Ubah data</button>
              <button type="button" class="edit-registration" @click="findCandidates">
                Cari pasien yang sudah terdaftar
              </button>
            </div>
            <p v-if="candidateLoading" class="candidate-state" role="status">Mencari pasien terdaftar…</p>
            <p v-if="candidateError" class="candidate-state" role="status">{{ candidateError }}</p>
            <ul v-if="candidates.length" class="candidate-list">
              <li v-for="item in candidates" :key="item.id">
                <div>
                  <b>{{ item.full_name }}</b>
                  <small>
                    {{ item.demo_code }} · Lahir {{ item.date_of_birth || 'tanggal belum tersedia' }}
                  </small>
                </div>
                <button
                  type="button"
                  @click="
                    candidate = item;
                    identityReviewed = false;
                  "
                >Bandingkan</button>
              </li>
            </ul>
            <form v-if="editing && activeForm" id="drawer-edit-form" class="drawer-edit-form" @submit.prevent="save">
              <h3 id="edit-registration-title" tabindex="-1">Ubah data pendaftaran</h3>
              <fieldset v-for="group in fieldGroups" :key="group.title" class="drawer-field-group">
                <legend>{{ group.title }}</legend>
                <div class="drawer-field-grid">
                  <RegistrationIntakeField
                    v-for="field in group.fields"
                    :key="field.key"
                    v-model="answers[field.key]"
                    prefix="edit"
                    :field="field"
                    :label="intakeFieldLabel(field)"
                    :choices="choicesFor(field)"
                    :other="otherFields.has(field.key)"
                    @update:other="setOtherChoice(field.key, $event)"
                  />
                </div>
              </fieldset>
            </form>
            <template v-else>
              <section v-for="group in fieldGroups" :key="group.title" class="drawer-read-group">
                <h3>{{ group.title }}</h3>
                <dl class="registration-answers">
                  <template v-for="field in group.fields" :key="field.key">
                    <dt>{{ intakeFieldLabel(field) }}</dt>
                    <dd>{{ selected.answers[field.key] ? choiceLabel(field, selected.answers[field.key] ?? '') : 'Belum diisi' }}</dd>
                  </template>
                </dl>
              </section>
            </template>
            <h3>Aktivitas pendaftaran</h3>
            <ol class="activity-list">
              <li>Pendaftaran diterima <small>{{ formatDate(selected.created_at) }}</small>
              </li>
              <li v-if="selected.status === 'PENDING_VERIFICATION'">Menunggu pemeriksaan admin</li>
              <li v-else>{{ statusLabel(selected.status) }}</li>
            </ol>
            <StateMessage v-if="selected.status === 'PENDING_VERIFICATION'" kind="info">
              <strong>
                {{
                  uatSynthetic
                    ? 'Konfirmasi membuat pasien DEMO tanpa No. RM resmi.'
                    : 'No. RM belum diterbitkan.'
                }}
              </strong>
              <ul v-if="!gate.enabled && !uatSynthetic">
                <li v-for="blocker in gate.blockers" :key="blocker">{{ blockerText(blocker) }}</li>
              </ul>
            </StateMessage>
            <p v-if="selected.rm_number" class="issued-rm">No. RM: <strong>{{ selected.rm_number }}</strong>
            </p>
            <p v-if="selected.status === 'PENDING_VERIFICATION' && !editing" class="drawer-note">
              Permintaan informasi belum tersedia.
            </p>
          </div>
          <footer>
            <template v-if="editing">
              <button type="button" class="secondary-button drawer-close" :disabled="saving" @click="cancelEditing">Batal</button>
              <AppButton type="submit" form="drawer-edit-form" :disabled="saving">
                {{ saving ? 'Menyimpan…' : 'Simpan perubahan' }}
              </AppButton>
            </template>
            <template v-else>
              <button type="button" class="secondary-button drawer-close" @click="closeRegistration">Tutup</button>
              <AppButton
                v-if="selected.status === 'PENDING_VERIFICATION'"
                type="button"
                :disabled="saving || (!gate.enabled && !uatSynthetic)"
                @click="confirmRegistration"
              >
                {{ uatSynthetic ? 'Buat pasien DEMO' : 'Buat pasien baru' }}
              </AppButton>
            </template>
          </footer>
        </aside>
      </div>
      <div
        v-if="candidate && selected"
        class="registration-overlay comparison-overlay"
        @click.self="closeCandidate"
      >
        <section
          class="comparison-modal"
          role="dialog"
          aria-modal="true"
          tabindex="-1"
          v-accessible-dialog="closeCandidate"
          aria-labelledby="compare-title"
        >
          <header>
            <div>
              <h2 id="compare-title">Bandingkan kandidat pasien</h2>
              <p>REG-{{ String(selected.id).padStart(4, '0') }} · Pemeriksaan manual</p>
            </div>
            <button type="button" aria-label="Tutup" @click="closeCandidate">×</button>
          </header>
          <StateMessage kind="error">
            <strong>Data serupa ditemukan</strong>
            <br />Kesamaan data wajib diperiksa manual. SITARA tidak menggabungkan pasien secara otomatis.</StateMessage>
          <StateMessage v-if="candidateError" kind="error" role="alert">
            {{ candidateError }}
          </StateMessage>
          <div class="comparison-cards">
            <article>
              <h3>Pendaftaran baru</h3>
              <dl>
                <dt>Nama</dt>
                <dd>
                  {{
                    selected.identity.patient_name ||
                    selected.answers.child_full_name ||
                    selected.answers.patient_name ||
                    '—'
                  }}
                </dd>
                <dt>Tanggal lahir</dt>
                <dd>
                  {{ selected.identity.birth_place_date || 'Tidak tersedia pada ringkasan ini' }}
                </dd>
                <dt>Kontak</dt>
                <dd>
                  {{
                    selected.answers.closest_contact_name || selected.answers.guardian_name || '—'
                  }}
                </dd>
              </dl>
            </article>
            <article>
              <h3>Pasien terdaftar</h3>
              <dl>
                <dt>Nama</dt>
                <dd>{{ candidate.full_name }}</dd>
                <dt>Kode pasien DEMO</dt>
                <dd>{{ candidate.demo_code }}</dd>
                <dt>Tanggal lahir</dt>
                <dd>{{ candidate.date_of_birth || 'Tidak tersedia' }}</dd>
              </dl>
            </article>
          </div>
          <label class="association-confirm">
            <input v-model="identityReviewed" type="checkbox" /> Saya sudah mencocokkan identitas dan memastikan pendaftaran ini milik pasien DEMO tersebut.</label>
          <footer>
            <button type="button" class="secondary-button" @click="closeCandidate">Bukan pasien yang sama</button>
            <AppButton
              type="button"
              :disabled="saving || !identityReviewed"
              @click="associateCandidate"
            >
              {{ saving ? 'Menautkan…' : 'Gunakan pasien DEMO ini' }}
            </AppButton>
          </footer>
        </section>
      </div>
    </section>
  </AppLayout>
</template>

<style scoped>
.admin-notice {
  display: flex;
  align-items: flex-start;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid #f1d69b;
  border-radius: 9px;
  background: #fff5df;
  color: #79500d;
  font-size: 0.8rem;
  line-height: 1.45;
}
.admin-notice > span {
  display: grid;
  place-items: center;
  flex: 0 0 24px;
  height: 24px;
  border-radius: 7px;
  background: #ffebc2;
  font-weight: 800;
}
.admin-notice p {
  margin: 0;
}
.jmc-registration-table {
  overflow: hidden;
  border: 1px solid #dfe8e9;
  border-radius: 13px;
  background: #fff;
  box-shadow: 0 5px 18px rgb(30 57 60 / 4%);
}
.registration-tabs {
  display: flex;
  gap: 12px;
  overflow: auto;
  padding: 12px 14px 8px;
  border-bottom: 1px solid #edf1f2;
}
.registration-tabs button {
  display: flex;
  align-items: center;
  gap: 7px;
  flex: none;
  padding: 8px 12px;
  border: 0;
  border-radius: 7px;
  background: transparent;
  color: #657781;
  font-size: 0.74rem;
  font-weight: 650;
  cursor: pointer;
}
.registration-tabs button.active {
  background: #edf5f5;
  color: #263d45;
}
.registration-tabs b {
  padding: 2px 6px;
  border-radius: 10px;
  background: #e1f3fa;
  color: #126b94;
  font-size: 0.65rem;
}
.registration-search {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 9px 14px;
  border-bottom: 1px solid #e8eef0;
}
.registration-search input {
  width: min(330px, 55vw);
  min-height: 38px;
  padding: 8px 11px;
  border: 1px solid #dce6e8;
  border-radius: 7px;
  background: #fafcfc;
  color: #263d45;
  font: inherit;
  font-size: 0.76rem;
}
.registration-search > button,
.filter-button {
  min-height: 36px;
  padding: 7px 11px;
  border: 1px solid #dce6e8;
  border-radius: 7px;
  background: #fff;
  color: #465c64;
  font-size: 0.75rem;
  font-weight: 650;
  cursor: pointer;
}
.table-scroll {
  overflow: auto;
}
.table-scroll table {
  width: 100%;
  border-collapse: collapse;
  min-width: 850px;
  text-align: left;
}
.table-scroll th {
  padding: 12px 16px;
  background: #f7fafa;
  color: #5c6d74;
  font-size: 0.64rem;
  font-weight: 700;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  white-space: nowrap;
}
.table-scroll td {
  padding: 12px 16px;
  border-top: 1px solid #e8eef0;
  color: #344b54;
  font-size: 0.74rem;
  vertical-align: middle;
}
.table-scroll td:nth-child(2) {
  min-width: 155px;
}
.table-scroll td > b {
  display: block;
  overflow-wrap: anywhere;
  color: #29424c;
}
.table-scroll td small {
  display: block;
  margin-top: 3px;
  color: #5f7076;
  font-size: 0.65rem;
}
.registration-code {
  font-family: ui-monospace, monospace;
  color: #394f57 !important;
}
.category-chip {
  padding: 4px 8px;
  border-radius: 14px;
  background: #eaf1f1;
  color: #49626a;
  font-size: 0.65rem;
}
.category-adult {
  background: #f0ebf8;
  color: #664889;
}
.registration-row-action {
  text-align: right;
}
.inspect-button {
  min-height: 36px;
  padding: 6px 12px;
  border: 1px solid #cfdcde;
  border-radius: 7px;
  background: #fff;
  color: #354c55;
  font: inherit;
  font-weight: 700;
  white-space: nowrap;
  cursor: pointer;
}
.inspect-button:hover {
  background: #f1f6f6;
}
.inspect-button-pending {
  border-color: #4a9cc1;
  color: #07658f;
}
.inspect-button-pending:hover {
  background: #eaf6fc;
}
.table-scroll .empty-state button {
  margin-left: 8px;
}
.table-footer {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 16px;
  border-top: 1px solid #e8eef0;
  color: #4b626c;
  font-size: 0.75rem;
}
.table-page-controls {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}
.table-page-controls :is(label, nav) {
  display: flex;
  align-items: center;
  gap: 6px;
}
.table-page-controls nav {
  flex-wrap: wrap;
}
.table-page-controls :is(button, select) {
  min-width: 40px;
  min-height: 40px;
  padding: 6px 8px;
  border: 1px solid #cfdcde;
  border-radius: 7px;
  background: #fff;
  color: #374f59;
  font: inherit;
  font-weight: 650;
  cursor: pointer;
}
.table-page-controls button:hover:not(:disabled):not([aria-current='page']) {
  background: #edf5f8;
}
.table-page-controls [aria-current='page'] {
  border-color: #086d99;
  background: #086d99;
  color: #fff;
}
.table-page-controls button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}
.form-filter {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #657781;
  font-size: 0.72rem;
}
.form-filter select {
  min-height: 34px;
  padding: 6px 9px;
  border: 1px solid #dce6e8;
  border-radius: 6px;
  background: #fff;
  color: #344b54;
  font: inherit;
  font-size: 0.72rem;
}
.registration-overlay {
  position: fixed;
  z-index: 50;
  inset: 0;
  display: flex;
  justify-content: flex-end;
  background: rgb(11 20 29 / 62%);
}
.registration-drawer {
  display: flex;
  flex-direction: column;
  width: min(520px, 100%);
  height: 100%;
  min-width: 0;
  overflow: hidden;
  background: #fff;
  box-shadow: -12px 0 36px rgb(0 0 0 / 16%);
}
.registration-modal {
  align-self: center;
  width: min(520px, calc(100% - 24px));
  max-height: calc(100% - 24px);
  overflow: auto;
  margin: auto;
  border-radius: 12px;
  background: #fff;
  box-shadow: 0 15px 50px #0005;
}
.registration-modal > header,
.registration-drawer > header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 18px;
  padding: 18px 20px;
  border-bottom: 1px solid #e5ecee;
}
.registration-modal h2,
.registration-drawer h2 {
  margin: 0;
  color: #263a42;
  font-size: 1.05rem;
}
.registration-modal header p,
.registration-drawer header p {
  margin: 4px 0 0;
  color: #5c6d73;
  font-size: 0.72rem;
}
.registration-modal header > button,
.registration-drawer header > button {
  width: 30px;
  height: 30px;
  border: 0;
  border-radius: 7px;
  background: #edf3f3;
  color: #5c7278;
  font-size: 1.2rem;
  cursor: pointer;
}
.registration-modal > label,
.registration-modal > select {
  display: block;
  margin: 14px 18px 0;
}
.registration-modal > label {
  color: #354b52;
  font-size: 0.78rem;
  font-weight: 650;
}
.registration-modal > select {
  width: calc(100% - 36px);
  min-height: 40px;
  padding: 8px;
  border: 1px solid #dce6e8;
  border-radius: 7px;
  background: white;
}
.registration-modal :deep(.state-message) {
  margin: 14px 18px;
}
.registration-modal form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 13px;
  padding: 14px 18px 18px;
}
.registration-modal form footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  grid-column: 1/-1;
  padding-top: 12px;
  border-top: 1px solid #e7edef;
}
.registration-drawer {
  --drawer-padding: 20px;
}
.registration-drawer > header,
.registration-drawer > footer {
  flex: 0 0 auto;
  padding: 12px var(--drawer-padding);
}
.registration-drawer > header > div {
  min-width: 0;
  overflow-wrap: anywhere;
}
.registration-drawer > header > button,
.registration-modal > header > button {
  flex: 0 0 44px;
  width: 44px;
  height: 44px;
}
.drawer-name {
  display: block;
  margin-top: 6px;
}
.registration-drawer > header .status-badge {
  margin-top: 6px;
}
.drawer-body {
  display: grid;
  align-content: start;
  flex: 1 1 auto;
  min-height: 0;
  gap: 16px;
  overflow: auto;
  overscroll-behavior: contain;
  padding: 16px var(--drawer-padding);
}
.drawer-body h3,
.drawer-body p,
.drawer-body .registration-answers,
.drawer-body .activity-list,
.drawer-body .candidate-list,
.drawer-body :deep(.state-message) {
  margin: 0;
}
.drawer-body h3,
.drawer-field-group legend {
  font-size: 0.94rem;
  font-weight: 700;
  color: #2b4149;
}
.drawer-body .activity-list {
  padding-left: 20px;
  color: #344b54;
  font-size: 0.8rem;
}
.drawer-read-group h3 {
  margin-bottom: 8px;
}
.drawer-tools {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
}
.drawer-note {
  font-size: 0.8rem;
  color: #5c6d73;
}
.activity-list li {
  padding: 7px 0;
}
.activity-list small {
  display: block;
  color: #5e6e73;
  font-size: 0.68rem;
}
.registration-drawer > footer {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 12px;
  border-top: 1px solid #e5ecee;
}
.registration-drawer .drawer-close {
  flex: 0 0 auto;
  min-width: 80px;
  min-height: 44px;
  padding: 8px 16px;
}
.registration-drawer > footer :deep(.app-button) {
  width: auto;
  height: auto;
  min-height: 44px;
  max-width: 100%;
  padding: 8px 16px;
}
.edit-registration {
  min-height: 40px;
  padding: 7px 10px;
  border: 1px solid #dce6e8;
  border-radius: 6px;
  background: #fff;
  color: #126481;
  font-size: 0.8rem;
  font-weight: 700;
  cursor: pointer;
}
.drawer-edit-form,
.drawer-field-grid {
  display: grid;
  gap: 16px;
}
.drawer-field-group {
  min-width: 0;
  margin: 0;
  padding: 0;
  border: 0;
}
.drawer-field-group legend {
  margin-bottom: 10px;
  padding: 0;
}
.drawer-field-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}
.registration-page :is(button:not(.page-primary-action), select, input, textarea, .table-scroll):focus-visible {
  outline: 2px solid #085e86;
  outline-offset: 2px;
}
.table-scroll:focus-visible {
  outline-offset: -3px;
}
.candidate-state {
  margin: 8px 18px;
  color: #72848b;
  font-size: 0.72rem;
}
.candidate-list {
  display: grid;
  gap: 6px;
  margin: 0 18px 12px;
  padding: 0;
  list-style: none;
}
.candidate-list li {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 9px;
  border: 1px solid #e5ecee;
  border-radius: 7px;
  color: #344b54;
  font-size: 0.73rem;
}
.candidate-list small {
  display: block;
  margin-top: 4px;
  color: #5e6e73;
  font-size: 0.66rem;
}
.candidate-list button {
  padding: 6px 9px;
  border: 1px solid #4dbcf3;
  border-radius: 6px;
  background: white;
  color: #08719e;
  font-size: 0.68rem;
  font-weight: 700;
  cursor: pointer;
}
.comparison-overlay {
  z-index: 60;
  justify-content: center;
  align-items: center;
  padding: 16px;
}
.comparison-modal {
  width: min(760px, 100%);
  max-height: calc(100svh - 32px);
  overflow: auto;
  border-radius: 11px;
  background: white;
  box-shadow: 0 18px 50px #0005;
}
.comparison-modal > header,
.comparison-modal > footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  padding: 16px 19px;
  border-bottom: 1px solid #e5ecee;
}
.comparison-modal > header h2 {
  margin: 0;
  color: #293e46;
  font-size: 1rem;
}
.comparison-modal > header p {
  margin: 4px 0 0;
  color: #5b6b70;
  font-size: 0.68rem;
}
.comparison-modal > header button {
  width: 29px;
  height: 29px;
  border: 0;
  border-radius: 7px;
  background: #edf3f3;
  color: #5c7278;
  font-size: 1.1rem;
}
.comparison-modal > :deep(.state-message) {
  margin: 14px 18px;
}
.comparison-cards {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  padding: 0 18px 18px;
}
.comparison-cards article {
  padding: 13px;
  border: 1px solid #dce8e6;
  border-radius: 8px;
  background: #f4faf8;
}
.comparison-cards article + article {
  background: white;
}
.comparison-cards h3 {
  margin: 0 0 12px;
  color: #30464e;
  font-size: 0.78rem;
}
.comparison-cards dl {
  display: grid;
  grid-template-columns: 1fr;
  gap: 5px;
  margin: 0;
}
.comparison-cards dt {
  color: #5d6d72;
  font-size: 0.62rem;
  text-transform: uppercase;
}
.comparison-cards dd {
  margin: 0 0 6px;
  color: #344a52;
  font-size: 0.75rem;
  font-weight: 650;
  overflow-wrap: anywhere;
}
.comparison-modal > footer {
  justify-content: flex-end;
  border-top: 1px solid #e5ecee;
  border-bottom: 0;
}
.registration-page {
  width: min(100%, 1280px);
  max-width: none;
  margin: 0 auto;
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 24px;
  padding: 12px 4px 36px;
  color: #213229;
}
.registration-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 28px;
  flex-wrap: wrap;
  margin: 0;
  padding: 4px 0 0;
}
.registration-heading {
  min-width: 0;
  max-width: 670px;
}
.registration-heading h1 {
  margin: 3px 0 8px;
  color: #1f3128;
  font-size: clamp(1.7rem, 2vw, 2.15rem);
  letter-spacing: -0.045em;
  line-height: 1.16;
}
.registration-heading > p:last-child {
  max-width: 580px;
  color: #607067;
  font-size: 0.98rem;
  line-height: 1.6;
}
.eyebrow {
  margin: 0 0 8px;
  color: #085e86;
  font-size: 12px;
  letter-spacing: 0.08em;
  font-weight: 700;
  text-transform: uppercase;
}
.registration-layout {
  display: grid;
  grid-template-columns: minmax(310px, 0.85fr) minmax(0, 1.65fr);
  align-items: start;
  gap: 22px;
}
.registration-list,
.registration-detail {
  min-width: 0;
  padding: 22px;
  border: 1px solid #dbe5dd;
  border-radius: 16px;
  background: #fff;
  box-shadow: 0 5px 18px rgb(34 55 43 / 4%);
}
.registration-list-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 18px;
}
.section-kicker {
  margin-bottom: 5px;
  color: #84938a;
  font-size: 0.65rem;
  letter-spacing: 0.12em;
  font-weight: 700;
}
.registration-list h2,
.registration-detail h2 {
  margin: 0;
  color: #26382e;
  font-size: 1.15rem;
  line-height: 1.35;
}
.registration-count {
  display: grid;
  place-items: center;
  min-width: 38px;
  height: 30px;
  padding: 0 10px;
  border-radius: 999px;
  background: #edf5ee;
  color: #42644b;
  font-size: 0.82rem;
  font-weight: 700;
}
.registration-filter {
  display: block;
  margin: 0 0 7px;
  color: #43554a;
  font-size: 0.82rem;
  font-weight: 600;
}
.registration-list > select {
  box-sizing: border-box;
  width: 100%;
  min-height: 44px;
  margin-bottom: 12px;
  padding: 10px 12px;
  border: 1px solid #d1ddd4;
  border-radius: 9px;
  background: #fbfcfb;
  color: #304239;
  font: inherit;
  font-size: 0.9rem;
}
.registration-list > select:focus-visible {
  outline: 3px solid rgb(20 121 75 / 22%);
  border-color: #4e9267;
  outline-offset: 1px;
}
.registration-list ul {
  max-height: min(65svh, 720px);
  overflow: auto;
  overscroll-behavior: contain;
  list-style: none;
  margin: 0;
  padding: 0;
}
.registration-list li + li {
  border-top: 1px solid #edf0ed;
}
.registration-list-item {
  display: grid;
  gap: 6px;
  width: 100%;
  padding: 13px 10px;
  border: 0;
  border-radius: 9px;
  background: transparent;
  color: inherit;
  text-align: left;
  cursor: pointer;
  transition: background-color 0.15s ease;
}
.registration-list-item:hover {
  background: #f7faf7;
}
.registration-list-item[aria-current='true'] {
  background: #edf7ef;
  box-shadow: inset 3px 0 #428255;
}
.registration-item-title {
  color: #26382e;
  font-size: 0.91rem;
  font-weight: 650;
  line-height: 1.35;
}
.registration-item-meta {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 7px;
  color: #78877e;
  font-size: 0.76rem;
}
.status-badge {
  display: inline-flex;
  align-items: center;
  min-height: 22px;
  padding: 3px 8px;
  border-radius: 999px;
  font-size: 0.68rem;
  font-weight: 650;
  line-height: 1.2;
}
.status-pending-verification {
  background: #fff5df;
  color: #866216;
}
.status-rejected {
  background: #fff0ee;
  color: #a44d42;
}
.status-confirmed {
  background: #eaf6ed;
  color: #3a7549;
}
.registration-list-item time {
  color: #849189;
  font-size: 0.72rem;
}
.registration-pagination {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-top: 16px;
  padding-top: 14px;
  border-top: 1px solid #edf0ed;
}
.registration-pagination span {
  color: #6f7d74;
  font-size: 0.78rem;
}
.secondary-button {
  min-height: 36px;
  padding: 8px 12px;
  border: 1px solid #d2ded5;
  border-radius: 8px;
  background: #fff;
  color: #3f5847;
  font-size: 0.79rem;
  font-weight: 600;
  cursor: pointer;
}
.secondary-button:hover:not(:disabled) {
  border-color: #9eb9a4;
  background: #f7faf7;
}
.secondary-button:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}
.registration-detail {
  min-height: 240px;
  padding: 24px;
}
.registration-detail-empty {
  display: flex;
  align-items: flex-start;
  flex-direction: column;
  min-height: 160px;
  padding: 24px;
}
.detail-empty-icon {
  display: grid;
  place-items: center;
  width: 38px;
  height: 38px;
  margin-bottom: 14px;
  border-radius: 11px;
  background: #eff6f0;
  color: #477453;
  font-size: 1.2rem;
}
.registration-detail-empty p {
  max-width: 430px;
  margin-top: 8px;
  color: #748178;
  font-size: 0.9rem;
  line-height: 1.55;
}
.registration-detail > p {
  margin: 12px 0;
  color: #56685d;
}
.registration-detail form {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}
.registration-detail > label {
  display: block;
  margin: 10px 0 6px;
}
.registration-detail > select {
  box-sizing: border-box;
  width: 100%;
  min-height: 44px;
  padding: 10px 12px;
  border: 1px solid #ccd9cf;
  border-radius: 9px;
  background: #fff;
  color: #304239;
  font: inherit;
}
.registration-detail form label {
  color: #35483c;
  font-size: 0.86rem;
  font-weight: 600;
}
.registration-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 12px;
  grid-column: 1/-1;
  margin-top: 8px;
}
.registration-actions :deep(.app-button) {
  width: auto;
  min-width: 180px;
  height: 44px;
  border-radius: 9px;
}
.privacy-note,
.empty-state {
  color: #718078;
  font-size: 0.88rem;
  line-height: 1.55;
}
.registration-answers {
  display: grid;
  grid-template-columns: minmax(180px, 1fr) 2fr;
  gap: 10px 16px;
  margin-top: 18px;
}
.registration-answers dt {
  color: #607067;
  font-size: 0.84rem;
  font-weight: 600;
}
.registration-answers dd {
  margin: 0;
  color: #2f4036;
  font-size: 0.9rem;
  overflow-wrap: anywhere;
}
.issued-rm {
  padding: 14px;
  border-radius: 10px;
  background: #edf7ef;
  color: #345d3d;
}
.registration-detail :deep(.state-message) {
  margin: 16px 0;
  padding: 14px 16px;
  border-radius: 10px;
}
.registration-detail :deep(.state-message ul) {
  margin: 8px 0;
}
.registration-detail :deep(.state-message p) {
  margin-bottom: 0;
}
.association-confirm {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  margin: 0 18px 14px;
  padding: 11px 12px;
  border: 1px solid #dce6e8;
  border-radius: 8px;
  background: #f7fafb;
  color: #354b52;
  font-size: 0.74rem;
  line-height: 1.5;
}
.association-confirm input {
  flex: 0 0 auto;
  margin-top: 2px;
  accent-color: #007aa8;
}
@media (max-width: 900px) {
  .registration-page {
    padding: 4px 0 28px;
  }
  .registration-layout {
    grid-template-columns: minmax(250px, 0.85fr) minmax(0, 1.15fr);
    gap: 16px;
  }
  .registration-list,
  .registration-detail {
    padding: 18px;
  }
}
@media (max-width: 680px) {
  .registration-header {
    gap: 16px;
  }
  .registration-layout {
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
  }
  .registration-list ul {
    max-height: 430px;
  }
  .registration-detail form,
  .registration-modal form,
  .drawer-field-grid {
    grid-template-columns: 1fr;
  }
  .registration-drawer {
    --drawer-padding: 16px;
  }
  .table-scroll :is(th, td) {
    padding: 10px 12px;
  }
  .registration-answers {
    grid-template-columns: minmax(0, 1fr);
    gap: 4px;
  }
  .registration-answers dd {
    margin-bottom: 10px;
  }
  .registration-pagination {
    flex-wrap: wrap;
  }
  .registration-page {
    padding: 0 0 22px;
  }
  .registration-tabs {
    padding-left: 8px;
  }
  .registration-search {
    flex-wrap: wrap;
  }
  .registration-search input {
    width: 100%;
    flex: 1;
  }
  .registration-table td {
    white-space: normal;
  }
}
</style>
