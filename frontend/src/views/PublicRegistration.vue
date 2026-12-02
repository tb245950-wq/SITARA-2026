<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute } from 'vue-router'
import { api } from '../auth'

type Field = { key: string; label: string; type?: 'text' | 'date' | 'tel' | 'textarea' | 'select' | 'checkbox' | 'radio'; options?: string[]; required?: boolean; wide?: boolean }
const route = useRoute()
const uatSynthetic = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
const isChild = computed(() => route.params.category === 'anak')
const title = computed(() => `Pendaftaran pasien ${isChild.value ? 'anak' : 'dewasa'}`)
const steps = computed(() => isChild.value
  ? [{ title: 'Data Anak', subtitle: 'Profil Pasien' }, { title: 'Orang Tua', subtitle: 'Wali / Kontak' }, { title: 'Kebutuhan', subtitle: 'Dokumen & Terapi' }, { title: 'Periksa', subtitle: 'Review & Kirim' }]
  : [{ title: 'Data Diri', subtitle: 'Identitas & Kontak' }, { title: 'Kebutuhan Awal', subtitle: 'Konsultasi & Dokumen' }, { title: 'Periksa', subtitle: 'Review & Kirim' }])
const childIdentity: Field[] = [
  { key: 'child_name', label: 'Nama Lengkap Anak', required: true },
  { key: 'child_birth_place', label: 'Tempat Lahir', required: true },
  { key: 'child_birth_date', label: 'Tanggal Lahir', type: 'date', required: true },
  { key: 'child_sex', label: 'Jenis Kelamin', type: 'select', options: ['L', 'P'], required: true },
  { key: 'child_address', label: 'Alamat Tempat Tinggal Saat Ini', type: 'textarea', required: true, wide: true },
  { key: 'child_not_school', label: 'Anak belum bersekolah / masih dalam pengasuhan di rumah', type: 'checkbox', wide: true },
  { key: 'child_school', label: 'Nama Sekolah / PAUD / TK' },
  { key: 'child_grade', label: 'Kelas / Jenjang Saat Ini' },
]
const childGuardian: Field[] = [
  { key: 'guardian_name', label: 'Nama Orang Tua / Wali', required: true, wide: true },
  { key: 'guardian_relationship', label: 'Hubungan dengan Anak', required: true },
  { key: 'guardian_phone', label: 'Nomor HP / WhatsApp', type: 'tel', required: true },
  { key: 'notification_consent', label: 'Saya bersedia menerima notifikasi pengingat jadwal dan koordinasi terkait medis pasien melalui WhatsApp/telepon resmi JMC.', type: 'checkbox', wide: true },
]
const childNeeds: Field[] = [
  { key: 'child_concern', label: 'Keluhan atau Kebutuhan Utama', type: 'textarea', required: true, wide: true },
  { key: 'child_previous_jmc', label: 'Apakah anak pernah menjalani terapi/konsultasi di JMC sebelumnya?', type: 'radio', options: ['Pernah', 'Belum pernah', 'Tidak yakin'], required: true, wide: true },
  { key: 'child_service', label: 'Layanan yang Ingin Dituju', type: 'select', options: ['Klinik Tumbuh Kembang & Terapi Wicara Anak'], required: true, wide: true },
]
const adultIdentity: Field[] = [
  { key: 'adult_name', label: 'Nama Lengkap', required: true, wide: true },
  { key: 'adult_birth_place', label: 'Tempat Lahir', required: true },
  { key: 'adult_birth_date', label: 'Tanggal Lahir', type: 'date', required: true },
  { key: 'adult_address', label: 'Alamat Domisili Saat Ini', type: 'textarea', required: true, wide: true },
  { key: 'adult_phone', label: 'Nomor HP yang Dapat Dihubungi', type: 'tel', required: true, wide: true },
]
const adultNeeds: Field[] = [
  { key: 'adult_concern', label: 'Kebutuhan yang Ingin Dikonsultasikan', type: 'textarea', required: true, wide: true },
  { key: 'adult_service', label: 'Layanan yang Ingin Ditanyakan', type: 'select', options: ['Psikologi Dewasa'], required: true, wide: true },
]
const identityFields = computed(() => isChild.value ? childIdentity : adultIdentity)
const guardianFields = computed(() => isChild.value ? childGuardian : [])
const needsFields = computed(() => isChild.value ? childNeeds : adultNeeds)
const values = reactive<Record<string, any>>({})
const currentStep = ref(0)
const selectedFiles = ref<File[]>([])
const declarationAccepted = ref(false)
const submitting = ref(false)
const submissionId = ref<number|null>(null)
const submissionError = ref('')
const draftBusy = ref(false)
const draftNotice = ref('')
const draftError = ref('')
const draftToken = ref('')
const uploadInput = ref<HTMLInputElement | null>(null)
const allFields = computed(() => [...identityFields.value, ...guardianFields.value, ...needsFields.value])
const pageFields = computed(() => isChild.value
  ? [identityFields.value, guardianFields.value, needsFields.value]
  : [identityFields.value, needsFields.value])
