<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AppLayout from '../components/AppLayout.vue'
import { ApiError, api } from '../auth'

type Registration = {
  id: number
  form_code: string | null
  status: string
  created_at: string
  confirmed_at: string | null
}
type Report = {
  id: number
  name: string
  rm_number: string | null
  registered_at: string
  registrations: Registration[]
}
const route = useRoute()
const report = ref<Report | null>(null)
const loading = ref(true)
const error = ref('')
const activeTab = ref<'data' | 'wali' | 'form' | 'layanan'>('data')

function date(value: string | null) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(
    new Date(value),
  )
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const result = await api(
      `/api/admin/patients/${encodeURIComponent(String(route.params.patientId))}/report`,
    )
    report.value = result.data
  } catch (cause) {
    error.value =
      cause instanceof ApiError && cause.status === 403
        ? 'Akun ini tidak memiliki izin melihat ringkasan pasien.'
        : 'Ringkasan pasien tidak dapat dimuat.'
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <AppLayout workspace="admin">
    <div class="patient-report-actions no-print">
      <RouterLink class="patient-back-link" to="/admin/patients">
        <span aria-hidden="true">‹</span> Kembali ke daftar pasien
      </RouterLink>
      <div class="patient-action-group">
        <button class="patient-edit-action" type="button" disabled title="Pengubahan data pasien belum tersedia">Edit data</button>
        <RouterLink class="page-primary-action" to="/admin/appointments" title="Kesiapan janji pasien">
          Janji &amp; kehadiran
        </RouterLink>
      </div>
    </div>
    <p v-if="loading" role="status">Memuat ringkasan pasien…</p>
    <section v-else-if="error" class="report-error" role="alert">
      {{ error }}
      <button type="button" @click="load">Coba lagi</button>
    </section>
    <article v-else-if="report" class="patient-detail">
      <section class="patient-summary">
        <span class="patient-avatar">{{ report.name.slice(0, 2).toLocaleUpperCase('id-ID') }}</span>
        <h1>{{ report.name }}</h1>
        <p>Pasien</p>
        <span class="active-chip">● Pasien terdaftar</span>
        <dl>
          <div>
            <dt>No. RM</dt>
            <dd>{{ report.rm_number ?? 'Belum diterbitkan' }}</dd>
          </div>
          <div>
            <dt>Terdaftar</dt>
            <dd>{{ date(report.registered_at) }}</dd>
          </div>
        </dl>
      </section>
      <section class="patient-detail-content">
        <nav class="detail-tabs" role="tablist" aria-label="Informasi pasien">
          <button
            v-for="tab in [
              { key: 'data', label: 'Data Pasien' },
              { key: 'wali', label: 'Wali' },
              { key: 'form', label: 'Form Awal' },
              { key: 'layanan', label: 'Layanan' },
            ]"
            :key="tab.key"
            type="button"
            role="tab"
            :aria-selected="activeTab === tab.key"
            :class="{ active: activeTab === tab.key }"
            @click="activeTab = tab.key as 'data' | 'wali' | 'form' | 'layanan'"
          >
            {{ tab.label }}
          </button>
        </nav>
        <section v-if="activeTab === 'data'" class="tab-content">
          <h2>Identitas pasien</h2>
          <p class="tab-description">Informasi administratif yang tersedia pada sistem.</p>
          <dl class="report-identity">
            <div>
              <dt>Nama lengkap</dt>
              <dd>{{ report.name }}</dd>
            </div>
            <div>
              <dt>No. RM</dt>
              <dd>{{ report.rm_number ?? 'Belum diterbitkan' }}</dd>
            </div>
            <div>
              <dt>Tanggal terdaftar</dt>
              <dd>{{ date(report.registered_at) }}</dd>
            </div>
          </dl>
        </section>
        <section v-else-if="activeTab === 'wali'" class="tab-content">
          <h2>Wali dan kontak utama</h2>
          <p class="tab-description">Kontak wali belum tersedia pada profil pasien.</p>
          <div class="empty-tab">Belum ada data wali yang tersimpan.</div>
        </section>
        <section v-else-if="activeTab === 'form'" class="tab-content">
          <h2>Form dan dokumen awal</h2>
          <p class="tab-description">Riwayat formulir administratif, bukan evaluasi klinis.</p>
          <div
            v-for="registration in report.registrations"
            :key="registration.id"
            class="form-history"
          >
            <div>
              <b>{{ registration.form_code ?? 'Formulir' }}</b>
              <small>{{ date(registration.created_at) }}</small>
            </div>
            <span>{{ registration.status }}</span>
          </div>
          <div v-if="!report.registrations.length" class="empty-tab">Belum ada formulir awal.</div>
        </section>
        <section v-else class="tab-content">
          <header class="service-tab-heading">
            <div>
              <h2>Layanan pasien</h2>
              <p class="tab-description">Informasi layanan administratif.</p>
            </div>
            <button type="button" disabled title="Pendaftaran layanan pasien belum tersedia">＋ Tambah layanan</button>
          </header>
          <div class="empty-tab">Belum ada layanan pasien yang tercatat.</div>
        </section>
      </section>
    </article>
  </AppLayout>
