<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppLayout from '../components/AppLayout.vue'
import { api } from '../auth'

type RegistrationRow = {
  id: number
  status: string
  category: string
  patient_name: string | null
  created_at: string
}
type PatientRow = { id: number; name: string; rm_number: string | null }
type Page<T> = { data: T[]; meta: { total: number } }
type ReadinessModule = { key: string; status: 'ready' | 'blocked' }

const pending = ref<number>()
const registrations = ref<Page<RegistrationRow>>()
const patients = ref<Page<PatientRow>>()
const services = ref<number>()
const scheduleStatus = ref<ReadinessModule['status']>()
const loading = ref(true)
const loadFailed = ref(false)

const statusLabels: Record<string, string> = {
  PENDING_VERIFICATION: 'Perlu diperiksa',
  CONFIRMED: 'Terkonfirmasi',
  REJECTED: 'Ditolak',
}
const shortDate = new Intl.DateTimeFormat('id-ID', {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  timeZone: 'Asia/Jakarta',
})
const number = new Intl.NumberFormat('id-ID')
const patientNameOrder = new Intl.Collator('id-ID')
const directoryPreview = computed(() =>
  [...(patients.value?.data ?? [])].sort((left, right) =>
    patientNameOrder.compare(left.name, right.name),
  ),
)
const queuePath = '/admin/registrations?status=PENDING_VERIFICATION'
const schedulePath = '/admin/appointments'
const scheduleMessage = computed(() => {
  if (scheduleStatus.value === 'blocked') return 'Jadwal hari ini belum terhubung.'
  if (scheduleStatus.value === 'ready') return 'Data janji hari ini belum tersedia.'
  return loading.value ? 'Memeriksa kesiapan jadwal…' : 'Kesiapan jadwal belum dapat dimuat.'
})
const shortcuts = computed(() => [
  {
    label: 'Pendaftaran perlu diperiksa',
    action: 'Buka antrean',
    to: queuePath,
    count: pending.value,
  },
  {
    label: 'Total pendaftaran',
    action: 'Lihat semua pendaftaran',
    to: '/admin/registrations',
    count: registrations.value?.meta.total,
  },
  {
    label: 'Pasien terdaftar',
    action: 'Buka daftar pasien',
    to: '/admin/patients',
    count: patients.value?.meta.total,
  },
  {
    label: 'Layanan di katalog',
    action: 'Lihat katalog layanan',
    to: '/admin/services',
    count: services.value,
  },
])

async function load() {
  loading.value = true
  loadFailed.value = false
  const results = await Promise.allSettled([
    api('/api/admin/patient-registrations?status=PENDING_VERIFICATION&per_page=1&page=1').then(
      (result) => {
        pending.value = result.meta.total
      },
    ),
    api('/api/admin/patient-registrations?status=ALL&per_page=6&page=1').then((result) => {
      registrations.value = result
    }),
    api('/api/admin/patients?per_page=5&page=1').then((result) => {
      patients.value = result
    }),
    api('/api/admin/services?page=1').then((result) => {
      services.value = result.total
    }),
    api('/api/operations/readiness').then((result) => {
      const modules: ReadinessModule[] = result.data.modules
      const schedule = modules.find((item) => item.key === 'appointments_attendance')
      if (!schedule) throw new Error('Appointment readiness unavailable')
      scheduleStatus.value = schedule.status
    }),
  ])
  loadFailed.value = results.some((result) => result.status === 'rejected')
  loading.value = false
}

onMounted(load)
</script>