const reviewGroups = computed(() => isChild.value
  ? [identityFields.value, guardianFields.value, needsFields.value]
  : [identityFields.value, needsFields.value])
const progress = computed(() => ((currentStep.value + 1) / steps.value.length) * 100)
const birthDateKey = computed(() => isChild.value ? 'child_birth_date' : 'adult_birth_date')
const ageText = computed(() => {
  const birthValue = values[birthDateKey.value]
  if (typeof birthValue !== 'string' || !birthValue) return 'Dihitung otomatis dari tanggal lahir yang Anda isi.'
  const birth = new Date(`${birthValue}T00:00:00`)
  if (Number.isNaN(birth.getTime())) return 'Dihitung otomatis dari tanggal lahir yang Anda isi.'
  const today = new Date()
  let years = today.getFullYear() - birth.getFullYear()
  let months = today.getMonth() - birth.getMonth()
  if (today.getDate() < birth.getDate()) months--
  if (months < 0) { years--; months += 12 }
  if (years < 0) return 'Tanggal lahir belum valid.'
  return `${years} tahun ${months} bulan`
})
const filledCount = computed(() => allFields.value.filter(field => {
  const value = values[field.key]
  return typeof value === 'boolean' ? value : Boolean(value?.trim())
}).length + selectedFiles.value.length)

