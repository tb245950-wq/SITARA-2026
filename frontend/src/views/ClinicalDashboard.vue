<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AppHeader from '../components/AppHeader.vue'
import AppLayout from '../components/AppLayout.vue'
import { api } from '../auth'
import { catalogForRole } from '../clinicalForms/catalog'
import type { WorkspaceKey } from '../workspaces'

const props = defineProps<{ workspace: Extract<WorkspaceKey, 'tka' | 'psychologist'> }>()
const roleLabel = computed(() => props.workspace === 'tka' ? 'Terapis' : 'Psikolog')
const catalogRole = computed(() => props.workspace === 'tka' ? 'terapis' : 'psikolog')
const forms = computed(() => catalogForRole(catalogRole.value))
const previewCount = computed(() => forms.value.filter(form => form.availability === 'preview').length)
const visibleForms = computed(() => forms.value.slice(0, 5))
const todayLabel = new Intl.DateTimeFormat('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())
const uatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
const services = ref<{ code: string; name: string; is_active: boolean }[]>([])
type ClinicalAppointment = { id: number; starts_at: string; status: string; attendance: string | null; demo_code: string; full_name: string }
const appointments = ref<ClinicalAppointment[]>([])
const documents = ref<{ id: number; status: string; kind: string; demo_code: string | null; patient_name: string | null; current_version: number }[]>([])
const serviceError = ref('')
const serviceLoading = ref(true)
const dashboardError = ref('')
const serviceNames: Record<string, string> = { PSY: 'Psikologi', OT: 'Terapi Okupasi', ST: 'Terapi Wicara', BT: 'Terapi Perilaku', PT: 'Pedagogik' }
const activeServices = computed(() => services.value.filter(service => service.is_active))
const assignedPatientCount = computed(() => new Set(appointments.value.map(appointment => appointment.demo_code)).size)
const upcomingAppointments = computed(() => appointments.value.filter(appointment => appointment.status === 'scheduled' && new Date(appointment.starts_at) >= new Date()).slice(0, 6))
const todayAppointments = computed(() => appointments.value.filter(appointment => new Date(appointment.starts_at).toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' }) === new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' })))
const draftDocuments = computed(() => documents.value.filter(document => document.status === 'draft'))
async function loadServices() {
  serviceLoading.value = true
  serviceError.value = ''
  try {
    const result = await api('/api/admin/services?page=1')
    services.value = result.data
  } catch {
    serviceError.value = 'Katalog layanan tidak dapat dimuat.'
  } finally {
    serviceLoading.value = false
  }
}
async function loadClinicalDashboard() {
  serviceLoading.value = true
  dashboardError.value = ''
  try {
    const [appointmentResult, documentResult] = await Promise.all([
      api('/api/provisional-uat/clinical/appointments'),
      api('/api/provisional-uat/clinical/documents'),
    ])
    appointments.value = appointmentResult.data
    documents.value = documentResult.data
  } catch {
    dashboardError.value = 'Data workspace klinis tidak dapat dimuat. Coba muat ulang.'
  } finally {
    serviceLoading.value = false
  }
}
onMounted(() => uatEnabled ? loadClinicalDashboard() : loadServices())
</script>

