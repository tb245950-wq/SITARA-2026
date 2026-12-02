<script setup lang="ts">
import { onMounted, ref } from 'vue'
import AppLayout from '../components/AppLayout.vue'
import { ApiError, api } from '../auth'

type Counts = { all: number; pending: number; confirmed: number; rejected: number; patients: number; services: number }
type RegistrationRow = { id: number; status: string; form_code: string; patient_name: string | null; created_at: string }
type PatientRow = { id: number; name: string; rm_number: string | null; created_at: string | null }
type Analytics = { registrations_last_7_days: Array<{ date: string; label: string; total: number }> }
const counts = ref<Counts | null>(null)
const recent = ref<RegistrationRow[]>([])
const patients = ref<PatientRow[]>([])
const analytics = ref<Analytics | null>(null)
const loading = ref(true)
const error = ref('')

async function load() {
  loading.value = true
  error.value = ''
  try {
    const statuses = ['ALL', 'PENDING_VERIFICATION', 'CONFIRMED', 'REJECTED'] as const
    const results = await Promise.all(statuses.map(status =>
      api(`/api/admin/patient-registrations?status=${status}&per_page=1&page=1`),
    ))
    const [patientPage, services, registrations, registrationAnalytics] = await Promise.all([
      api('/api/admin/patients?per_page=1&page=1'),
      api('/api/admin/services?page=1'),
      api('/api/admin/patient-registrations?status=ALL&per_page=6&page=1'),
      api('/api/admin/patient-registrations/analytics'),
    ])
    const patientRows = await api('/api/admin/patients?per_page=5&page=1')
    recent.value = registrations.data
    patients.value = patientRows.data
    analytics.value = registrationAnalytics.data
    counts.value = {
      all: results[0].meta.total,
      pending: results[1].meta.total,
      confirmed: results[2].meta.total,
      rejected: results[3].meta.total,
      patients: patientPage.meta.total,
      services: services.data.filter((service: { is_active: boolean }) => service.is_active).length,
    }
  } catch (cause) {
    error.value = cause instanceof ApiError && cause.status === 403
      ? 'Akun ini tidak memiliki izin melihat ringkasan pendaftaran.'
      : 'Ringkasan pendaftaran belum dapat dimuat. Silakan coba lagi.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <AppLayout workspace="admin">
    <header class="clinic-dashboard-heading">
      <p class="eyebrow">ADMINISTRASI KLINIK</p>
      <h1>Clinical Operations command</h1>
    </header>

    <p v-if="loading" class="clinic-dashboard-state" role="status">Memuat ringkasan…</p>
    <section v-else-if="error" class="clinic-dashboard-error" role="alert">
      <p>{{ error }}</p>
      <button type="button" @click="load">Coba lagi</button>
    </section>
    <template v-else-if="counts">
      <section class="clinic-dashboard-cards" aria-label="Ringkasan operasional">
        <article><span>Total pendaftaran</span><strong>{{ counts.all.toLocaleString('id-ID') }}</strong></article>
        <article><span>Menunggu verifikasi</span><strong>{{ counts.pending.toLocaleString('id-ID') }}</strong></article>
        <article><span>Pasien &amp; RM</span><strong>{{ counts.patients.toLocaleString('id-ID') }}</strong></article>
        <article><span>Layanan aktif</span><strong>{{ counts.services.toLocaleString('id-ID') }}</strong></article>
      </section>
      <section class="analytics-grid" aria-label="Analitik pendaftaran">
        <article class="workflow-summary"><h2>Ringkasan alur pendaftaran</h2><div v-for="item in [{ label: 'Menunggu verifikasi', value: counts.pending, color: 'pending' }, { label: 'Terkonfirmasi', value: counts.confirmed, color: 'confirmed' }, { label: 'Ditolak', value: counts.rejected, color: 'rejected' }]" :key="item.label" class="workflow-row"><span>{{ item.label }}</span><span class="workflow-track"><i :class="item.color" :style="{ width: `${counts.all ? item.value / counts.all * 100 : 0}%` }"></i></span><b>{{ item.value.toLocaleString('id-ID') }}</b></div></article>
        <article class="trend-panel"><header><h2>Pengajuan 7 hari terakhir</h2><span>Data aktual</span></header><div class="trend-chart" role="img" :aria-label="`Grafik pengajuan 7 hari terakhir: ${analytics?.registrations_last_7_days.map(day => `${day.label} ${day.total}`).join(', ')}`"><div v-for="day in analytics?.registrations_last_7_days ?? []" :key="day.date" class="trend-column"><b>{{ day.total }}</b><span class="trend-bar-wrap"><i :style="{ height: `${Math.max(day.total ? 12 : 2, (day.total / Math.max(1, ...((analytics?.registrations_last_7_days ?? []).map(point => point.total)))) * 100)}%` }"></i></span><small>{{ day.label }}</small></div></div></article>
      </section>
      <section class="clinic-dashboard-panels" aria-label="Ringkasan operasional">
        <article class="clinic-dashboard-panel">
          <header><div><p class="eyebrow">PENGAJUAN TERBARU</p><h2>Pendaftaran</h2></div><RouterLink to="/admin/registrations">Lihat semua →</RouterLink></header>
          <div v-if="recent.length" class="recent-registration-list">
            <RouterLink v-for="item in recent" :key="item.id" to="/admin/registrations" class="recent-registration">
              <span class="registration-avatar" aria-hidden="true">{{ (item.patient_name || 'P').slice(0, 1).toLocaleUpperCase('id-ID') }}</span>
              <span class="recent-registration-main"><b>{{ item.patient_name || 'Nama belum diisi' }}</b><small>{{ item.form_code }} · {{ new Date(item.created_at).toLocaleDateString('id-ID', { dateStyle: 'medium' }) }}</small></span>
              <span class="registration-status" :class="item.status.toLowerCase()">{{ item.status === 'PENDING_VERIFICATION' ? 'Menunggu' : item.status === 'CONFIRMED' ? 'Terkonfirmasi' : 'Ditolak' }}</span>
            </RouterLink>
          </div>
          <p v-else class="panel-empty">Belum ada pendaftaran untuk ditampilkan.</p>
        </article>
        <article class="clinic-dashboard-panel">
          <header><div><p class="eyebrow">DATA PASIEN</p><h2>Pasien &amp; RM</h2></div><RouterLink to="/admin/patients">Lihat pasien →</RouterLink></header>
          <div v-if="patients.length" class="recent-registration-list"><RouterLink v-for="patient in patients" :key="patient.id" :to="`/admin/patients/${patient.id}/report`" class="recent-registration"><span class="registration-avatar" aria-hidden="true">{{ patient.name.slice(0, 1).toLocaleUpperCase('id-ID') }}</span><span class="recent-registration-main"><b>{{ patient.name }}</b><small>No. RM {{ patient.rm_number || 'belum diterbitkan' }}</small></span></RouterLink></div><p v-else class="panel-empty">Belum ada pasien terdaftar.</p>
        </article>
        <article class="clinic-dashboard-panel schedule-panel">
          <header><div><p class="eyebrow">OPERASIONAL</p><h2>Jadwal &amp; antrean</h2></div><span class="not-connected">Belum terhubung</span></header>
          <div class="schedule-empty"><span aria-hidden="true">◷</span><b>Belum ada data jadwal</b><p>Modul appointment dan antrean belum tersedia di backend. Tidak ada jadwal contoh yang ditampilkan.</p></div>
        </article>
      </section>
    </template>
  </AppLayout>
</template>

<style scoped>
.clinic-dashboard-heading { margin: 10px 0 28px; }
.clinic-dashboard-heading .eyebrow, .clinic-dashboard-next .eyebrow { margin: 0 0 8px; color: #607367; font-size: 12px; font-weight: 700; letter-spacing: .08em; }
.clinic-dashboard-heading h1 { margin: 0; color: #203129; font-size: clamp(28px, 3vw, 38px); }
.clinic-dashboard-heading > p:last-child, .clinic-dashboard-next p:last-child { color: #627267; line-height: 1.55; }
.clinic-dashboard-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.clinic-dashboard-cards article, .clinic-dashboard-next { border: 1px solid #dce6dc; border-radius: 14px; background: #fff; }
.clinic-dashboard-cards article { display: grid; align-content: start; gap: 12px; padding: 20px; }
.clinic-dashboard-cards span { color: #64766a; font-size: 14px; }
.clinic-dashboard-cards strong { color: #203129; font-size: 30px; }
.clinic-dashboard-cards a { color: #23603a; font-size: 13px; font-weight: 650; }
.analytics-grid { display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-top:16px; }
.workflow-summary, .trend-panel { display:grid; align-content:start; gap:11px; min-width:0; padding:18px 20px; border:1px solid #e0e8ef; border-radius:13px; background:#fff; }
.workflow-summary h2 { margin:0 0 2px; color:#293d51; font-size:14px; }
.trend-panel header { display:flex; justify-content:space-between; align-items:center; gap:10px; }
.trend-panel h2 { color:#293d51; font-size:14px; }.trend-panel header>span { color:#7e8c99; font-size:9px; }
.trend-chart { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); gap:9px; height:126px; padding-top:5px; }
.trend-column { display:grid; grid-template-rows:15px 1fr 15px; justify-items:center; gap:4px; min-width:0; }
.trend-column>b { color:#708195; font-size:9px; }.trend-bar-wrap { display:flex; align-items:flex-end; width:100%; max-width:24px; height:100%; overflow:hidden; border-radius:4px 4px 0 0; background:#f2f5f7; }.trend-bar-wrap i { display:block; width:100%; border-radius:4px 4px 0 0; background:#078f83; }.trend-column>small { color:#8190a0; font-size:8px; }
.workflow-row { display:grid; grid-template-columns:minmax(130px,190px) 1fr 42px; align-items:center; gap:12px; color:#596d80; font-size:10px; }
.workflow-row>b { color:#34495c; text-align:right; }
.workflow-track { height:8px; overflow:hidden; border-radius:8px; background:#eef1f4; }
.workflow-track i { display:block; height:100%; border-radius:inherit; background:#e7ad58; }.workflow-track i.confirmed { background:#54ad79; }.workflow-track i.rejected { background:#df7773; }
.clinic-dashboard-next { display: flex; align-items: center; justify-content: space-between; gap: 24px; margin-top: 20px; padding: 24px; }
.clinic-dashboard-next h2 { margin: 0; color: #203129; font-size: 20px; }
.clinic-dashboard-next p:last-child { margin-bottom: 0; }
.clinic-dashboard-next a, .clinic-dashboard-error button { border: 0; border-radius: 9px; background: #caff83; color: #203129; font-weight: 700; padding: 12px 18px; text-decoration: none; white-space: nowrap; }
.clinic-dashboard-state, .clinic-dashboard-error { padding: 18px; border-radius: 12px; background: white; color: #46584d; }
.clinic-dashboard-error { border: 1px solid #f4c6c6; color: #982f2f; }
.clinic-dashboard-panels { display:grid; grid-template-columns:1fr; gap:16px; margin-top:18px; }
.clinic-dashboard-panel { min-width:0; padding:19px; border:1px solid #e0e8ef; border-radius:13px; background:#fff; }
.clinic-dashboard-panel>header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:13px; }
.clinic-dashboard-panel .eyebrow { margin:0 0 4px; color:#6b7d90; font-size:9px; font-weight:750; letter-spacing:.1em; }
.clinic-dashboard-panel h2 { color:#293d51; font-size:16px; }
.clinic-dashboard-panel>header>a { color:#176b8d; font-size:11px; font-weight:700; text-decoration:none; white-space:nowrap; }
.recent-registration-list { display:grid; }
.recent-registration { display:flex; align-items:center; gap:10px; min-width:0; padding:10px 2px; border-top:1px solid #edf1f4; color:inherit; text-decoration:none; }
.registration-avatar { display:grid; place-items:center; width:32px; height:32px; flex:none; border-radius:50%; background:#edf5ff; color:#1b6b8a; font-size:11px; font-weight:750; }
.recent-registration-main { display:grid; gap:4px; flex:1; min-width:0; }
.recent-registration-main b { overflow:hidden; color:#34495c; font-size:11px; text-overflow:ellipsis; white-space:nowrap; }
.recent-registration-main small { color:#8290a0; font-size:9px; }
.registration-status { flex:none; padding:5px 7px; border-radius:20px; background:#f4f5f7; color:#718091; font-size:9px; white-space:nowrap; }
.registration-status.pending_verification { background:#fff4dd; color:#986915; }.registration-status.confirmed { background:#eaf7ef; color:#38794b; }.registration-status.rejected { background:#fff0ef; color:#a2514d; }
.panel-empty { padding:25px 10px; color:#8491a0; font-size:11px; text-align:center; }
.not-connected { padding:5px 8px; border-radius:20px; background:#f3f5f7; color:#788695; font-size:9px; white-space:nowrap; }
.schedule-empty { display:grid; justify-items:center; align-content:center; min-height:190px; padding:15px; text-align:center; }
.schedule-empty>span { display:grid; place-items:center; width:40px; height:40px; margin-bottom:10px; border-radius:12px; background:#eff5fa; color:#5b7e96; font-size:22px; }
.schedule-empty b { color:#455a6d; font-size:11px; }.schedule-empty p { max-width:260px; margin-top:6px; color:#8491a0; font-size:10px; line-height:1.55; }
@media (max-width: 850px) { .clinic-dashboard-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
@media (max-width: 760px) { .clinic-dashboard-panels, .analytics-grid { grid-template-columns:1fr; } }
@media (max-width: 560px) { .clinic-dashboard-next { align-items: flex-start; flex-direction: column; padding: 19px; } .clinic-dashboard-cards article { padding: 16px; }.recent-registration { gap:7px; }.registration-status { font-size:8px; } }
</style>