function fieldValue(key: string): string {
  const value = values[key]
  if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak'
  return typeof value === 'string' ? value : ''
}
function showField(key: string): boolean { return !(['child_school', 'child_grade'].includes(key) && values.child_not_school === true) }
function chooseFiles(event: Event) {
  const input = event.target as HTMLInputElement
  if (input.files) selectedFiles.value = [...selectedFiles.value, ...Array.from(input.files)]
  input.value = ''
}
function removeFile(index: number) { selectedFiles.value.splice(index, 1) }
async function submitRegistration() {
  submissionError.value = ''
  if (!uatSynthetic) { submissionError.value = 'Pengiriman formulir belum diaktifkan pada lingkungan ini.'; return }
  if (!declarationAccepted.value) { submissionError.value = 'Centang pernyataan sebelum mengirim.'; return }
  if (selectedFiles.value.length) { submissionError.value = 'Lampiran berkas belum tersedia pada sandbox UAT. Hapus lampiran untuk melanjutkan.'; return }
  submitting.value = true
  try {
    const child = isChild.value
    const answers = child ? {
      child_full_name: values.child_name, child_sex: values.child_sex,
      child_birth_place_date: `${values.child_birth_place}, ${values.child_birth_date}`,
      child_address: values.child_address, closest_contact_name: values.guardian_name,
      closest_contact_phone: values.guardian_phone,
    } : {
      patient_name: values.adult_name, birth_place_date: `${values.adult_birth_place}, ${values.adult_birth_date}`,
      address: values.adult_address, phone: values.adult_phone,
    }
    await api('/sanctum/csrf-cookie')
    const result = await api('/api/provisional-uat/public-registrations', 'POST', {
      form_code: child ? 'FORM-001' : 'FORM-002', answers,
      service_requested: child ? values.child_service : values.adult_service,
      reminder_consent: child && values.notification_consent === true,
      request_summary: child ? values.child_concern : values.adult_concern,
    }, { 'Idempotency-Key': crypto.randomUUID() }) as { data: { id: number } }
    submissionId.value = result.data.id
    if (draftToken.value) {
      try {
        await api('/sanctum/csrf-cookie')
        await api('/api/provisional-uat/public-registration-drafts', 'DELETE', undefined, { 'X-UAT-Draft-Token': draftToken.value })
      } catch { /* submission is authoritative; an expired draft is cleaned by its TTL */ }
      sessionStorage.removeItem(draftStorageKey())
      draftToken.value = ''
    }
  } catch { submissionError.value = 'Pengajuan UAT gagal dikirim. Periksa identitas wajib dan coba kembali.' }
  finally { submitting.value = false }
}
function draftStorageKey() { return `sitara-uat-registration-draft:${isChild.value ? 'FORM-001' : 'FORM-002'}` }
function newDraftToken() {
  const bytes = crypto.getRandomValues(new Uint8Array(32))
  return btoa(String.fromCharCode(...bytes)).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
}
function splitBirthPlaceDate(value: unknown) {
  if (typeof value !== 'string') return { place: '', date: '' }
  const match = value.match(/^(.*),\s*(\d{4}-\d{2}-\d{2})?$/)
  return match ? { place: match[1], date: match[2] } : { place: value, date: '' }
}
function draftPayload() {
  const child = isChild.value
  const birth = splitBirthPlaceDate(child
    ? (values.child_birth_place || values.child_birth_date ? `${values.child_birth_place || ''}, ${values.child_birth_date || ''}` : '')
    : (values.adult_birth_place || values.adult_birth_date ? `${values.adult_birth_place || ''}, ${values.adult_birth_date || ''}` : ''))
  const answers = child ? {
    child_full_name: values.child_name || null, child_sex: values.child_sex || null,
    child_birth_place_date: birth.place || birth.date ? `${birth.place}, ${birth.date}` : null,
    child_address: values.child_address || null, closest_contact_name: values.guardian_name || null,
    closest_contact_phone: values.guardian_phone || null,
  } : {
    patient_name: values.adult_name || null, birth_place_date: birth.place || birth.date ? `${birth.place}, ${birth.date}` : null,
    address: values.adult_address || null, phone: values.adult_phone || null,
  }
  return {
    form_code: child ? 'FORM-001' : 'FORM-002', answers,
    service_requested: child ? (values.child_service || null) : (values.adult_service || null),
    reminder_consent: child && values.notification_consent === true,
    request_summary: child ? (values.child_concern || null) : (values.adult_concern || null),
  }
}
function restoreDraftFields(draft: { form_code: string; answers: Record<string, string | null>; service_requested: string | null; reminder_consent: boolean; request_summary: string | null }) {
  const answers = draft.answers || {}
  if (draft.form_code === 'FORM-001') {
    values.child_name = answers.child_full_name || ''
    values.child_sex = answers.child_sex || ''
    const birth = splitBirthPlaceDate(answers.child_birth_place_date)
    values.child_birth_place = birth.place; values.child_birth_date = birth.date
    values.child_address = answers.child_address || ''
    values.guardian_name = answers.closest_contact_name || ''; values.guardian_phone = answers.closest_contact_phone || ''
    values.child_service = draft.service_requested || ''; values.child_concern = draft.request_summary || ''
    values.notification_consent = draft.reminder_consent
  } else {
    values.adult_name = answers.patient_name || ''
    const birth = splitBirthPlaceDate(answers.birth_place_date)
    values.adult_birth_place = birth.place; values.adult_birth_date = birth.date
    values.adult_address = answers.address || ''; values.adult_phone = answers.phone || ''
    values.adult_service = draft.service_requested || ''; values.adult_concern = draft.request_summary || ''
  }
  declarationAccepted.value = false
  currentStep.value = 0
}
async function restoreRegistrationDraft() {
  if (!uatSynthetic) return
  draftError.value = ''; draftNotice.value = ''
  const savedToken = sessionStorage.getItem(draftStorageKey())
  if (!savedToken) return
  draftBusy.value = true
  try {
    const draft = await api('/api/provisional-uat/public-registration-drafts', 'GET', undefined, { 'X-UAT-Draft-Token': savedToken }) as { data: Parameters<typeof restoreDraftFields>[0] }
    if (draft.data.form_code !== (isChild.value ? 'FORM-001' : 'FORM-002')) throw new Error('Formulir draft tidak sesuai.')
    draftToken.value = savedToken; restoreDraftFields(draft.data); draftNotice.value = 'Draft UAT sebelumnya berhasil dipulihkan.'
  } catch {
    sessionStorage.removeItem(draftStorageKey()); draftToken.value = ''
    draftError.value = 'Draft tidak ditemukan atau sudah kedaluwarsa. Isian baru dapat disimpan kembali.'
  } finally { draftBusy.value = false }
}
async function saveRegistrationDraft() {
  if (!uatSynthetic || submissionId.value) return
  draftBusy.value = true; draftError.value = ''; draftNotice.value = ''
  try {
    const token = draftToken.value || newDraftToken()
    await api('/sanctum/csrf-cookie')
    await api('/api/provisional-uat/public-registration-drafts', draftToken.value ? 'PUT' : 'POST',
      { ...draftPayload(), ...(!draftToken.value ? { draft_token: token } : {}) },
      draftToken.value ? { 'X-UAT-Draft-Token': token } : {})
    draftToken.value = token; sessionStorage.setItem(draftStorageKey(), token)
    draftNotice.value = 'Draft tersimpan di lab UAT ini selama 72 jam. Draft tidak membuat pasien atau No. RM.'
  } catch { draftError.value = 'Draft belum tersimpan. Periksa koneksi ke lab UAT dan coba lagi.' }
  finally { draftBusy.value = false }
}
function next() {
  const currentFields = pageFields.value[currentStep.value] ?? []
  const missing = currentFields.find(field => field.required && !fieldValue(field.key).trim())
  if (missing) {
    document.getElementById(`jmc-${missing.key}`)?.focus()
    return
  }
  if (currentStep.value < steps.value.length - 1) currentStep.value++
}
function previous() { if (currentStep.value > 0) currentStep.value-- }
function editStep(index: number) { currentStep.value = index }
function leavePage() {
  if (submissionId.value) return true
  if (filledCount.value === 0) return true
  return window.confirm('Isian formulir ini belum dikirim. Tinggalkan halaman dan hapus isian sementara?')
}
onBeforeRouteLeave(() => leavePage())
function beforeUnload(event: BeforeUnloadEvent) {
  if (filledCount.value === 0) return
  event.preventDefault()
  event.returnValue = ''
}
onMounted(() => { window.addEventListener('beforeunload', beforeUnload); void restoreRegistrationDraft() })
watch(() => route.params.category, () => {
  for (const key of Object.keys(values)) delete values[key]
  draftToken.value = ''; currentStep.value = 0; declarationAccepted.value = false
  void restoreRegistrationDraft()
})
onBeforeUnmount(() => window.removeEventListener('beforeunload', beforeUnload))
</script>