<template>
  <AppLayout :workspace="workspace">
    <AppHeader :workspace="workspace" />
    <header class="clinical-page-heading"><div><p class="eyebrow">WORKSPACE {{ roleLabel.toLocaleUpperCase('id-ID') }}</p><h1>{{ workspace === 'tka' ? 'Hari Saya' : 'Ikhtisar Klinis' }}</h1><p>{{ todayLabel }} · Ringkasan akses workspace {{ roleLabel.toLocaleLowerCase('id-ID') }}.</p></div><RouterLink class="clinical-primary-link" :to="workspace === 'tka' ? '/terapis/forms' : '/psikolog/forms'">Katalog formulir <span aria-hidden="true">→</span></RouterLink></header>
    <div v-if="uatEnabled" class="clinical-demo-banner" role="status"><strong>DATA DEMO UAT · TANPA RM RESMI</strong><span>Ringkasan dibatasi pada janji, pasien, dan dokumen synthetic yang ditugaskan kepada Anda.</span></div>
    <p v-if="dashboardError" role="alert" class="clinical-service-error">{{ dashboardError }} <button class="panel-action" type="button" @click="loadClinicalDashboard">Coba lagi</button></p>
    <section v-if="uatEnabled" class="clinical-dashboard-stats" aria-label="Ringkasan workspace klinis">
      <article><div><span>Pasien ditugaskan</span><i class="stat-icon patients">◎</i></div><strong>{{ serviceLoading ? '—' : assignedPatientCount }}</strong><p>Pasien DEMO dalam janji aktif</p></article>
      <article><div><span>Jadwal hari ini</span><i class="stat-icon schedule">◷</i></div><strong>{{ serviceLoading ? '—' : todayAppointments.length }}</strong><p>Janji pada tanggal lokal hari ini</p></article>
      <article><div><span>Janji mendatang</span><i class="stat-icon service">✦</i></div><strong>{{ serviceLoading ? '—' : upcomingAppointments.length }}</strong><p>Janji terjadwal berikutnya</p></article>
      <article><div><span>Dokumen draft</span><i class="stat-icon forms">▤</i></div><strong>{{ serviceLoading ? '—' : draftDocuments.length }}</strong><p>Draft synthetic tersimpan</p></article>
    </section>
    <section v-else class="clinical-dashboard-stats" aria-label="Ringkasan workspace">
      <article><div><span>Layanan aktif</span><i class="stat-icon service">✦</i></div><strong v-if="!serviceLoading && !serviceError">{{ activeServices.length }}</strong><strong v-else>—</strong><p>{{ serviceLoading ? 'Memuat katalog layanan…' : serviceError || 'Katalog layanan SITARA' }}</p></article>
      <article><div><span>Formulir referensi</span><i class="stat-icon forms">▤</i></div><strong>{{ previewCount }}</strong><p>Preview lokal; belum disetujui klinis.</p></article>
      <article><div><span>Pasien ditugaskan</span><i class="stat-icon patients">◎</i></div><strong class="unavailable-value">Belum tersedia</strong><p>API assignment belum aktif.</p></article>
      <article><div><span>Jadwal hari ini</span><i class="stat-icon schedule">◷</i></div><strong class="unavailable-value">Belum tersedia</strong><p>Modul appointment belum aktif.</p></article>
    </section>
    <section class="clinical-dashboard-grid">
      <div class="clinical-main-column">
        <section class="clinical-panel" aria-labelledby="today-schedule-title">
          <header class="panel-header"><div><p class="eyebrow">AGENDA</p><h2 id="today-schedule-title">{{ uatEnabled ? 'Janji hari ini & berikutnya' : 'Jadwal hari ini' }}</h2></div><RouterLink v-if="uatEnabled" class="panel-action-link" :to="workspace === 'tka' ? '/terapis/schedule' : '/psikolog/schedule'">Buka jadwal →</RouterLink><span v-else class="not-connected">Belum terhubung</span></header>
          <p v-if="uatEnabled && serviceLoading" role="status" class="panel-state">Memuat janji yang ditugaskan…</p>
          <div v-else-if="uatEnabled && !upcomingAppointments.length && !todayAppointments.length" class="clinical-empty"><span class="empty-symbol" aria-hidden="true">◷</span><b>Belum ada janji mendatang</b><p>Janji synthetic yang ditugaskan akan tampil di sini.</p></div>
          <ul v-else-if="uatEnabled" class="service-list"><li v-for="appointment in [...todayAppointments, ...upcomingAppointments].slice(0, 6)" :key="appointment.id"><span class="service-code">{{ appointment.attendance ? '✓' : '◷' }}</span><span class="service-name"><b>{{ appointment.full_name }}</b><small>{{ appointment.demo_code }} · {{ new Date(appointment.starts_at).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Jakarta' }) }}</small></span><span class="service-active">{{ appointment.attendance || appointment.status }}</span></li></ul>
          <div v-else class="clinical-empty"><span class="empty-symbol" aria-hidden="true">◷</span><b>Jadwal belum tersedia</b><p>Data appointment dan assignment belum terhubung ke workspace ini.</p></div>
        </section>
        <section v-if="!uatEnabled" class="clinical-panel" aria-labelledby="services-heading">
          <header class="panel-header"><div><p class="eyebrow">KATALOG OPERASIONAL</p><h2 id="services-heading">Layanan tersedia</h2></div><button class="panel-action" type="button" :disabled="serviceLoading" @click="loadServices">Muat ulang</button></header>
          <p v-if="serviceLoading" role="status" class="panel-state">Memuat katalog layanan…</p><p v-else-if="serviceError" class="clinical-service-error" role="alert">{{ serviceError }}</p>
          <ul v-else-if="activeServices.length" class="service-list"><li v-for="service in activeServices" :key="service.code"><span class="service-code">{{ service.code.slice(0, 2) }}</span><span class="service-name"><b>{{ serviceNames[service.code] ?? service.name }}</b><small>{{ service.code }}</small></span><span class="service-active">Aktif</span></li></ul>
          <p v-else class="panel-state">Belum ada layanan aktif pada katalog.</p>
        </section>
      </div>
      <aside v-if="!uatEnabled" class="clinical-panel form-reference-panel" aria-labelledby="form-reference-title">
        <header class="panel-header"><div><p class="eyebrow">REFERENSI JMC</p><h2 id="form-reference-title">Formulir {{ roleLabel }}</h2></div><RouterLink class="panel-action-link" :to="workspace === 'tka' ? '/terapis/forms' : '/psikolog/forms'">Semua →</RouterLink></header>
        <ul class="reference-list"><li v-for="form in visibleForms" :key="form.code"><span class="reference-icon">▤</span><span><b>{{ form.name }}</b><small>{{ form.code }} · {{ form.availability === 'preview' ? 'Preview sumber' : form.availability === 'blocked' ? 'Diblokir' : 'Terbatas' }}</small></span></li></ul>
        <p class="clinical-boundary-note">Preview bukan formulir operasional. Formulir yang diblokir atau terbatas tidak dapat dibuka.</p>
      </aside>
    </section>
  </AppLayout>
</template>

<style scoped>
.clinical-page-heading { display:flex; align-items:flex-end; justify-content:space-between; gap:16px; padding-bottom:18px; border-bottom:1px solid #e2e8ef; }
.clinical-page-heading .eyebrow,.panel-header .eyebrow { margin:0 0 6px; color:#526273; font-size:9px; font-weight:750; letter-spacing:.1em; }
.clinical-page-heading h1 { color:#23374a; font-size:26px; letter-spacing:-.03em; }
.clinical-page-heading p:last-child { margin-top:6px; color:#53616f; font-size:11px; }
.clinical-demo-banner { padding:11px 14px; border-radius:9px; font-size:10px; line-height:1.5; }
.clinical-demo-banner strong { margin-right:6px; }
.clinical-demo-banner, .clinical-boundary-note { padding: 14px 16px; border-radius: 10px; font-size: 13px; line-height: 1.65; }
.clinical-demo-banner { display: flex; flex-wrap: wrap; gap: 5px 10px; border: 1px solid #c6dced; background: #eff8fc; color: #24475c; }
.clinical-dashboard-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin: 18px 0; }
.clinical-dashboard-stats article { display: grid; align-content: start; gap: 9px; min-width: 0; padding: 17px; border: 1px solid #dbe5eb; border-radius: 12px; background: white; }
.clinical-dashboard-stats article>div { display:flex; align-items:center; justify-content:space-between; gap:8px; }
.clinical-dashboard-stats span { color: #53616f; font-size: 12px; }
.clinical-dashboard-stats strong { color: #24384b; font-size: 22px; }
.clinical-dashboard-stats strong.unavailable-value { font-size:13px; }
.stat-icon { display:grid; place-items:center; width:26px; height:26px; border-radius:8px; background:#edf4ff; color:#557b9d; font-size:14px; font-style:normal; }
.stat-icon.service { background:#eaf7ef; color:#48855b; }.stat-icon.forms { background:#fff1ea; color:#ad704f; }.stat-icon.patients { background:#edf4ff; color:#4e78a1; }.stat-icon.schedule { background:#f3efff; color:#7965a7; }
.clinical-dashboard-stats p { margin: 0; color: #53616f; font-size: 11px; line-height: 1.5; }
.clinical-dashboard-grid { display:grid; grid-template-columns:minmax(0,1.5fr) minmax(260px,.8fr); gap:16px; }
.clinical-main-column { display:grid; align-content:start; gap:16px; }
.clinical-panel { min-width:0; padding:19px; border:1px solid #e2e8ef; border-radius:12px; background:#fff; }
.panel-header { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:12px; }
.panel-header h2 { color:#293e52; font-size:15px; }
.not-connected { flex:none; padding:5px 8px; border-radius:16px; background:#f2f4f6; color:#778596; font-size:9px; }
.clinical-empty { display:grid; justify-items:center; align-content:center; min-height:148px; padding:18px; text-align:center; }
.empty-symbol { display:grid; place-items:center; width:38px; height:38px; margin-bottom:9px; border-radius:12px; background:#eff5fa; color:#5d809a; font-size:21px; }
.clinical-empty b { color:#4b6073; font-size:11px; }.clinical-empty p { margin-top:5px; color:#8290a0; font-size:10px; line-height:1.5; }
.panel-action { padding:6px 9px; border:1px solid #dce5ed; border-radius:6px; background:white; color:#48667c; font:inherit; font-size:9px; cursor:pointer; }
.panel-action-link { color:#176b8d; font-size:10px; font-weight:700; text-decoration:none; }
.panel-state { padding:18px 6px; color:#53616f; font-size:10px; text-align:center; }
.service-list,.reference-list { display:grid; gap:2px; margin:0; padding:0; list-style:none; }
.service-list li { display:flex; align-items:center; gap:10px; padding:9px 2px; border-top:1px solid #edf1f4; }
.service-code,.reference-icon { display:grid; place-items:center; width:30px; height:30px; flex:none; border-radius:9px; background:#eef5ff; color:#4c7293; font-size:9px; font-weight:800; }
.service-name { display:grid; flex:1; gap:3px; min-width:0; }.service-name b { color:#40576b; font-size:10px; }.service-name small { color:#53616f; font-size:9px; }
.service-active { padding:4px 7px; border-radius:14px; background:#edf7ef; color:#2f693d; font-size:8px; }
.reference-list li { display:flex; align-items:flex-start; gap:9px; padding:11px 0; border-top:1px solid #edf1f4; }
.reference-list li>span:last-child { display:grid; gap:4px; min-width:0; }.reference-list b { color:#42576b; font-size:10px; line-height:1.4; }.reference-list small { color:#8895a3; font-size:9px; }
.clinical-boundary-note { margin-top:13px; padding:10px 11px; border:1px solid #f0e2bb; border-radius:8px; background:#fff9eb; color:#755b29; font-size:9px; line-height:1.55; }
.clinical-services { margin: 18px 0; padding: 22px; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
.clinical-services-heading { display: flex; justify-content: space-between; align-items: center; gap: 14px; }
.clinical-services-heading .eyebrow { margin: 0 0 5px; color: #607367; font-size: 11px; font-weight: 700; letter-spacing: .08em; }
.clinical-services h2 { margin: 0; color: #24384b; font-size: 17px; }
.clinical-services-heading button { padding: 8px 12px; border: 1px solid #b9c9d3; border-radius: 8px; background: white; color: #365264; cursor: pointer; }
.clinical-services ul { display: grid; grid-template-columns: repeat(2,minmax(0,1fr)); gap: 8px; padding: 0; list-style: none; }
.clinical-services li { display: flex; justify-content: space-between; gap: 12px; padding: 12px; border-radius: 8px; background: #f4f8fa; color: #344e60; font-size: 13px; }
.clinical-services li small { color: #728696; }
.clinical-service-error { color: #8c2f2f; }
.clinical-overview, .clinical-dashboard-card { display: flex; align-items: center; justify-content: space-between; gap: 22px; padding: 24px; border: 1px solid #e2e8f0; border-radius: 14px; background: white; }
.clinical-overview { justify-content: flex-start; }
.clinical-overview-icon { display: grid; place-items: center; width: 58px; height: 58px; flex: none; border-radius: 16px; background: #e8f4f7; color: #13556a; font-size: 24px; font-weight: 700; }
.clinical-overview h2, .clinical-dashboard-card h2 { margin: 0; color: #24384b; font-size: 19px; }
.clinical-overview p:last-child, .clinical-dashboard-card p:not(.eyebrow) { max-width: 690px; margin-top: 8px; color: #68798a; font-size: 13px; line-height: 1.7; }
.clinical-boundary-note { border: 1px solid #efdfb3; background: #fff9e9; color: #654d1e; }
.clinical-primary-link { display: inline-flex; align-items: center; justify-content: center; gap: 12px; min-height: 44px; flex: none; padding: 10px 16px; border-radius: 9px; background: #123c50; color: white; text-decoration: none; font-size: 13px; font-weight: 650; }
.clinical-primary-link:hover { background: #1d5870; }
@media (max-width: 900px) { .clinical-dashboard-stats { grid-template-columns: repeat(2,minmax(0,1fr)); } }
@media (max-width: 760px) { .clinical-dashboard-grid { grid-template-columns:1fr; } }
@media (max-width: 600px) { .clinical-page-heading { align-items:flex-start; flex-direction:column; }.clinical-page-heading .clinical-primary-link { min-height:38px; }.clinical-dashboard-stats { grid-template-columns: 1fr 1fr; gap: 9px; }.clinical-dashboard-stats article { padding: 13px; }.clinical-services ul { grid-template-columns: 1fr; }.clinical-dashboard-card { align-items: flex-start; flex-direction: column; padding: 19px; }.clinical-overview { padding: 19px; align-items: flex-start; }.clinical-overview-icon { width: 44px; height: 44px; border-radius: 12px; font-size: 18px; } }
</style>
