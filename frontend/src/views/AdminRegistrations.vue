<script setup lang="ts">
import { computed, nextTick, onMounted, ref } from 'vue'
import AppButton from '../components/AppButton.vue'
import AppLayout from '../components/AppLayout.vue'
import StateMessage from '../components/StateMessage.vue'
import { ApiError, api } from '../auth'
import { useRoute } from 'vue-router'

type IntakeField = { key: string; label: string; type: 'text'; required: boolean; max_length: number; options?: string[]; source: string }
type IntakeForm = { code: string; title: string; source: string; source_sha256: string; approval_status: string; fields: IntakeField[]; excluded: Record<string, string> }
type RegistrationListItem = { id: number; status: string; form_code: string; patient_name: string | null; category: string; contact_name: string | null; contact_phone: string | null; created_at: string }
type RegistrationDetail = { id: number; status: string; form_code: string; form_title: string; answers: Record<string, string | null>; identity: Record<string, string | null>; created_at: string; updated_at: string; rm_number: string | null }
type ConfirmationGate = { enabled: boolean; blockers: string[] }
type RegistrationPage = { current_page: number; last_page: number; total: number }
type PatientCandidate = { id: number; full_name: string; demo_code: string; date_of_birth: string | null }

const forms = ref<IntakeForm[]>([]), registrations = ref<RegistrationListItem[]>([])
const selected = ref<RegistrationDetail | null>(null), gate = ref<ConfirmationGate>({ enabled: false, blockers: [] })
const loading = ref(false), saving = ref(false), error = ref(''), notice = ref('')
const creating = ref(false), selectedForm = ref(''), answers = ref<Record<string, string>>({})
const statusFilter = ref('ALL'), page = ref<RegistrationPage>({ current_page: 1, last_page: 1, total: 0 })
const search = ref(''), statusCounts = ref<Record<string, number>>({ ALL: 0, PENDING_VERIFICATION: 0, CONFIRMED: 0, REJECTED: 0 })
const formFilter = ref(''), filterOpen = ref(false)
const candidates = ref<PatientCandidate[]>([]), candidate = ref<PatientCandidate | null>(null), candidateLoading = ref(false), candidateError = ref('')
const identityReviewed = ref(false)
const activeForm = computed(() => forms.value.find(form => form.code === selectedForm.value) ?? null)
const editing = ref(false)
let registrationReturnFocusId: string | null = null
const route = useRoute()
const uatSynthetic = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
type OverlayElement = HTMLElement & { __uatOverlayCleanup?: () => void }
const vAccessibleDialog = {
  mounted(element: OverlayElement, binding: { value: () => void }) {
    const returnFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null
    const returnFocusId = returnFocus?.id || null
    const focusable = () => Array.from(element.querySelectorAll<HTMLElement>(
      'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
    )).filter(item => item.getAttribute('aria-hidden') !== 'true' && item.offsetParent !== null)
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
      const first = items[0], last = items[items.length - 1]
      if (event.shiftKey && (document.activeElement === first || !element.contains(document.activeElement))) {
        event.preventDefault(); last.focus()
      } else if (!event.shiftKey && (document.activeElement === last || !element.contains(document.activeElement))) {
        event.preventDefault(); first.focus()
      }
    }
    element.addEventListener('keydown', onKeydown)
    element.__uatOverlayCleanup = () => {
      element.removeEventListener('keydown', onKeydown)
      requestAnimationFrame(() => {
        const target = returnFocus?.isConnected ? returnFocus : (returnFocusId ? document.getElementById(returnFocusId) : null)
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
    if (value.status === 409) return 'Pendaftaran berubah atau kunci pengiriman digunakan untuk data berbeda. Muat ulang daftar.'
    if (value.status === 422) return 'Periksa kembali data formulir. Ada kolom yang tidak didukung atau pilihan tidak valid.'
    if (value.status === 503) return 'Konfirmasi dan penerbitan No. RM belum tersedia karena persetujuan format RM atau field identitas wajib belum dikonfigurasi.'
  }
  return 'Layanan pendaftaran belum dapat dijangkau. Silakan coba lagi.'
}

async function load(pageNumber = 1): Promise<void> {
  loading.value = true; error.value = ''
  try {
    const [formResult, listResult, ...results] = await Promise.all([
      api('/api/admin/patient-registrations/forms'),
      api(`/api/admin/patient-registrations?status=${encodeURIComponent(statusFilter.value)}&search=${encodeURIComponent(search.value)}&form_code=${encodeURIComponent(formFilter.value)}&page=${pageNumber}&per_page=20`),
      ...['ALL', 'PENDING_VERIFICATION', 'CONFIRMED', 'REJECTED'].map(status => api(`/api/admin/patient-registrations?status=${status}&search=${encodeURIComponent(search.value)}&form_code=${encodeURIComponent(formFilter.value)}&page=1&per_page=1`)),
    ])
    forms.value = formResult.data
    registrations.value = listResult.data
    page.value = { current_page: 1, last_page: 1, total: 0, ...listResult.meta }
    statusCounts.value = { ALL: results[0].meta.total, PENDING_VERIFICATION: results[1].meta.total, CONFIRMED: results[2].meta.total, REJECTED: results[3].meta.total }
  } catch (caught) { error.value = errorText(caught) }
  finally { loading.value = false }
}

function startNew(): void {
  selected.value = null; gate.value = { enabled: false, blockers: [] }
  selectedForm.value = forms.value[0]?.code ?? ''; answers.value = {}; creating.value = true
  error.value = ''; notice.value = ''
}

function cancelEdit(): void {
  creating.value = false; editing.value = false; selected.value = null; answers.value = {}; notice.value = ''; error.value = ''
}

function closeRegistration(): void {
  cancelEdit()
  const id = registrationReturnFocusId
  if (!id) return
  void nextTick(() => requestAnimationFrame(() => {
    const target = document.getElementById(id)
    if (target instanceof HTMLElement && target.isConnected) target.focus()
  }))
}

function closeCandidate(): void {
  candidate.value = null
  identityReviewed.value = false
}

async function openRegistration(id: number): Promise<void> {
  registrationReturnFocusId = document.activeElement instanceof HTMLElement ? document.activeElement.id || null : null
  error.value = ''; notice.value = ''; creating.value = false; editing.value = false
  try {
    const result = await api(`/api/admin/patient-registrations/${id}`)
    selected.value = result.data; gate.value = result.confirmation
    selectedForm.value = result.data.form_code; answers.value = { ...result.data.answers }
  } catch (caught) { error.value = errorText(caught) }
}

async function save(): Promise<void> {
  if (!activeForm.value) return
  saving.value = true; error.value = ''; notice.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    if (creating.value) {
      const result = await api('/api/admin/patient-registrations', 'POST', { form_code: selectedForm.value, answers: answers.value }, { 'Idempotency-Key': crypto.randomUUID() })
      notice.value = result.replayed ? 'Pengiriman yang sama sudah tercatat.' : 'Pendaftaran tersimpan sebagai menunggu verifikasi. No. RM belum diterbitkan.'
      creating.value = false
      await load()
      await openRegistration(result.data.id)
    } else if (selected.value) {
      const result = await api(`/api/admin/patient-registrations/${selected.value.id}`, 'PATCH', { answers: answers.value })
      selected.value = result.data
      editing.value = false
      notice.value = 'Perubahan data administratif tersimpan.'
      await load()
    }
  } catch (caught) { error.value = errorText(caught) }
  finally { saving.value = false }
}

async function confirmRegistration(): Promise<void> {
  if (!selected.value || (!uatSynthetic && !gate.value.enabled)) return
  saving.value = true; error.value = ''; notice.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    const result = uatSynthetic
      ? await api(`/api/provisional-uat/registrations/${selected.value.id}/confirm`, 'POST', {})
      : await api(`/api/admin/patient-registrations/${selected.value.id}/confirm`, 'POST', {})
    notice.value = uatSynthetic
      ? `Pasien sintetis ${result.data.demo_code} berhasil dibuat tanpa No. RM resmi.`
      : `Pendaftaran terkonfirmasi. No. RM: ${result.data.rm_number}`
    const registrationId = selected.value.id
    await load(); await openRegistration(registrationId)
    notice.value = uatSynthetic
      ? `Pasien sintetis ${result.data.demo_code} berhasil dibuat tanpa No. RM resmi.`
      : `Pendaftaran terkonfirmasi. No. RM: ${result.data.rm_number}`
  } catch (caught) { error.value = errorText(caught) }
  finally { saving.value = false }
}

