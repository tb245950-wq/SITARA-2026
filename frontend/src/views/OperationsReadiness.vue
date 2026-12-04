<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AdminPageHeading from '../components/AdminPageHeading.vue'
import AppLayout from '../components/AppLayout.vue'
import { ApiError, api } from '../auth'
import type { WorkspaceKey } from '../workspaces'

type ModuleReadiness = {
  key: string
  status: 'blocked' | 'ready'
  available: boolean
  blockers: string[]
}
type Readiness = {
  workspace_role: string
  timezone: string
  modules: ModuleReadiness[]
  mutations_enabled: boolean
  patient_data_included: boolean
}
type UatAppointment = {
  id: number
  patient_reference: string
  service_id: number
  service_code: string | null
  practitioner_profile_id: number
  practitioner: string | null
  starts_at: string
  duration_minutes: number
  status: string
  attendance: string | null
}
type UatOption = {
  assignment_id: number
  patient_id: number
  patient_reference: string
  service_id: number
  service_code: string
  practitioner_profile_id: number
  practitioner: string
}
const props = defineProps<{
  workspace: WorkspaceKey
  moduleKey: string
  title: string
  description: string
}>()
const data = ref<Readiness | null>(null)
const loading = ref(true)
const error = ref('')
const uatLabEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
const uatLoading = ref(false)
const uatError = ref('')
const appointments = ref<UatAppointment[]>([])
const options = ref<UatOption[]>([])
const saving = ref(false)
const success = ref('')
const draft = ref({
  assignment_id: '',
  starts_at: '',
  duration_minutes: '45',
  buffer_minutes: '15',
})
const attendanceDraft = ref<Record<number, { status: string; correction_reason: string }>>({})
const lifecycleDraft = ref<Record<number, { starts_at: string; reason: string }>>({})
const target = computed(() => data.value?.modules.find((item) => item.key === props.moduleKey))
const blockerText: Record<string, string> = {
  APPOINTMENT_LIFECYCLE_PENDING: 'Status janji dan aturan perubahan belum disetujui JMC.',
  SCHEDULING_RULES_PENDING:
    'Jam layanan, durasi, ketersediaan, dan aturan bentrok belum disetujui.',
  ATTENDANCE_POLICY_PENDING: 'Nilai kehadiran, pencatat, dan koreksi belum ditetapkan.',
  PRACTITIONER_ASSIGNMENT_PENDING:
    'Profil praktisi terverifikasi dan assignment pasien belum tersedia.',
  PATIENT_SERVICE_ELIGIBILITY_PENDING: 'Aturan kelayakan layanan pasien belum ditetapkan.',
  PATIENT_IDENTITY_GATE_CLOSED:
    'Belum ada pasien operasional; penerbitan RM tetap menunggu persetujuan JMC.',
  PRACTITIONER_IDENTITY_PENDING:
    'Akun staf belum menjadi identitas/kualifikasi praktisi yang terverifikasi.',
  ASSIGNMENT_AUTHORIZATION_PENDING:
    'Matriks akses peran, assignment, dan pembatasan lintas praktisi menunggu persetujuan.',
  SESSION_EVENT_ALLOWLIST_PENDING: 'Jenis peristiwa pada riwayat administratif belum disetujui.',
  AUDIT_RETENTION_POLICY_PENDING:
    'Pembaca audit, retensi, arsip, dan penghapusan belum ditetapkan.',
  CLINICAL_CONSENT_POLICY_PENDING: 'Aturan persetujuan pasien dan wali belum disetujui.',
  CLINICAL_RBAC_PENDING:
    'Akses dokumen klinis per profesi, assignment, dan jenis data belum disetujui.',
  CLINICAL_LIFECYCLE_PENDING:
    'Aturan draft, tanda tangan, koreksi, versi, dan arsip belum disetujui.',
  CLINICAL_TEMPLATE_APPROVAL_PENDING:
    'Sumber dan versi formulir klinis yang disetujui belum ditetapkan.',
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const response = await api('/api/operations/readiness')
    data.value = response.data
    if (uatLabEnabled && props.moduleKey === 'appointments_attendance') await loadUatAppointments()
  } catch (cause) {
    error.value =
      cause instanceof ApiError && cause.status === 403
        ? 'Akun ini tidak memiliki akses ke status kesiapan operasional.'
        : 'Status kesiapan operasional tidak dapat dimuat.'
  } finally {
    loading.value = false
  }
}