<template>
  <AppLayout workspace="admin">
    <div class="admin-dashboard">
      <header class="dashboard-heading">
        <div>
          <p class="eyebrow">Ringkasan operasional</p>
          <h1>Dashboard Admin Klinik</h1>
          <p class="dashboard-intro">
            Periksa pendaftaran, buka data pasien, dan lihat kesiapan jadwal.
          </p>
        </div>
        <RouterLink class="page-primary-action" to="/admin/registrations?new=1">
          <span aria-hidden="true">＋</span> Input pendaftaran
        </RouterLink>
      </header>

      <div v-if="loadFailed" class="dashboard-error" role="alert">
        <p>Ringkasan belum dimuat sepenuhnya. Coba lagi untuk memperbarui data.</p>
        <button type="button" @click="load">Coba lagi</button>
      </div>

      <section class="dashboard-shortcuts" aria-label="Pintasan administrasi">
        <article v-for="item in shortcuts" :key="item.label" class="shortcut-card">
          <h2>{{ item.label }}</h2>
          <p class="shortcut-value" :class="{ placeholder: item.count === undefined }">
            {{
              item.count === undefined
                ? loading
                  ? 'Memuat…'
                  : 'Belum tersedia'
                : number.format(item.count)
            }}
          </p>
          <RouterLink class="dashboard-link" :to="item.to"
            >{{ item.action }} <span aria-hidden="true">→</span></RouterLink
          >
        </article>
      </section>

      <div class="dashboard-panels">
        <section class="dashboard-panel" aria-labelledby="today-appointments">
          <header class="panel-heading">
            <h2 id="today-appointments">Janji hari ini</h2>
          </header>
          <table class="appointment-table" aria-labelledby="today-appointments">
            <thead>
              <tr>
                <th scope="col">Waktu</th>
                <th scope="col">Pasien</th>
                <th scope="col">Layanan</th>
                <th scope="col">Praktisi</th>
                <th scope="col">Status</th>
              </tr>
            </thead>
            <tbody>
              <tr>
                <td colspan="5">
                  <div class="panel-state appointment-state">
                    <p role="status">{{ scheduleMessage }}</p>
                    <RouterLink class="dashboard-link" :to="schedulePath">
                      Lihat kesiapan jadwal <span aria-hidden="true">→</span>
                    </RouterLink>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </section>

        <section class="dashboard-panel" aria-labelledby="operations-blockers">
          <header class="panel-heading">
            <h2 id="operations-blockers">Hambatan operasional</h2>
          </header>
          <ul
            v-if="(pending ?? 0) > 0 || scheduleStatus === 'blocked'"
            class="panel-list blocker-list"
          >
            <li v-if="(pending ?? 0) > 0">
              <RouterLink :to="queuePath">
                <strong>Pendaftaran menunggu pemeriksaan</strong>
                <small>{{ number.format(pending ?? 0) }} perlu diperiksa</small>
              </RouterLink>
            </li>
            <li v-if="scheduleStatus === 'blocked'">
              <RouterLink :to="schedulePath">
                <strong>Penjadwalan belum tersedia</strong>
                <small>Lihat kesiapan jadwal</small>
              </RouterLink>
            </li>
          </ul>
          <p
            v-if="pending === undefined || scheduleStatus === undefined"
            class="panel-state"
            role="status"
          >
            {{ loading ? 'Memeriksa hambatan…' : 'Sebagian status hambatan belum dapat dimuat.' }}
          </p>
          <p v-else-if="pending === 0 && scheduleStatus === 'ready'" class="panel-state">
            Belum ada hambatan yang tercatat.
          </p>
        </section>
      </div>

      <div class="dashboard-panels supporting-panels">
        <section class="dashboard-panel" aria-labelledby="recent-registrations">
          <header class="panel-heading">
            <h2 id="recent-registrations">Pendaftaran terbaru</h2>
            <RouterLink class="dashboard-link" to="/admin/registrations"
              >Lihat semua <span aria-hidden="true">→</span></RouterLink
            >
          </header>
          <p v-if="!registrations" class="panel-state" role="status">
            {{ loading ? 'Memuat pendaftaran…' : 'Daftar pendaftaran belum dapat dimuat.' }}
          </p>
          <p v-else-if="!registrations.data.length" class="panel-state">
            Belum ada data pendaftaran.
          </p>
          <ul v-else class="panel-list">
            <li v-for="item in registrations.data" :key="item.id" class="registration-row">
              <div class="row-identity">
                <div>
                  <strong>{{ item.patient_name || 'Nama belum diisi' }}</strong>
                  <small
                    >{{ item.category }} · {{ shortDate.format(new Date(item.created_at)) }}</small
                  >
                </div>
              </div>
              <span class="row-status" :class="item.status.toLowerCase()">
                {{ statusLabels[item.status] ?? 'Status belum tersedia' }}
              </span>
              <RouterLink
                class="row-action"
                :to="{ path: '/admin/registrations', query: { registration: item.id } }"
                :aria-label="`${item.status === 'PENDING_VERIFICATION' ? 'Periksa' : 'Lihat detail'} pendaftaran ${item.patient_name || item.id}`"
              >
                {{ item.status === 'PENDING_VERIFICATION' ? 'Periksa' : 'Lihat detail' }}
              </RouterLink>
            </li>
          </ul>
        </section>

        <section class="dashboard-panel" aria-labelledby="patient-directory">
          <header class="panel-heading">
            <h2 id="patient-directory">Daftar Pasien A–Z</h2>
            <RouterLink class="dashboard-link" to="/admin/patients"
              >Lihat semua pasien <span aria-hidden="true">→</span></RouterLink
            >
          </header>
          <p v-if="!patients" class="panel-state" role="status">
            {{ loading ? 'Memuat pasien…' : 'Daftar pasien belum dapat dimuat.' }}
          </p>
          <p v-else-if="!patients.data.length" class="panel-state">Belum ada data pasien.</p>
          <ul v-else class="panel-list">
            <li v-for="patient in directoryPreview" :key="patient.id" class="patient-row">
              <RouterLink class="row-identity" :to="`/admin/patients/${patient.id}/report`">
                <span>
                  <strong>{{ patient.name }}</strong>
                  <small>{{
                    patient.rm_number ? `No. RM ${patient.rm_number}` : 'No. RM belum diterbitkan'
                  }}</small>
                </span>
              </RouterLink>
            </li>
          </ul>
        </section>
      </div>
    </div>
  </AppLayout>