function blockerText(code: string): string {
  return ({
    confirmation_disabled: 'Konfirmasi registrasi masih dinonaktifkan.',
    identity_fields_not_approved: 'Persetujuan field identitas belum tersedia.',
    required_identity_fields_not_configured: 'Field identitas wajib belum ditetapkan.',
    rm_format_not_approved_or_configured: 'Format resmi No. RM belum disetujui dan dikonfigurasi.',
  } as Record<string, string>)[code] ?? 'Konfirmasi belum tersedia.'
}

function statusLabel(status: string): string {
  return ({
    PENDING_VERIFICATION: 'Menunggu verifikasi',
    REJECTED: 'Ditolak',
    CONFIRMED: 'Terkonfirmasi',
  } as Record<string, string>)[status] ?? status
}

function statusClass(status: string): string {
  return `status-${status.toLowerCase().replaceAll('_', '-')}`
}

function formatDate(value: string): string {
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(value))
}

async function findCandidates(): Promise<void> {
  const patientName = selected.value?.identity.patient_name ?? selected.value?.answers.child_full_name ?? selected.value?.answers.patient_name
  if (!patientName) return
  candidateLoading.value = true; candidateError.value = ''; candidates.value = []; candidate.value = null
  try {
    const result = await api(`/api/provisional-uat/patients?q=${encodeURIComponent(patientName)}&per_page=10&page=1`)
    candidates.value = result.data.data
    if (!candidates.value.length) candidateError.value = 'Tidak ada pasien yang cocok dengan pencarian ini.'
  } catch (caught) { candidateError.value = errorText(caught) }
  finally { candidateLoading.value = false }
}