async function loadUatAppointments() {
  uatLoading.value = true
  uatError.value = ''
  try {
    const appointmentResponse = await api('/api/provisional-uat/operations/appointments')
    appointments.value = appointmentResponse.data
    if (props.workspace === 'admin') {
      const optionResponse = await api('/api/provisional-uat/operations/appointments/options')
      options.value = optionResponse.data
    }
    for (const appointment of appointments.value) {
      attendanceDraft.value[appointment.id] ??= {
        status: appointment.attendance ?? 'present',
        correction_reason: '',
      }
      lifecycleDraft.value[appointment.id] ??= { starts_at: '', reason: '' }
    }
  } catch {
    uatError.value =
      'Lab UAT lokal belum aktif. Pastikan API berjalan pada database PostgreSQL *_provisional dengan gate synthetic UAT aktif.'
  } finally {
    uatLoading.value = false
  }
}

async function createAppointment() {
  saving.value = true
  success.value = ''
  uatError.value = ''
  try {
    const scope = options.value.find(
      (option) => option.assignment_id === Number(draft.value.assignment_id),
    )
    if (!scope) throw new Error('Synthetic assignment not selected')
    await api('/api/provisional-uat/operations/appointments', 'POST', {
      patient_id: scope.patient_id,
      service_id: scope.service_id,
      practitioner_profile_id: scope.practitioner_profile_id,
      assignment_id: scope.assignment_id,
      starts_at: new Date(draft.value.starts_at).toISOString(),
      duration_minutes: Number(draft.value.duration_minutes),
      buffer_minutes: Number(draft.value.buffer_minutes),
    })
    success.value = 'Janji sintetis berhasil dibuat.'
    await loadUatAppointments()
  } catch {
    uatError.value =
      'Janji tidak tersimpan. Periksa ID fixture, assignment, jam layanan, dan bentrok jadwal.'
  } finally {
    saving.value = false
  }
}

async function saveAttendance(appointment: UatAppointment) {
  const form = attendanceDraft.value[appointment.id]
  if (!form) return
  saving.value = true
  success.value = ''
  uatError.value = ''
  try {
    await api(`/api/provisional-uat/operations/appointments/${appointment.id}/attendance`, 'PUT', {
      status: form.status,
      ...(form.correction_reason ? { correction_reason: form.correction_reason } : {}),
    })
    success.value = `Kehadiran ${appointment.patient_reference} berhasil disimpan.`
    await loadUatAppointments()
  } catch {
    uatError.value =
      'Kehadiran belum tersimpan. Koreksi status wajib disertai alasan; sesi mendatang belum dapat dicatat.'
  } finally {
    saving.value = false
  }
}

async function rescheduleAppointment(appointment: UatAppointment) {
  const form = lifecycleDraft.value[appointment.id]
  if (!form?.starts_at || !form.reason.trim()) {
    uatError.value = 'Waktu baru dan alasan perubahan wajib diisi.'
    return
  }
  saving.value = true
  success.value = ''
  uatError.value = ''
  try {
    await api(`/api/provisional-uat/operations/appointments/${appointment.id}/reschedule`, 'POST', {
      starts_at: new Date(form.starts_at).toISOString(),
      reason: form.reason,
    })
    success.value = 'Janji dipindahkan; jadwal lama tetap tercatat.'
    await loadUatAppointments()
  } catch {
    uatError.value = 'Janji tidak dapat dipindahkan. Periksa bentrok jadwal dan alasan perubahan.'
  } finally {
    saving.value = false
  }
}