</template>

<style scoped>
.admin-dashboard {
  --dashboard-ink: #203129;
  --dashboard-muted: #50665f;
  --dashboard-border: #dce7e5;
  --dashboard-link: #085e86;
  display: grid;
  gap: 20px;
  min-width: 0;
  color: var(--dashboard-ink);
}
.dashboard-heading,
.panel-heading {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px 20px;
}
.eyebrow {
  margin: 0 0 8px;
  color: var(--dashboard-link);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}
.dashboard-heading h1 {
  margin: 0;
  font-size: clamp(26px, 3vw, 38px);
  line-height: 1.15;
}
.dashboard-intro {
  margin: 8px 0 0;
  color: var(--dashboard-muted);
}
.row-action,
.dashboard-error button {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 10px 14px;
  min-height: 42px;
  border-radius: 9px;
  font-weight: 700;
  text-decoration: none;
}
.dashboard-shortcuts,
.dashboard-panels {
  display: grid;
  gap: 16px;
}
.dashboard-shortcuts {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}
.dashboard-panels {
  grid-template-columns: minmax(0, 2fr) minmax(0, 1fr);
  align-items: start;
}
.shortcut-card,
.dashboard-panel {
  min-width: 0;
  border: 1px solid var(--dashboard-border);
  border-radius: 14px;
  background: #fff;
}
.shortcut-card {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 5px;
  padding: 14px 16px;
}
.shortcut-value {
  margin: 0;
  font-size: 30px;
  font-weight: 750;
  line-height: 1.12;
}
.shortcut-value.placeholder {
  font-size: 14px;
  color: var(--dashboard-muted);
}
.shortcut-card h2 {
  margin: 0;
  font-size: 14px;
  font-weight: 600;
  color: var(--dashboard-muted);
  overflow-wrap: anywhere;
}
.shortcut-card > .dashboard-link {
  margin-top: auto;
}
.dashboard-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  min-height: 32px;
  color: var(--dashboard-link);
  font-size: 13px;
  font-weight: 700;
  text-decoration: none;
}
.dashboard-link:hover,
.patient-row a:hover strong,
.blocker-list a:hover strong {
  text-decoration: underline;
}
.admin-dashboard :is(a, button):focus-visible {
  outline: 2px solid #085e86;
  outline-offset: 3px;
}
.panel-heading {
  padding: 12px 16px;
  border-bottom: 1px solid var(--dashboard-border);
}
.panel-heading h2 {
  margin: 0;
  font-size: 17px;
}
.panel-list {
  padding: 0;
  margin: 0;
  list-style: none;
}
.panel-list li + li {
  border-top: 1px solid var(--dashboard-border);
}
.registration-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  align-items: center;
  gap: 10px;
  padding: 7px 16px;
}
.row-identity {
  display: flex;
  align-items: center;
  min-width: 0;
  gap: 10px;
  color: inherit;
  text-decoration: none;
}
.row-identity strong,
.row-identity small {
  display: block;
  overflow-wrap: anywhere;
}
.row-identity small {
  margin-top: 3px;
  color: var(--dashboard-muted);
}
.row-status {
  width: fit-content;
  padding: 5px 8px;
  border-radius: 20px;
  font-size: 12px;
  background: #eef3f2;
}
.row-status.pending_verification {
  color: #764802;
  background: #fff1d6;
}
.row-status.confirmed {
  color: #205d44;
  background: #e3f5e9;
}
.row-status.rejected {
  color: #942c38;
  background: #fcebed;
}
.row-action,
.dashboard-error button {
  min-height: 36px;
  padding: 7px 10px;
  border: 1px solid var(--dashboard-border);
  color: var(--dashboard-link);
  background: #fff;
  font-size: 13px;
}
.row-action:hover,
.dashboard-error button:hover {
  background: #eff8fd;
}
.patient-row a {
  padding: 8px 16px;
}
.patient-row a:focus-visible {
  outline-offset: -3px;
}
.panel-state {
  margin: 0;
  padding: 16px;
  color: var(--dashboard-muted);
}
.dashboard-error {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 10px 16px;
  padding: 10px 16px;
  border-radius: 10px;
  background: #fff0ed;
  color: #842b23;
}
.dashboard-error p {
  margin: 0;
}
.dashboard-error button {
  cursor: pointer;
}
.appointment-table {
  width: 100%;
  table-layout: fixed;
  border-collapse: collapse;
  text-align: left;
}
.appointment-table th {
  padding: 9px 8px;
  background: #f7f9f9;
  border-bottom: 1px solid var(--dashboard-border);
  font-size: 13px;
  overflow-wrap: anywhere;
}
.appointment-table th:first-child {
  padding-left: 16px;
}
.appointment-table td {
  padding: 0;
}
.appointment-state p {
  margin: 0;
}
.blocker-list a {
  display: block;
  padding: 12px 16px;
  color: var(--dashboard-ink);
  text-decoration: none;
}
.blocker-list a:focus-visible {
  outline-offset: -3px;
}
.blocker-list small {
  display: block;
  margin-top: 4px;
  color: var(--dashboard-muted);
}
@media (max-width: 1199px) {
  .dashboard-shortcuts {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
@media (max-width: 1023px) {
  .dashboard-panels {
    grid-template-columns: minmax(0, 1fr);
  }
}
@media (max-width: 560px) {
  .dashboard-shortcuts {
    grid-template-columns: minmax(0, 1fr);
  }
  .registration-row {
    grid-template-columns: minmax(0, 1fr) auto;
  }
  .registration-row .row-identity {
    grid-column: 1 / -1;
  }
  .row-action {
    justify-self: end;
  }
}
</style>