</template>

<style scoped>
.patient-detail {
  --patient-panel-padding: 20px;
  --patient-accent: #085e86;
  display: grid;
  grid-template-columns: minmax(230px, 1fr) minmax(0, 2.5fr);
  align-items: start;
  gap: 20px;
}
.patient-summary,
.patient-detail-content {
  min-width: 0;
  border: 1px solid #e0e8e9;
  border-radius: 12px;
  background: white;
}
.patient-summary {
  padding: var(--patient-panel-padding);
  text-align: center;
}
.patient-summary > .patient-avatar {
  display: grid;
  place-items: center;
  width: 54px;
  height: 54px;
  margin: 0 auto 10px;
  border-radius: 50%;
  background: #d8f1ec;
  color: #087b69;
  font-size: 1rem;
  font-weight: 750;
}
.patient-summary h1 {
  margin: 0;
  color: #293e47;
  font-size: 1rem;
  overflow-wrap: anywhere;
}
.patient-summary > p {
  margin: 4px 0 10px;
  color: #849399;
  font-size: 0.72rem;
}
.active-chip {
  display: inline-block;
  padding: 4px 8px;
  border-radius: 12px;
  background: #e8f5ee;
  color: #397954;
  font-size: 0.64rem;
}
.patient-summary dl {
  display: grid;
  gap: 10px;
  margin: 15px 0 0;
  padding-top: 12px;
  border-top: 1px solid #edf1f2;
  text-align: left;
}
.patient-summary dl div {
  display: flex;
  justify-content: space-between;
  gap: 10px;
  font-size: 0.7rem;
}
.patient-summary dt {
  color: #7a8a90;
}
.patient-summary dd {
  margin: 0;
  color: #354b53;
  text-align: right;
  overflow-wrap: anywhere;
}
.patient-detail-content {
  padding-inline: var(--patient-panel-padding);
}
.detail-tabs {
  display: flex;
  gap: 16px;
  overflow: auto;
  border-bottom: 1px solid #e8edef;
}
.detail-tabs button {
  flex: none;
  min-height: 44px;
  padding: 10px 4px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: white;
  color: #657980;
  font: inherit;
  font-size: 0.72rem;
  white-space: nowrap;
  cursor: pointer;
}
.detail-tabs button:hover,
.detail-tabs button.active {
  color: var(--patient-accent);
}
.detail-tabs button.active {
  border-bottom-color: var(--color-primary);
  font-weight: 700;
}
.detail-tabs button:focus-visible {
  outline: 2px solid var(--patient-accent);
  outline-offset: -2px;
}
.tab-content {
  padding-block: var(--patient-panel-padding);
}
.tab-content h2 {
  margin: 0;
  color: #2d4249;
  font-size: 0.92rem;
}
.tab-description {
  margin: 5px 0 15px;
  color: #7e8e93;
  font-size: 0.7rem;
}
.tab-content .report-identity {
  gap: 12px;
  margin: 0;
}
.tab-content .report-identity div {
  padding: 12px;
  border: 1px solid #e6eef2;
  background: #f7fafc;
}
.tab-content .report-identity dd {
  overflow-wrap: anywhere;
}
.empty-tab {
  padding: 22px 12px;
  border: 1px dashed #dce6e8;
  border-radius: 7px;
  color: #7d8c91;
  font-size: 0.73rem;
  text-align: center;
}
.form-history {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 11px 0;
  border-top: 1px solid #e8edef;
  color: #3a5058;
  font-size: 0.72rem;
}
.form-history small {
  display: block;
  margin-top: 4px;
  color: #7a8b91;
  font-size: 0.65rem;
}
.form-history > span {
  padding: 4px 7px;
  border-radius: 10px;
  background: #edf4f8;
  color: #5a7583;
  font-size: 0.62rem;
}
.service-tab-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}
.service-tab-heading button {
  padding: 7px 10px;
  border: 1px solid #dce6e8;
  border-radius: 6px;
  background: #f5f7f7;
  color: #819095;
  font-size: 0.68rem;
}
.service-tab-heading button:disabled {
  cursor: not-allowed;
}
.patient-report-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 12px;
  margin: 0 0 20px;
}
.patient-action-group {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.patient-back-link {
  padding: 10px 14px;
  border: 1px solid #b8c8bb;
  border-radius: 8px;
  background: #fff;
  color: #34473b;
  text-decoration: none;
  cursor: pointer;
}
.patient-edit-action,
.report-error button {
  min-height: 42px;
  padding: 10px 16px;
  border: 1px solid #cfdcde;
  border-radius: 9px;
  background: #fff;
  color: #354c55;
  font-weight: 700;
}
.patient-edit-action:disabled {
  background: #f5f7f8;
  color: #66767d;
  cursor: not-allowed;
}
.report-error button {
  cursor: pointer;
}
.patient-report {
  max-width: 980px;
  margin: 0 auto;
  padding: 30px;
  border: 1px solid #dce6dc;
  border-radius: 14px;
  background: white;
}
.report-scope {
  color: #64766a;
  font-size: 13px;
}
.report-identity {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
  margin: 24px 0;
}
.report-identity div {
  padding: 14px;
  border-radius: 9px;
  background: #f5f8f4;
}
.report-identity dt {
  color: #64766a;
  font-size: 12px;
}
.report-identity dd {
  margin: 5px 0 0;
  color: #203129;
  font-weight: 700;
}
.report-registrations h2 {
  color: #203129;
  font-size: 18px;
}
.report-registrations table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}
.report-registrations th,
.report-registrations td {
  padding: 11px;
  border-bottom: 1px solid #e7eee7;
  color: #34473b;
  font-size: 13px;
}
.report-registrations th {
  color: #64766a;
  font-size: 11px;
  text-transform: uppercase;
}
.report-error {
  padding: 16px;
  border: 1px solid #f0c4c4;
  border-radius: 9px;
  background: white;
  color: #932f2f;
}
@media (max-width: 700px) {
  .patient-report-actions {
    margin-bottom: 16px;
  }
  .patient-detail {
    --patient-panel-padding: 16px;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px;
  }
  .patient-summary {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    column-gap: 12px;
    text-align: left;
  }
  .patient-summary > .patient-avatar {
    grid-row: span 3;
    margin: auto;
  }
  .patient-summary dl {
    grid-column: 1/-1;
  }
  .patient-report {
    padding: 18px;
  }
  .report-identity {
    grid-template-columns: 1fr;
  }
  .report-registrations {
    overflow-x: auto;
  }
  .detail-tabs {
    gap: 12px;
  }
}
</style>