async function cancelAppointment(appointment: UatAppointment) {
  const form = lifecycleDraft.value[appointment.id]
  if (!form?.reason.trim()) {
    uatError.value = 'Alasan pembatalan wajib diisi.'
    return
  }
  saving.value = true
  success.value = ''
  uatError.value = ''
  try {
    await api(`/api/provisional-uat/operations/appointments/${appointment.id}/cancel`, 'POST', {
      reason: form.reason,
    })
    success.value = 'Janji sintetis dibatalkan dan riwayat tersimpan.'
    await loadUatAppointments()
  } catch {
    uatError.value = 'Janji tidak dapat dibatalkan pada status saat ini.'
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <AppLayout :workspace="workspace">
    <AdminPageHeading
      v-if="workspace === 'admin' && moduleKey === 'appointments_attendance'"
      class="admin-readiness-heading"
      eyebrow="Operasional JMC"
      :title="title"
      :description="description"
    >
      <template #action>
        <button class="page-primary-action" type="button" disabled title="Penjadwalan belum tersedia">
          <span aria-hidden="true">＋</span> Buat janji
        </button>
      </template>
    </AdminPageHeading>
    <header v-else class="readiness-heading">
      <p class="eyebrow">OPERASIONAL JMC</p>
      <h1>{{ title }}</h1>
      <p>{{ description }}</p>
    </header>
    <p v-if="loading" class="readiness-state" role="status">Memeriksa status kesiapan dari server…</p>
    <section v-else-if="error" class="readiness-error" role="alert">
      <p>{{ error }}</p>
      <button type="button" @click="load">Coba lagi</button>
    </section>
    <section v-else-if="target" class="readiness-card" aria-labelledby="readiness-status-title">
      <div class="readiness-status">
        <span aria-hidden="true">!</span>
        <div>
          <p class="eyebrow">STATUS DARI API</p>
          <h2 id="readiness-status-title">Belum tersedia untuk operasional</h2>
          <p>Belum ada jadwal atau data pasien yang ditampilkan. Aksi perubahan dinonaktifkan sampai aturan dan kewenangan disetujui.</p>
        </div>
      </div>
      <h3>Keputusan/prasyarat yang masih pending</h3>
      <ul>
        <li v-for="code in target.blockers" :key="code">{{ blockerText[code] ?? code }}</li>
      </ul>
      <p class="readiness-footnote">Zona waktu rancangan: {{ data?.timezone }} · API menyertakan
        {{ data?.patient_data_included ? 'data pasien' : 'tanpa data pasien' }} · Mutasi:
        {{ data?.mutations_enabled ? 'aktif' : 'nonaktif' }}.</p>
    </section>
    <p v-else class="readiness-error" role="alert">Modul ini belum tercantum pada API kesiapan. Tidak ada data operasional yang dimuat.</p>
    <section
      v-if="uatLabEnabled && moduleKey === 'appointments_attendance'"
      class="uat-lab"
      aria-labelledby="uat-lab-title"
    >
      <header>
        <div>
          <p class="eyebrow">LOCAL SYNTHETIC TEST ONLY</p>
          <h2 id="uat-lab-title">Lab UAT janji & kehadiran</h2>
          <p>Data hanya dari API provisional lokal. Jangan gunakan data pasien nyata.</p>
        </div>
        <button type="button" @click="loadUatAppointments">Muat ulang</button>
      </header>
      <p v-if="success" class="uat-success" role="status">{{ success }}</p>
      <p v-if="uatError" class="uat-error" role="alert">{{ uatError }}</p>
      <form v-if="workspace === 'admin'" class="uat-form" @submit.prevent="createAppointment">
        <label>Konteks pasien, layanan, dan praktisi sintetis<select v-model="draft.assignment_id" required>
            <option value="" disabled>Pilih penugasan aktif</option>
            <option
              v-for="option in options"
              :key="option.assignment_id"
              :value="String(option.assignment_id)"
            >
              {{ option.patient_reference }} · {{ option.service_code }} · {{ option.practitioner }}
            </option>
          </select>
        </label>
        <label>Waktu mulai<input v-model="draft.starts_at" type="datetime-local" required />
        </label>
        <label>Durasi (menit)<input v-model="draft.duration_minutes" type="number" min="1" max="1440" required />
        </label>
        <label>Buffer (menit)<input v-model="draft.buffer_minutes" type="number" min="0" max="1440" required />
        </label>
        <button type="submit" :disabled="saving">
          {{ saving ? 'Menyimpan…' : 'Buat janji sintetis' }}
        </button>
      </form>
      <p v-if="uatLoading" role="status">Memuat jadwal sintetis…</p>
      <div v-else-if="appointments.length" class="uat-table-wrap">
        <table>
          <thead>
            <tr>
              <th>Pasien</th>
              <th>Waktu</th>
              <th>Layanan</th>
              <th>Praktisi</th>
              <th>Status</th>
              <th>Kehadiran</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="appointment in appointments" :key="appointment.id">
              <td>{{ appointment.patient_reference }}</td>
              <td>
                {{
                  new Date(appointment.starts_at).toLocaleString('id-ID', {
                    timeZone: 'Asia/Jakarta',
                  })
                }}
              </td>
              <td>{{ appointment.service_code ?? `Layanan ${appointment.service_id}` }}</td>
              <td>
                {{ appointment.practitioner ?? `Profil ${appointment.practitioner_profile_id}` }}
              </td>
              <td>{{ appointment.status }}</td>
              <td>
                <label class="sr-only" :for="`attendance-${appointment.id}`">Status kehadiran {{ appointment.patient_reference }}
                </label>
                <select
                  :id="`attendance-${appointment.id}`"
                  v-model="attendanceDraft[appointment.id]!.status"
                >
                  <option value="present">Hadir</option>
                  <option value="late">Terlambat</option>
                  <option value="absent">Tidak hadir</option>
                  <option value="excused">Izin</option>
                </select>
                <label class="sr-only" :for="`reason-${appointment.id}`">Alasan koreksi {{ appointment.patient_reference }}
                </label>
                <input
                  :id="`reason-${appointment.id}`"
                  v-model="attendanceDraft[appointment.id]!.correction_reason"
                  :placeholder="appointment.attendance ? 'Alasan koreksi wajib' : 'Alasan opsional'"
                />
              </td>
              <td>
                <button type="button" :disabled="saving" @click="saveAttendance(appointment)">Simpan kehadiran</button>
                <template v-if="workspace === 'admin' && appointment.status === 'scheduled'">
                  <label class="sr-only" :for="`new-time-${appointment.id}`">Waktu janji baru {{ appointment.patient_reference }}
                  </label>
                  <input
                    :id="`new-time-${appointment.id}`"
                    v-model="lifecycleDraft[appointment.id]!.starts_at"
                    type="datetime-local"
                  />
                  <label class="sr-only" :for="`lifecycle-reason-${appointment.id}`">Alasan perubahan {{ appointment.patient_reference }}
                  </label>
                  <input
                    :id="`lifecycle-reason-${appointment.id}`"
                    v-model="lifecycleDraft[appointment.id]!.reason"
                    placeholder="Alasan perubahan/pembatalan"
                  />
                  <button
                    type="button"
                    :disabled="saving"
                    @click="rescheduleAppointment(appointment)"
                  >Jadwalkan ulang</button>
                  <button type="button" :disabled="saving" @click="cancelAppointment(appointment)">Batalkan janji</button>
                </template>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <p v-else-if="!uatLoading" class="uat-empty">Belum ada janji sintetis untuk praktisi ini.</p>
    </section>
  </AppLayout>
</template>

<style scoped>
.admin-readiness-heading {
  margin-bottom: 24px;
}
.readiness-heading {
  margin: 8px 0 20px;
}
.readiness-heading .eyebrow,
.readiness-status .eyebrow {
  margin: 0 0 6px;
  color: #708196;
  font-size: 10px;
  font-weight: 750;
  letter-spacing: 0.1em;
}
.readiness-heading h1 {
  margin: 0;
  color: #23374a;
  font-size: clamp(24px, 3vw, 32px);
}
.readiness-heading > p:last-child {
  margin: 7px 0 0;
  color: #718093;
  font-size: 13px;
}
.readiness-state,
.readiness-error,
.readiness-card {
  padding: 20px;
  border: 1px solid #dfe7ec;
  border-radius: 12px;
  background: white;
  color: #40566a;
}
.readiness-error {
  border-color: #efcccc;
  color: #8b3030;
}
.readiness-error button {
  padding: 8px 12px;
  border: 1px solid #cbd6df;
  border-radius: 7px;
  background: white;
  color: #344b5a;
}
.readiness-status {
  display: flex;
  gap: 14px;
  align-items: flex-start;
  padding: 16px;
  border: 1px solid #f0dfb7;
  border-radius: 10px;
  background: #fff9eb;
}
.readiness-status > span {
  display: grid;
  place-items: center;
  width: 28px;
  height: 28px;
  flex: none;
  border-radius: 50%;
  background: #ffe9bd;
  color: #835c10;
  font-weight: 800;
}
.readiness-status h2 {
  margin: 0;
  color: #634a1c;
  font-size: 18px;
}
.readiness-status p:last-child {
  margin: 7px 0 0;
  color: #745e34;
  line-height: 1.6;
}
.readiness-card h3 {
  margin: 22px 0 8px;
  color: #31485b;
  font-size: 14px;
}
.readiness-card ul {
  display: grid;
  gap: 8px;
  margin: 0;
  padding-left: 20px;
  color: #52677a;
  font-size: 13px;
  line-height: 1.5;
}
.readiness-footnote {
  margin: 20px 0 0;
  padding-top: 13px;
  border-top: 1px solid #edf1f4;
  color: #7c8b98;
  font-size: 11px;
}
.uat-lab {
  margin-top: 20px;
  padding: 20px;
  border: 2px dashed #e6ab33;
  border-radius: 12px;
  background: #fffefa;
  color: #30495c;
}
.uat-lab header {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  align-items: flex-start;
}
.uat-lab h2 {
  margin: 0;
  font-size: 20px;
}
.uat-lab header p:last-child {
  margin: 7px 0;
  color: #6e7e8b;
  font-size: 12px;
}
.uat-lab button {
  padding: 8px 12px;
  border: 1px solid #c8d5df;
  border-radius: 7px;
  background: #fff;
  color: #30495c;
  cursor: pointer;
}
.uat-lab button:disabled {
  opacity: 0.6;
  cursor: wait;
}
.uat-form {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
  gap: 12px;
  margin: 16px 0;
  padding: 14px;
  border: 1px solid #e8edf0;
  border-radius: 9px;
  background: white;
}
.uat-form label {
  display: grid;
  gap: 5px;
  color: #5c6f7d;
  font-size: 11px;
  font-weight: 700;
}
.uat-form input,
.uat-table-wrap input,
.uat-table-wrap select {
  min-width: 0;
  padding: 8px;
  border: 1px solid #d6e0e6;
  border-radius: 6px;
  background: white;
  color: #273d4e;
  font: inherit;
}
.uat-form button {
  align-self: end;
  background: #2aa9ef;
  color: white;
  border-color: #2aa9ef;
}
.uat-table-wrap {
  overflow: auto;
  margin-top: 14px;
  border: 1px solid #e1e8ec;
  border-radius: 9px;
  background: white;
}
.uat-table-wrap table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}
.uat-table-wrap th,
.uat-table-wrap td {
  padding: 10px;
  border-bottom: 1px solid #edf1f3;
  text-align: left;
  white-space: nowrap;
}
.uat-table-wrap th {
  background: #f7f9fa;
  color: #667b89;
  font-size: 10px;
  text-transform: uppercase;
}
.uat-table-wrap td:nth-child(6) {
  display: grid;
  gap: 6px;
  min-width: 160px;
}
.uat-table-wrap td button {
  background: #2aa9ef;
  border-color: #2aa9ef;
  color: white;
}
.uat-success,
.uat-error,
.uat-empty {
  padding: 12px;
  border-radius: 7px;
  font-size: 13px;
}
.uat-success {
  background: #e8f7ef;
  color: #207449;
}
.uat-error {
  background: #fff0ef;
  color: #a23832;
}
.uat-empty {
  background: #f6f8f9;
  color: #627684;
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
@media (max-width: 700px) {
  .uat-lab header {
    display: block;
  }
  .uat-lab header button {
    margin-top: 8px;
  }
  .uat-form {
    grid-template-columns: 1fr;
  }
}
</style>