<template>
  <main class="jmc-form-page">
    <header class="jmc-form-header">
      <RouterLink to="/" class="jmc-form-brand" aria-label="Kembali ke beranda"><img src="/assets/jmc/admin-imgLogoJmcTransparant1.png" alt="Jogja Medical Center"></RouterLink>
      <div class="header-actions"><RouterLink class="return-home" to="/">← Kembali ke Beranda</RouterLink><span class="account-mark" aria-hidden="true">●</span></div>
    </header>
    <section class="registration-card" aria-labelledby="registration-title">
      <div class="form-card-top"><span class="form-kicker">FORMULIR PRA-PENDAFTARAN</span><span class="form-meta">{{ currentStep + 1 }} dari {{ steps.length }}</span></div>
      <h1 id="registration-title">{{ title }}</h1>
      <p class="form-intro">Lengkapi data awal untuk membantu tim administrasi menjadwalkan konsultasi dan evaluasi tumbuh kembang secara tepat.</p>
      <div v-if="uatSynthetic" class="notice-banner"><span>ⓘ</span><p>Lab UAT hanya untuk data fiktif. Draft disimpan terisolasi maksimal 72 jam, tidak membuat pasien, dan tidak menerbitkan No. RM.</p></div>
      <p v-if="draftNotice" class="draft-status" role="status">{{ draftNotice }}</p><p v-if="draftError" class="submit-error" role="alert">{{ draftError }}</p>
      <div v-if="!isChild && currentStep < steps.length - 1" class="notice-banner"><span>ⓘ</span><p>Pengajuan akan diperiksa Admin. Pengiriman formulir belum mengonfirmasi jadwal layanan.</p></div>
      <div class="progress-track" aria-hidden="true"><span :style="{ width: `${progress}%` }"></span></div>
      <ol class="stepper" :class="{ adult: !isChild }" aria-label="Langkah formulir">
        <li v-for="(step, index) in steps" :key="step.title" :class="{ current: currentStep === index, complete: currentStep > index }"><span class="step-circle">{{ currentStep > index ? '✓' : index + 1 }}</span><span class="step-name">{{ step.title }}<small>{{ step.subtitle }}</small></span></li>
      </ol>

      <section v-if="currentStep < pageFields.length" class="form-step" :aria-labelledby="`step-heading-${currentStep}`">
        <div class="step-heading"><p class="step-title">{{ isChild ? (currentStep === 0 ? '1. Identitas Lengkap Pasien Anak' : currentStep === 1 ? '2. Identitas Orang Tua / Wali Pasien' : '3. Kebutuhan Layanan & Dokumen Pendukung') : (currentStep === 0 ? 'Data diri' : 'Kebutuhan awal') }}</p><h2 :id="`step-heading-${currentStep}`">{{ isChild ? (currentStep === 0 ? 'Masukkan rincian identitas anak.' : currentStep === 1 ? 'Cantumkan kontak penanggung jawab utama pasien.' : 'Berikan deskripsi singkat agar tim medis dan psikolog dapat memahami kebutuhan Anda.') : (currentStep === 0 ? 'Masukkan identitas pasien yang akan didaftarkan.' : 'Berikan informasi singkat agar Admin dapat membantu meninjau pengajuan.') }}</h2></div>
        <div class="fields-grid">
          <template v-for="field in pageFields[currentStep]" :key="field.key">
            <div v-if="showField(field.key)" class="form-field" :class="{ wide: field.wide, choice: field.key === 'notification_consent' }">
              <template v-if="field.type === 'checkbox'">
                <label class="checkbox-line"><input v-model="values[field.key]" type="checkbox"><span>{{ field.label }}</span></label>
              </template>
              <fieldset v-else-if="field.type === 'radio'" class="history-choice wide"><legend>{{ field.label }}<span v-if="field.required" class="required-mark">*</span></legend><label v-for="option in field.options" :key="option"><input v-model="values[field.key]" type="radio" :name="field.key" :value="option">{{ option }}</label></fieldset>
              <template v-else>
                <label :for="`jmc-${field.key}`">{{ field.label }}<span v-if="field.required" class="required-mark">*</span></label>
                <select v-if="field.type === 'select'" :id="`jmc-${field.key}`" v-model="values[field.key]" :required="field.required">
                  <option value="">Pilih jawaban</option><option v-for="option in field.options" :key="option" :value="option">{{ option }}</option>
                </select>
                <textarea v-else-if="field.type === 'textarea'" :id="`jmc-${field.key}`" v-model="values[field.key]" rows="3" maxlength="1000" :required="field.required"></textarea>
                <input v-else :id="`jmc-${field.key}`" v-model="values[field.key]" :type="field.type || 'text'" maxlength="255" :required="field.required">
              </template>
            </div>
          </template>
          <div v-if="currentStep === 0" class="age-panel wide"><span>Usia {{ isChild ? 'pasien' : '(dihitung otomatis)' }}</span><b>{{ ageText }}</b><small>Dihitung otomatis dari tanggal lahir yang Anda isi.</small></div>
          <template v-if="currentStep === pageFields.length - 1">
            <div class="upload-field wide"><label for="supporting-files">Dokumen Pendukung <span class="optional-tag">Opsional</span></label><p>Jika tersedia, lampirkan surat rujukan atau dokumen pendukung.</p><button class="upload-dropzone" type="button" @click="uploadInput?.click()"><span aria-hidden="true">⇧</span><b>Tarik &amp; lepas berkas Anda, atau klik untuk memilih file</b><small>Format yang didukung mengikuti ketentuan JMC.</small></button><input id="supporting-files" ref="uploadInput" class="file-input" type="file" tabindex="-1" multiple accept=".pdf,.jpg,.jpeg,.png" @change="chooseFiles"><ul v-if="selectedFiles.length" class="file-list"><li v-for="(file, index) in selectedFiles" :key="`${file.name}-${index}`"><span>▤ {{ file.name }}</span><button type="button" :aria-label="`Hapus ${file.name}`" @click="removeFile(index)">Hapus</button></li></ul></div>
          </template>
        </div>
      </section>

      <section v-else class="review-step" aria-labelledby="review-title">
        <div class="step-heading"><p class="step-title">{{ isChild ? '4. Periksa Ringkasan Isian Formulir' : 'Periksa isian' }}</p><h2 id="review-title">Pastikan seluruh informasi sudah benar.</h2></div>
        <article v-for="(group, index) in reviewGroups" :key="index" class="review-group"><header><h3>{{ isChild ? ['1. Data Pasien Anak', '2. Data Orang Tua / Kontak Wali', '3. Kebutuhan Layanan & Dokumen Pendukung'][index] : ['Data Diri', 'Kebutuhan Awal & Dokumen Pendukung'][index] }}</h3><button type="button" @click="editStep(index)">Ubah Data</button></header><dl><template v-for="field in group" :key="field.key"><div v-if="showField(field.key)"><dt>{{ field.label }}</dt><dd>{{ field.key === 'child_not_school' ? (values[field.key] ? 'Ya' : 'Tidak') : (fieldValue(field.key) || '—') }}</dd></div></template></dl><p v-if="index === reviewGroups.length - 1" class="review-files">Dokumen terlampir: {{ selectedFiles.length ? selectedFiles.map(file => file.name).join(', ') : 'Belum ada dokumen' }}</p></article>
        <label class="declaration"><input v-model="declarationAccepted" type="checkbox"><span>Saya menyatakan bahwa data yang diisikan adalah benar dan dapat dipertanggungjawabkan untuk keperluan pendaftaran awal di Jogja Medical Center.</span></label>
        <p class="submit-notice" role="status">{{ uatSynthetic ? 'Pengajuan disimpan dalam antrean pemeriksaan UAT sintetis. Tidak membuat nomor RM resmi.' : 'Pengiriman formulir belum diaktifkan pada lingkungan ini.' }}</p>
        <p v-if="submissionError" class="submit-error" role="alert">{{ submissionError }}</p>
        <p v-if="submissionId" class="submit-success" role="status">Pengajuan DEMO REG-{{ String(submissionId).padStart(4,'0') }} sudah diterima untuk pemeriksaan Admin UAT.</p>
      </section>

      <footer class="form-actions"><button v-if="currentStep > 0" class="action-back" type="button" @click="previous">← Kembali ke {{ isChild ? (currentStep === 1 ? 'Data Anak' : 'langkah sebelumnya') : 'langkah sebelumnya' }}</button><RouterLink v-else class="action-back" to="/" @click="leavePage">← Kembali ke Beranda</RouterLink><button v-if="uatSynthetic && !submissionId" class="action-save" type="button" :disabled="draftBusy || submitting" @click="saveRegistrationDraft">{{ draftBusy ? 'Menyimpan draft…' : draftToken ? 'Simpan perubahan draft' : 'Simpan draft' }}</button><button v-if="currentStep < steps.length - 1" class="action-next" type="button" @click="next">{{ currentStep === steps.length - 2 ? 'Lanjut ke Periksa & Review' : 'Lanjut' }} →</button><button v-else class="action-next" type="button" :disabled="submitting || Boolean(submissionId) || !uatSynthetic" @click="submitRegistration">{{ submitting ? 'Mengirim…' : submissionId ? 'Pengajuan diterima' : 'Kirim pengajuan →' }}</button></footer>
    </section>
    <p class="page-footnote">Jogja Medical Center</p>
  </main>