async function associateCandidate(): Promise<void> {
  if (!selected.value || !candidate.value || !identityReviewed.value || saving.value) return
  saving.value = true; candidateError.value = ''; error.value = ''; notice.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    const result = await api(`/api/provisional-uat/registrations/${selected.value.id}/associate`, 'POST', {
      patient_id: candidate.value.id, identity_confirmed: true,
    })
    const registrationId = selected.value.id
    notice.value = `Pendaftaran ditautkan ke ${result.data.demo_code}; profil pasien tidak digabung atau diubah.`
    candidate.value = null; identityReviewed.value = false
    await load(); await openRegistration(registrationId)
    notice.value = `Pendaftaran ditautkan ke ${result.data.demo_code}; profil pasien tidak digabung atau diubah.`
  } catch (caught) {
    candidateError.value = caught instanceof ApiError && caught.status === 404
      ? 'Target tidak ditemukan sebagai pasien DEMO. Muat ulang kandidat dan periksa kembali.'
      : caught instanceof ApiError && caught.status === 409
        ? 'Pendaftaran sudah berubah status. Muat ulang dan periksa kembali.'
        : errorText(caught)
  } finally { saving.value = false }
}

onMounted(async () => {
  await load()
  if (route.query.new === '1' && forms.value.length) startNew()
})
</script>