</template>

<style scoped>
.jmc-form-page{--navy:#243247;--ink:#25364b;--muted:#526577;--blue:#075b7e;min-height:100vh;background:#e8f3ff;color:var(--ink)}.jmc-form-header{height:66px;padding:0 clamp(16px,5vw,72px);display:flex;align-items:center;justify-content:space-between;background:#243247}.jmc-form-brand{display:flex;width:148px;height:54px;align-items:center}.jmc-form-brand img{width:100%;height:100%;object-fit:contain;object-position:left center}.header-actions{display:flex;align-items:center;gap:9px}.return-home{padding:8px 12px;border-radius:6px;background:#075b7e;color:white;font-size:10px;font-weight:700;text-decoration:none}.account-mark{display:grid;place-items:center;width:25px;height:25px;border-radius:50%;background:#39b6f4;color:white;font-size:9px}.registration-card{width:min(850px,calc(100% - 32px));margin:21px auto;padding:clamp(20px,4vw,34px);border-radius:5px;background:#fff;box-shadow:0 5px 18px #1d426015}.form-card-top{display:flex;justify-content:space-between;align-items:center}.form-kicker,.form-meta{padding:4px 7px;border-radius:9px;background:#edf2fb;color:#466991;font-size:8px;font-weight:750;letter-spacing:.05em}.form-meta{background:#f2f5fa;color:#526577}.registration-card h1{margin-top:9px;color:#26364b;font-size:23px;letter-spacing:-.03em;text-transform:capitalize}.form-intro{max-width:600px;margin-top:5px;color:#526577;font-size:10px;line-height:1.55}.notice-banner{display:flex;gap:9px;margin-top:12px;padding:10px 12px;border-radius:6px;background:#eef2ff;color:#4c6083;font-size:9px;line-height:1.5}.notice-banner>span{font-weight:800}.progress-track{height:2px;margin-top:21px;background:#e1e7f1}.progress-track span{display:block;height:100%;background:#075b7e;transition:width .2s}.stepper{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:12px 0 23px;padding:0;list-style:none}.stepper.adult{grid-template-columns:repeat(3,minmax(0,1fr))}.stepper li{display:flex;align-items:center;gap:6px;min-width:0;color:#526577}.step-circle{display:grid;place-items:center;width:21px;height:21px;flex:none;border-radius:50%;background:#edf1f8;color:#526577;font-size:9px;font-weight:800}.stepper li.current .step-circle{background:#075b7e;color:white}.stepper li.complete .step-circle{background:#8bc542;color:white}.step-name{overflow:hidden;color:#3c5268;font-size:8px;font-weight:750;text-overflow:ellipsis;white-space:nowrap}.step-name small{display:block;margin-top:2px;color:#526577;font-size:7px;font-weight:500}.step-heading{margin:0 0 15px;padding-top:16px;border-top:1px solid #edf1f7}.step-title{color:#28394e;font-size:12px;font-weight:750}.step-heading h2{margin-top:5px;color:#526577;font-size:9px;font-weight:400;line-height:1.5}.fields-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.form-field{display:grid;align-content:start;gap:5px}.form-field.wide,.age-panel.wide,.history-choice.wide,.upload-field.wide{grid-column:1/-1}.form-field label,.upload-field>label{color:#354960;font-size:9px;font-weight:650}.required-mark{margin-left:3px;color:#d45050}.form-field input,.form-field select,.form-field textarea{width:100%;min-height:34px;padding:8px 9px;border:1px solid #dce3ed;border-radius:5px;background:#fff;color:#3b5065;font:inherit;font-size:9px}.form-field textarea{resize:vertical;line-height:1.5}.form-field input:focus,.form-field select:focus,.form-field textarea:focus{outline:2px solid #d9effb;border-color:#4390b5}.form-field.choice{padding:10px;border-radius:6px;background:#eef2ff}.checkbox-line{display:flex;align-items:flex-start;gap:8px!important;line-height:1.5}.checkbox-line input{min-height:auto;width:13px;margin:1px 0 0;flex:none}.form-field.choice small{padding-left:21px;color:#526577;font-size:7px}.age-panel{display:flex;flex-wrap:wrap;align-items:center;gap:5px 10px;padding:9px 11px;border-radius:5px;background:#f2f5fa;font-size:8px}.age-panel span{color:#526577}.age-panel b{color:#40536a;font-size:9px}.age-panel small{margin-left:auto;color:#526577;font-size:7px}.history-choice{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin:0;padding:0;border:0}.history-choice legend{grid-column:1/-1;margin-bottom:2px;color:#354960;font-size:9px;font-weight:650}.history-choice label{display:flex;align-items:center;gap:6px;padding:9px;border:1px solid #e0e6ee;border-radius:5px;color:#5a6e82;font-size:8px}.history-choice input{margin:0}.upload-field>p{margin:4px 0 8px;color:#526577;font-size:8px}.upload-dropzone{display:grid;justify-items:center;gap:5px;width:100%;min-height:83px;padding:14px;border:1px dashed #cbd8e5;border-radius:6px;background:#fbfcff;color:#526577;cursor:pointer}.upload-dropzone>span{display:grid;place-items:center;width:25px;height:25px;border-radius:50%;background:#eef2fb;color:#456a9a;font-size:15px}.upload-dropzone b{font-size:8px}.upload-dropzone small{font-size:7px}.file-input{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}.file-list{display:grid;gap:5px;margin:8px 0 0;padding:0;list-style:none}.file-list li{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px;border:1px solid #e2e8f0;border-radius:5px;font-size:8px}.file-list button{border:0;background:transparent;color:#b34b4b;font-size:8px}.review-group{margin-top:10px;border:1px solid #e5eaf1;border-radius:7px;overflow:hidden}.review-group header{display:flex;align-items:center;justify-content:space-between;padding:9px 11px;background:#f7f9fc}.review-group h3{font-size:9px;color:#334a61}.review-group header button{border:0;background:transparent;color:#176b8e;font-size:8px;font-weight:700}.review-group dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px 14px;padding:11px;margin:0}.review-group dl>div{min-width:0}.review-group dt{color:#526577;font-size:7px}.review-group dd{margin:3px 0 0;color:#354b61;font-size:8px;line-height:1.45;overflow-wrap:anywhere}.review-files{padding:0 11px 10px;color:#526577;font-size:8px}.declaration{display:flex;align-items:flex-start;gap:8px;margin-top:12px;padding:10px;border-radius:6px;background:#edf2ff;color:#435a7c;font-size:8px;line-height:1.5}.declaration input{margin:1px 0 0;flex:none}.submit-notice{margin-top:8px;color:#526577;font-size:8px}.form-actions{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:17px;padding-top:14px}.action-back,.action-next,.action-save{display:inline-flex;align-items:center;justify-content:center;gap:7px;min-height:36px;padding:0 12px;border:1px solid #dfe6ef;border-radius:5px;background:white;color:#4d6175;font:inherit;font-size:8px;font-weight:700;text-decoration:none}.action-save{margin-left:auto;border-color:#91a9ba;color:#234d62;cursor:pointer}.action-save:disabled{opacity:.6;cursor:wait}.action-next{border-color:#075b7e;background:#075b7e;color:white}.action-next.disabled{border-color:#9eafb9;background:#9eafb9;cursor:not-allowed}.draft-status{margin:8px 0;padding:9px 11px;border-radius:6px;background:#eaf7f1;color:#185f40;font-size:9px}.page-footnote{margin:13px auto 25px;text-align:center;color:#526577;font-size:8px}@media(max-width:600px){.jmc-form-header{height:58px;padding:0 13px}.jmc-form-brand{width:125px;height:48px}.registration-card{width:calc(100% - 18px);margin:10px auto;padding:18px 14px}.registration-card h1{font-size:20px}.stepper{gap:5px}.stepper li{align-items:flex-start;flex-direction:column;gap:4px}.step-name{white-space:normal;font-size:7px}.fields-grid{grid-template-columns:1fr}.form-field.wide,.age-panel.wide,.history-choice.wide,.upload-field.wide{grid-column:auto}.age-panel small{width:100%;margin-left:0}.history-choice{grid-template-columns:1fr}.history-choice legend{grid-column:auto}.review-group dl{grid-template-columns:1fr}.form-actions{align-items:flex-start;flex-wrap:wrap}.action-back,.action-next,.action-save{padding:0 8px;font-size:7px}}
</style>