<template>
  <AppLayout workspace="admin">
    <section class="registration-page" aria-labelledby="registration-title" :aria-busy="loading">
      <header class="registration-header">
        <div class="registration-heading"><p class="eyebrow">INTAKE ADMINISTRATIF</p><h1 id="registration-title">Pendaftaran masuk</h1>
          <p>Periksa kelengkapan data sebelum menghubungkan atau membuat pasien.</p></div>
        <AppButton v-show="!creating" type="button" :disabled="loading || forms.length === 0" @click="startNew">＋ Input pendaftaran</AppButton>
      </header>

      <div class="admin-notice"><span aria-hidden="true">!</span><p><strong>Pendaftaran bukan rekam medis</strong> — Verifikasi data tidak otomatis menerbitkan RM, membuat janji, atau menyetujui dokumen klinis.</p></div>

      <StateMessage v-if="error" kind="error" role="alert">{{ error }}</StateMessage>
      <StateMessage v-if="notice" kind="success" role="status">{{ notice }}</StateMessage>
      <p v-if="loading" role="status" aria-live="polite">Memuat pendaftaran…</p>

      <section v-if="!loading" class="jmc-registration-table" aria-label="Daftar pendaftaran masuk">
        <div class="registration-tabs" role="tablist" aria-label="Filter status pendaftaran">
          <button v-for="tab in [{ label: 'Semua', status: 'ALL' }, { label: 'Perlu diperiksa', status: 'PENDING_VERIFICATION' }, { label: 'Terverifikasi', status: 'CONFIRMED' }, { label: 'Ditolak', status: 'REJECTED' }]" :key="tab.status" type="button" role="tab" :aria-selected="statusFilter === tab.status" :class="{ active: statusFilter === tab.status }" @click="statusFilter = tab.status; load(1)">{{ tab.label }} <b>{{ statusCounts[tab.status]?.toLocaleString('id-ID') ?? 0 }}</b></button>
        </div>
        <form class="registration-search" role="search" @submit.prevent="load(1)"><input v-model="search" aria-label="Cari pendaftaran" type="search" placeholder="Cari nama, kode, atau kontak"><button type="submit">⌕ <span class="sr-only">Cari</span></button><button type="button" class="filter-button" :aria-expanded="filterOpen" @click="filterOpen = !filterOpen">☷ Filter</button><label v-if="filterOpen" class="form-filter">Formulir<select v-model="formFilter" @change="load(1)"><option value="">Semua formulir</option><option value="FORM-001">FORM-001 · Anak</option><option value="FORM-002">FORM-002 · Dewasa</option></select></label></form>
        <div class="table-scroll"><table><thead><tr><th>Kode</th><th>Pasien</th><th>Kategori</th><th>Kontak utama</th><th>Kebutuhan</th><th>Dikirim</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
          <tr v-for="item in registrations" :key="item.id"><td class="registration-code">REG-{{ String(item.id).padStart(4, '0') }}</td><td><span class="patient-chip">{{ (item.patient_name || 'P').slice(0, 2).toLocaleUpperCase('id-ID') }}</span><b>{{ item.patient_name || 'Nama belum diisi' }}</b><small>{{ item.form_code }}</small></td><td><span class="category-chip">{{ item.category }}</span></td><td>{{ item.contact_name || '—' }}<small>{{ item.contact_phone || '' }}</small></td><td>—</td><td>{{ new Date(item.created_at).toLocaleDateString('id-ID') }}<small>{{ new Date(item.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}</small></td><td><span class="status-badge" :class="statusClass(item.status)">{{ statusLabel(item.status) }}</span></td><td><button :id="`registration-open-${item.id}`" type="button" class="inspect-button" @click="openRegistration(item.id)">Periksa</button></td></tr>
          <tr v-if="registrations.length === 0"><td colspan="8" class="empty-state">Belum ada pendaftaran pada status ini.</td></tr>
        </tbody></table></div>
        <footer class="table-footer"><span>Menampilkan {{ registrations.length }} dari {{ page.total }} pendaftaran</span><nav v-if="page.last_page > 1" aria-label="Halaman pendaftaran"><button type="button" :disabled="page.current_page <= 1" @click="load(page.current_page - 1)">‹</button><span>{{ page.current_page }} / {{ page.last_page }}</span><button type="button" :disabled="page.current_page >= page.last_page" @click="load(page.current_page + 1)">›</button></nav></footer>
      </section>

      <div v-if="creating" class="registration-overlay" @click.self="cancelEdit"><section class="registration-modal" role="dialog" aria-modal="true" tabindex="-1" v-accessible-dialog="cancelEdit" aria-labelledby="new-registration-title"><header><div><h2 id="new-registration-title">Input pendaftaran</h2><p>Gunakan saat data diterima melalui WhatsApp atau meja admin.</p></div><button type="button" aria-label="Tutup" @click="cancelEdit">×</button></header><label for="intake-form">Formulir sumber JMC</label><select id="intake-form" v-model="selectedForm" @change="answers = {}"><option v-for="form in forms" :key="form.code" :value="form.code">{{ form.code }} — {{ form.title }}</option></select><StateMessage v-if="activeForm" kind="info">Input mengikuti field terverifikasi dari sumber. Formulir klinis dan No. RM tidak diproses di sini.</StateMessage><form v-if="activeForm" @submit.prevent="save"><div v-for="field in activeForm.fields" :key="field.key" class="intake-field"><label :for="`intake-${field.key}`">{{ field.label }}</label><select v-if="field.options" :id="`intake-${field.key}`" v-model="answers[field.key]" :required="field.required"><option value="">Pilih jika diketahui</option><option v-for="option in field.options" :key="option" :value="option">{{ option }}</option></select><textarea v-else-if="field.key.includes('address')" :id="`intake-${field.key}`" v-model="answers[field.key]" :maxlength="field.max_length" rows="2"/><input v-else :id="`intake-${field.key}`" v-model="answers[field.key]" type="text" :maxlength="field.max_length" :required="field.required"/><small>{{ field.source }}</small></div><footer><button type="button" class="secondary-button" @click="cancelEdit">Batal</button><AppButton type="submit" :disabled="saving">{{ saving ? 'Menyimpan…' : 'Simpan' }}</AppButton></footer></form></section></div>

      <div v-if="selected" class="registration-overlay" @click.self="closeRegistration"><aside class="registration-drawer" role="dialog" aria-modal="true" tabindex="-1" v-accessible-dialog="closeRegistration" aria-labelledby="detail-title"><header><div><h2 id="detail-title">Periksa pendaftaran</h2><p>REG-{{ String(selected.id).padStart(4, '0') }} · {{ formatDate(selected.created_at) }}</p></div><button type="button" aria-label="Tutup" @click="closeRegistration">×</button></header><StateMessage kind="info"><strong>Pemeriksaan administratif</strong><br>Identitas dan kebutuhan layanan dapat diperiksa. Dokumen klinis tidak ditinjau di sini.</StateMessage><button v-if="selected.status === 'PENDING_VERIFICATION' && !editing" type="button" class="edit-registration" @click="editing = true">Ubah data</button><button v-if="selected.status === 'PENDING_VERIFICATION'" type="button" class="edit-registration" @click="findCandidates">Bandingkan kandidat pasien</button><p v-if="candidateLoading" class="candidate-state" role="status">Mencari pasien terdaftar…</p><p v-if="candidateError" class="candidate-state" role="status">{{ candidateError }}</p><ul v-if="candidates.length" class="candidate-list"><li v-for="item in candidates" :key="item.id"><div><b>{{ item.full_name }}</b><small>{{ item.demo_code }} · Lahir {{ item.date_of_birth || 'tanggal belum tersedia' }}</small></div><button type="button" @click="candidate = item; identityReviewed = false">Bandingkan</button></li></ul><form v-if="editing && activeForm" class="drawer-edit-form" @submit.prevent="save"><div v-for="field in activeForm.fields" :key="field.key" class="intake-field"><label :for="`edit-${field.key}`">{{ field.label }}</label><select v-if="field.options" :id="`edit-${field.key}`" v-model="answers[field.key]" :required="field.required"><option value="">Pilih jika diketahui</option><option v-for="option in field.options" :key="option" :value="option">{{ option }}</option></select><textarea v-else-if="field.key.includes('address')" :id="`edit-${field.key}`" v-model="answers[field.key]" :maxlength="field.max_length" rows="2"/><input v-else :id="`edit-${field.key}`" v-model="answers[field.key]" type="text" :maxlength="field.max_length" :required="field.required"/></div><footer><button type="button" class="secondary-button" @click="editing = false">Batal</button><AppButton type="submit" :disabled="saving">Simpan perubahan</AppButton></footer></form><dl v-else class="registration-answers"><template v-for="field in activeForm?.fields ?? []" :key="field.key"><dt>{{ field.label }}</dt><dd>{{ selected.answers[field.key] || '—' }}</dd></template></dl><h3>Aktivitas pendaftaran</h3><ol class="activity-list"><li>Form diterima <small>{{ formatDate(selected.created_at) }}</small></li><li v-if="selected.status === 'PENDING_VERIFICATION'">Menunggu pemeriksaan admin</li><li v-else>{{ statusLabel(selected.status) }}</li></ol><StateMessage v-if="selected.status === 'PENDING_VERIFICATION'" kind="info"><strong>{{ uatSynthetic ? 'Konfirmasi membuat pasien DEMO tanpa No. RM resmi.' : 'No. RM belum diterbitkan.' }}</strong><ul v-if="!gate.enabled && !uatSynthetic"><li v-for="blocker in gate.blockers" :key="blocker">{{ blockerText(blocker) }}</li></ul></StateMessage><p v-if="selected.rm_number" class="issued-rm">No. RM: <strong>{{ selected.rm_number }}</strong></p><footer><button type="button" class="secondary-button" @click="closeRegistration">Tutup</button><button type="button" class="secondary-button" disabled title="Permintaan informasi belum didukung backend">Minta informasi</button><AppButton v-if="selected.status === 'PENDING_VERIFICATION'" type="button" :disabled="saving || (!gate.enabled && !uatSynthetic)" @click="confirmRegistration">{{ uatSynthetic ? 'Buat pasien DEMO' : 'Buat pasien baru' }}</AppButton></footer></aside></div>
      <div v-if="candidate && selected" class="registration-overlay comparison-overlay" @click.self="closeCandidate"><section class="comparison-modal" role="dialog" aria-modal="true" tabindex="-1" v-accessible-dialog="closeCandidate" aria-labelledby="compare-title"><header><div><h2 id="compare-title">Bandingkan kandidat pasien</h2><p>REG-{{ String(selected.id).padStart(4, '0') }} · Pemeriksaan manual</p></div><button type="button" aria-label="Tutup" @click="closeCandidate">×</button></header><StateMessage kind="error"><strong>Data serupa ditemukan</strong><br>Kesamaan data wajib diperiksa manual. SITARA tidak menggabungkan pasien secara otomatis.</StateMessage><StateMessage v-if="candidateError" kind="error" role="alert">{{ candidateError }}</StateMessage><div class="comparison-cards"><article><h3>Pendaftaran baru</h3><dl><dt>Nama</dt><dd>{{ selected.identity.patient_name || selected.answers.child_full_name || selected.answers.patient_name || '—' }}</dd><dt>Tanggal lahir</dt><dd>{{ selected.identity.birth_place_date || 'Tidak tersedia pada ringkasan ini' }}</dd><dt>Kontak</dt><dd>{{ selected.answers.closest_contact_name || selected.answers.guardian_name || '—' }}</dd></dl></article><article><h3>Pasien terdaftar</h3><dl><dt>Nama</dt><dd>{{ candidate.full_name }}</dd><dt>Kode pasien DEMO</dt><dd>{{ candidate.demo_code }}</dd><dt>Tanggal lahir</dt><dd>{{ candidate.date_of_birth || 'Tidak tersedia' }}</dd></dl></article></div><label class="association-confirm"><input v-model="identityReviewed" type="checkbox"> Saya sudah mencocokkan identitas dan memastikan pendaftaran ini milik pasien DEMO tersebut.</label><footer><button type="button" class="secondary-button" @click="closeCandidate">Bukan pasien yang sama</button><AppButton type="button" :disabled="saving || !identityReviewed" @click="associateCandidate">{{ saving ? 'Menautkan…' : 'Gunakan pasien DEMO ini' }}</AppButton></footer></section></div>
    </section>
  </AppLayout>
</template>

<style scoped>
.admin-notice{display:flex;align-items:center;gap:12px;margin:-8px 0 16px;padding:12px 14px;border:1px solid #f1d69b;border-radius:9px;background:#fff5df;color:#79500d;font-size:.8rem;line-height:1.45}.admin-notice>span{display:grid;place-items:center;width:24px;height:24px;flex:none;border-radius:7px;background:#ffebc2;font-weight:800}.admin-notice p{margin:0}
.jmc-registration-table{overflow:hidden;border:1px solid #dfe8e9;border-radius:13px;background:#fff;box-shadow:0 5px 18px rgb(30 57 60 / 4%)}
.registration-tabs{display:flex;gap:5px;overflow:auto;padding:12px 14px 8px;border-bottom:1px solid #edf1f2}.registration-tabs button{display:flex;align-items:center;gap:7px;flex:none;padding:8px 12px;border:0;border-radius:7px;background:transparent;color:#657781;font-size:.74rem;font-weight:650;cursor:pointer}.registration-tabs button.active{background:#edf5f5;color:#263d45}.registration-tabs b{padding:2px 6px;border-radius:10px;background:#e1f3fa;color:#126b94;font-size:.65rem}
.registration-search{display:flex;align-items:center;gap:8px;padding:9px 14px;border-bottom:1px solid #e8eef0}.registration-search input{width:min(330px,55vw);min-height:38px;padding:8px 11px;border:1px solid #dce6e8;border-radius:7px;background:#fafcfc;color:#263d45;font:inherit;font-size:.76rem}.registration-search>button,.filter-button{min-height:36px;padding:7px 11px;border:1px solid #dce6e8;border-radius:7px;background:#fff;color:#465c64;font-size:.75rem;font-weight:650;cursor:pointer}.table-scroll{overflow:auto}.table-scroll table{width:100%;border-collapse:collapse;min-width:850px;text-align:left}.table-scroll th{padding:10px 12px;background:#f7fafa;color:#5c6d74;font-size:.64rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap}.table-scroll td{padding:12px;border-top:1px solid #e8eef0;color:#344b54;font-size:.74rem;vertical-align:middle}.table-scroll td:nth-child(2){min-width:155px}.table-scroll td>b{display:inline-block;max-width:120px;color:#29424c;vertical-align:middle}.table-scroll td small{display:block;margin:3px 0 0 39px;color:#5f7076;font-size:.65rem}.table-scroll td:nth-child(4) small,.table-scroll td:nth-child(6) small{margin-left:0}.registration-code{font-family:ui-monospace,monospace;color:#394f57!important}.patient-chip{display:inline-grid;place-items:center;width:28px;height:28px;margin-right:8px;border-radius:50%;background:#dff2ee;color:#006253;font-size:.64rem;font-weight:750;vertical-align:middle}.category-chip{padding:4px 8px;border-radius:14px;background:#eaf1f1;color:#49626a;font-size:.65rem}.inspect-button{padding:6px 10px;border:1px solid #49b9f4;border-radius:6px;background:#fff;color:#0878a9;font-size:.7rem;font-weight:700;white-space:nowrap;cursor:pointer}.table-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;color:#5f6e74;font-size:.69rem}.table-footer nav{display:flex;align-items:center;gap:7px}.table-footer button{width:30px;height:30px;border:1px solid #dce6e8;border-radius:6px;background:#fff;color:#4a6068;cursor:pointer}.table-footer button:disabled{opacity:.45;cursor:not-allowed}.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.form-filter{display:flex;align-items:center;gap:8px;color:#657781;font-size:.72rem}.form-filter select{min-height:34px;padding:6px 9px;border:1px solid #dce6e8;border-radius:6px;background:#fff;color:#344b54;font:inherit;font-size:.72rem}
.registration-overlay{position:fixed;z-index:50;inset:0;display:flex;justify-content:flex-end;background:rgb(11 20 29 / 62%)}.registration-drawer{display:flex;flex-direction:column;width:min(520px,100%);height:100%;overflow:auto;background:#fff;box-shadow:-12px 0 36px rgb(0 0 0 / 16%)}.registration-modal{align-self:center;width:min(520px,calc(100% - 24px));max-height:calc(100% - 24px);overflow:auto;margin:auto;border-radius:12px;background:#fff;box-shadow:0 15px 50px #0005}.registration-modal>header,.registration-drawer>header{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;padding:18px 20px;border-bottom:1px solid #e5ecee}.registration-modal h2,.registration-drawer h2{margin:0;color:#263a42;font-size:1.05rem}.registration-modal header p,.registration-drawer header p{margin:4px 0 0;color:#5c6d73;font-size:.72rem}.registration-modal header>button,.registration-drawer header>button{width:30px;height:30px;border:0;border-radius:7px;background:#edf3f3;color:#5c7278;font-size:1.2rem;cursor:pointer}.registration-modal>label,.registration-modal>select{display:block;margin:14px 18px 0}.registration-modal>label{color:#354b52;font-size:.78rem;font-weight:650}.registration-modal>select{width:calc(100% - 36px);min-height:40px;padding:8px;border:1px solid #dce6e8;border-radius:7px;background:white}.registration-modal :deep(.state-message){margin:14px 18px}.registration-modal form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px;padding:14px 18px 18px}.registration-modal form footer,.drawer-edit-form footer{display:flex;justify-content:flex-end;gap:8px;grid-column:1/-1;padding-top:12px;border-top:1px solid #e7edef}.registration-drawer>:deep(.state-message){margin:14px 16px 10px}.registration-drawer .registration-answers{margin:12px 18px}.registration-drawer h3{margin:12px 18px 0;font-size:.87rem;color:#2b4149}.registration-drawer .activity-list{margin:10px 22px 18px;padding-left:20px;color:#344b54;font-size:.76rem}.activity-list li{padding:7px 0}.activity-list small{display:block;color:#5e6e73;font-size:.68rem}.registration-drawer>footer{display:flex;justify-content:flex-end;gap:8px;margin-top:auto;padding:13px 18px;border-top:1px solid #e5ecee}.edit-registration{align-self:flex-start;margin:4px 18px;padding:7px 10px;border:1px solid #dce6e8;border-radius:6px;background:#fff;color:#126481;font-size:.74rem;font-weight:700;cursor:pointer}.drawer-edit-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:8px 18px}.drawer-edit-form :deep(.app-button){width:auto;height:36px;padding:7px 12px}
.candidate-state{margin:8px 18px;color:#72848b;font-size:.72rem}.candidate-list{display:grid;gap:6px;margin:0 18px 12px;padding:0;list-style:none}.candidate-list li{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:9px;border:1px solid #e5ecee;border-radius:7px;color:#344b54;font-size:.73rem}.candidate-list small{display:block;margin-top:4px;color:#5e6e73;font-size:.66rem}.candidate-list button{padding:6px 9px;border:1px solid #4dbcf3;border-radius:6px;background:white;color:#08719e;font-size:.68rem;font-weight:700;cursor:pointer}.comparison-overlay{z-index:60;justify-content:center;align-items:center;padding:16px}.comparison-modal{width:min(760px,100%);max-height:calc(100svh - 32px);overflow:auto;border-radius:11px;background:white;box-shadow:0 18px 50px #0005}.comparison-modal>header,.comparison-modal>footer{display:flex;align-items:center;justify-content:space-between;gap:14px;padding:16px 19px;border-bottom:1px solid #e5ecee}.comparison-modal>header h2{margin:0;color:#293e46;font-size:1rem}.comparison-modal>header p{margin:4px 0 0;color:#5b6b70;font-size:.68rem}.comparison-modal>header button{width:29px;height:29px;border:0;border-radius:7px;background:#edf3f3;color:#5c7278;font-size:1.1rem}.comparison-modal>:deep(.state-message){margin:14px 18px}.comparison-cards{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:0 18px 18px}.comparison-cards article{padding:13px;border:1px solid #dce8e6;border-radius:8px;background:#f4faf8}.comparison-cards article+article{background:white}.comparison-cards h3{margin:0 0 12px;color:#30464e;font-size:.78rem}.comparison-cards dl{display:grid;grid-template-columns:1fr;gap:5px;margin:0}.comparison-cards dt{color:#5d6d72;font-size:.62rem;text-transform:uppercase}.comparison-cards dd{margin:0 0 6px;color:#344a52;font-size:.75rem;font-weight:650;overflow-wrap:anywhere}.comparison-modal>footer{justify-content:flex-end;border-top:1px solid #e5ecee;border-bottom:0}
.registration-page{width:min(100%,1280px);max-width:none;margin:0 auto;padding:12px 4px 36px;color:#213229}
.registration-header{display:flex;align-items:center;justify-content:space-between;gap:28px;margin:0 0 28px;padding:4px 0 24px;border-bottom:1px solid #e0e7e2}
.registration-heading{min-width:0;max-width:670px}
.registration-heading h1{margin:3px 0 8px;color:#1f3128;font-size:clamp(1.7rem,2vw,2.15rem);letter-spacing:-.045em;line-height:1.16}
.registration-heading>p:last-child{max-width:580px;color:#607067;font-size:.98rem;line-height:1.6}
.registration-header :deep(.app-button){width:auto;min-width:210px;min-height:48px;height:auto;padding:13px 22px;border-radius:10px;box-shadow:0 5px 14px rgb(19 113 74 / 10%)}
.eyebrow{margin:0;color:#405a49;font-size:.72rem;letter-spacing:.13em;font-weight:700}
.registration-layout{display:grid;grid-template-columns:minmax(310px,.85fr) minmax(0,1.65fr);align-items:start;gap:22px}
.registration-list,.registration-detail{min-width:0;padding:22px;border:1px solid #dbe5dd;border-radius:16px;background:#fff;box-shadow:0 5px 18px rgb(34 55 43 / 4%)}
.registration-list-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px}
.section-kicker{margin-bottom:5px;color:#84938a;font-size:.65rem;letter-spacing:.12em;font-weight:700}
.registration-list h2,.registration-detail h2{margin:0;color:#26382e;font-size:1.15rem;line-height:1.35}
.registration-count{display:grid;place-items:center;min-width:38px;height:30px;padding:0 10px;border-radius:999px;background:#edf5ee;color:#42644b;font-size:.82rem;font-weight:700}
.registration-filter{display:block;margin:0 0 7px;color:#43554a;font-size:.82rem;font-weight:600}
.registration-list>select{box-sizing:border-box;width:100%;min-height:44px;margin-bottom:12px;padding:10px 12px;border:1px solid #d1ddd4;border-radius:9px;background:#fbfcfb;color:#304239;font:inherit;font-size:.9rem}
.registration-list>select:focus-visible,.intake-field input:focus-visible,.intake-field select:focus-visible,.intake-field textarea:focus-visible{outline:3px solid rgb(20 121 75 / 22%);border-color:#4e9267;outline-offset:1px}
.registration-list ul{max-height:min(65svh,720px);overflow:auto;overscroll-behavior:contain;list-style:none;margin:0;padding:0}
.registration-list li+li{border-top:1px solid #edf0ed}
.registration-list-item{display:grid;gap:6px;width:100%;padding:13px 10px;border:0;border-radius:9px;background:transparent;color:inherit;text-align:left;cursor:pointer;transition:background-color .15s ease}
.registration-list-item:hover{background:#f7faf7}
.registration-list-item[aria-current=true]{background:#edf7ef;box-shadow:inset 3px 0 #428255}
.registration-item-title{color:#26382e;font-size:.91rem;font-weight:650;line-height:1.35}
.registration-item-meta{display:flex;align-items:center;flex-wrap:wrap;gap:7px;color:#78877e;font-size:.76rem}
.status-badge{display:inline-flex;align-items:center;min-height:22px;padding:3px 8px;border-radius:999px;font-size:.68rem;font-weight:650;line-height:1.2}
.status-pending-verification{background:#fff5df;color:#866216}
.status-rejected{background:#fff0ee;color:#a44d42}
.status-confirmed{background:#eaf6ed;color:#3a7549}
.registration-list-item time{color:#849189;font-size:.72rem}
.registration-pagination{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-top:16px;padding-top:14px;border-top:1px solid #edf0ed}
.registration-pagination span{color:#6f7d74;font-size:.78rem}
.secondary-button{min-height:36px;padding:8px 12px;border:1px solid #d2ded5;border-radius:8px;background:#fff;color:#3f5847;font-size:.79rem;font-weight:600;cursor:pointer}
.secondary-button:hover:not(:disabled){border-color:#9eb9a4;background:#f7faf7}
.secondary-button:disabled{opacity:.5;cursor:not-allowed}
.registration-detail{min-height:240px;padding:24px}
.registration-detail-empty{display:flex;align-items:flex-start;flex-direction:column;min-height:160px;padding:24px}
.detail-empty-icon{display:grid;place-items:center;width:38px;height:38px;margin-bottom:14px;border-radius:11px;background:#eff6f0;color:#477453;font-size:1.2rem}
.registration-detail-empty p{max-width:430px;margin-top:8px;color:#748178;font-size:.9rem;line-height:1.55}
.registration-detail>p{margin:12px 0;color:#56685d}
.registration-detail form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
.registration-detail>label{display:block;margin:10px 0 6px}
.registration-detail>select,.intake-field input,.intake-field select,.intake-field textarea{box-sizing:border-box;width:100%;min-height:44px;padding:10px 12px;border:1px solid #ccd9cf;border-radius:9px;background:#fff;color:#304239;font:inherit}
.intake-field{display:grid;gap:7px}
.intake-field label,.registration-detail form label{color:#35483c;font-size:.86rem;font-weight:600}
.intake-field small{color:#5e6b62;font-size:.73rem;line-height:1.4}
.registration-actions{display:flex;align-items:center;flex-wrap:wrap;gap:12px;grid-column:1/-1;margin-top:8px}
.registration-actions :deep(.app-button){width:auto;min-width:180px;height:44px;border-radius:9px}
.privacy-note,.empty-state{color:#718078;font-size:.88rem;line-height:1.55}
.registration-answers{display:grid;grid-template-columns:minmax(180px,1fr) 2fr;gap:10px 16px;margin-top:18px}
.registration-answers dt{color:#607067;font-size:.84rem;font-weight:600}
.registration-answers dd{margin:0;color:#2f4036;font-size:.9rem;overflow-wrap:anywhere}
.issued-rm{padding:14px;border-radius:10px;background:#edf7ef;color:#345d3d}
.registration-detail :deep(.state-message){margin:16px 0;padding:14px 16px;border-radius:10px}
.registration-detail :deep(.state-message ul){margin:8px 0}
.registration-detail :deep(.state-message p){margin-bottom:0}
.association-confirm{display:flex;align-items:flex-start;gap:9px;margin:0 18px 14px;padding:11px 12px;border:1px solid #dce6e8;border-radius:8px;background:#f7fafb;color:#354b52;font-size:.74rem;line-height:1.5}.association-confirm input{flex:0 0 auto;margin-top:2px;accent-color:#007aa8}
@media(max-width:900px){.registration-page{padding:4px 0 28px}.registration-layout{grid-template-columns:minmax(250px,.85fr) minmax(0,1.15fr);gap:16px}.registration-list,.registration-detail{padding:18px}}
@media(max-width:680px){.registration-header{align-items:stretch;flex-direction:column;gap:16px;margin-bottom:18px;padding-bottom:18px}.registration-header :deep(.app-button){width:100%;min-width:0}.registration-layout{grid-template-columns:minmax(0,1fr);gap:14px}.registration-list ul{max-height:430px}.registration-detail form,.registration-modal form,.drawer-edit-form{grid-template-columns:1fr}.registration-answers{grid-template-columns:minmax(0,1fr);gap:4px}.registration-answers dd{margin-bottom:10px}.registration-pagination{flex-wrap:wrap}.registration-page{padding:0 0 22px}.registration-tabs{padding-left:8px}.registration-search{flex-wrap:wrap}.registration-search input{width:100%;flex:1}.registration-table td{white-space:normal}.table-footer{flex-wrap:wrap}.admin-notice{align-items:flex-start}}
</style>
