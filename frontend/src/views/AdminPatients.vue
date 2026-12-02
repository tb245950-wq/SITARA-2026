<script setup lang="ts">
import { onMounted, ref } from 'vue'
import AppLayout from '../components/AppLayout.vue'
import { ApiError, api } from '../auth'

type PatientRow = { id: number; name: string; rm_number: string | null; created_at: string | null }
type PatientPage = { data: PatientRow[]; meta: { current_page: number; last_page: number; total: number } }
const rows = ref<PatientRow[]>([])
const search = ref('')
const page = ref(1)
const lastPage = ref(1)
const total = ref(0)
const rmStatus = ref('ALL')
const filterOpen = ref(false)
const loading = ref(false)
const error = ref('')

function formatDate(value: string | null) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(value))
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const params = new URLSearchParams({ page: String(page.value), per_page: '20', search: search.value, rm_status: rmStatus.value })
    const result: PatientPage = await api(`/api/admin/patients?${params}`)
    rows.value = result.data
    page.value = result.meta.current_page
    lastPage.value = result.meta.last_page
    total.value = result.meta.total
  } catch (cause) {
    error.value = cause instanceof ApiError && cause.status === 403
      ? 'Akun ini tidak memiliki izin melihat daftar Pasien & RM.'
      : 'Daftar pasien belum dapat dimuat. Silakan coba lagi.'
  } finally {
    loading.value = false
  }
}

function submitSearch() {
  page.value = 1
  void load()
}

onMounted(load)
</script>

<template>
  <AppLayout workspace="admin">
    <header class="patients-heading">
      <div>
        <p class="eyebrow">DIREKTORI PASIEN</p>
        <h1>Daftar pasien</h1>
        <p>Cari identitas, RM, dan status data pasien.</p>
      </div>
      <RouterLink to="/admin/registrations?new=1">＋ Tambah pasien</RouterLink>
    </header>

    <section class="patients-directory" aria-label="Daftar pasien">
      <div class="patient-tabs" role="tablist" aria-label="Filter nomor rekam medis"><button type="button" role="tab" :aria-selected="rmStatus === 'ALL'" :class="{ active: rmStatus === 'ALL' }" @click="rmStatus = 'ALL'; page = 1; load()">Semua <b>{{ rmStatus === 'ALL' ? total : ' ' }}</b></button><button type="button" role="tab" :aria-selected="rmStatus === 'NOT_ISSUED'" :class="{ active: rmStatus === 'NOT_ISSUED' }" @click="rmStatus = 'NOT_ISSUED'; page = 1; load()">RM belum terbit</button></div>
      <form class="patients-search" role="search" @submit.prevent="submitSearch"><label class="sr-only" for="patient-search">Cari pasien</label><input id="patient-search" v-model="search" type="search" maxlength="150" placeholder="Cari nama atau nomor RM"><button type="submit" :disabled="loading">⌕ <span class="sr-only">Cari</span></button><button type="button" :aria-expanded="filterOpen" @click="filterOpen = !filterOpen">☷ Filter</button><label v-if="filterOpen" class="rm-filter">Status RM<select v-model="rmStatus" @change="page = 1; load()"><option value="ALL">Semua</option><option value="NOT_ISSUED">Belum terbit</option><option value="ISSUED">Sudah terbit</option></select></label></form>

      <p v-if="loading" class="patients-state" role="status">Memuat data pasien…</p>
      <section v-else-if="error" class="patients-error" role="alert"><p>{{ error }}</p><button type="button" @click="load">Coba lagi</button></section>
      <div v-else class="patients-table-wrap">
      <div class="patients-table-summary">{{ total.toLocaleString('id-ID') }} data pasien</div>
      <table>
        <thead><tr><th>Pasien</th><th>No. RM</th><th>Kontak utama</th><th>Layanan aktif</th><th>Form awal</th><th>Diperbarui</th><th>Aksi</th></tr></thead>
        <tbody>
          <tr v-for="patient in rows" :key="patient.id">
            <td><span class="patient-avatar">{{ patient.name.slice(0, 2).toLocaleUpperCase('id-ID') }}</span><b>{{ patient.name }}</b></td>
            <td><span v-if="patient.rm_number" class="rm-value">{{ patient.rm_number }}</span><span v-else class="rm-pending">Belum diterbitkan</span></td>
            <td>—</td><td>—</td><td>—</td><td>{{ formatDate(patient.created_at) }}</td>
            <td><RouterLink :to="`/admin/patients/${patient.id}/report`">Akses detail</RouterLink></td>
          </tr>
          <tr v-if="rows.length === 0"><td colspan="7" class="patients-empty">Belum ada pasien pada pilihan ini.</td></tr>
        </tbody>
      </table>
      <footer class="patients-pagination">
        <button type="button" :disabled="loading || page <= 1" @click="page--; load()">Sebelumnya</button>
        <span>Halaman {{ page }} dari {{ lastPage }}</span>
        <button type="button" :disabled="loading || page >= lastPage" @click="page++; load()">Berikutnya</button>
      </footer>
      </div>
    </section>
    <p class="patients-privacy">Kolom wali, layanan aktif, dan formulir awal belum tersedia pada data pasien saat ini. Informasi klinis tidak ditampilkan.</p>
  </AppLayout>
</template>

<style scoped>
.patients-heading { display: flex; justify-content: space-between; align-items: flex-end; gap: 20px; margin: 10px 0 24px; }
.patients-heading .eyebrow { margin: 0 0 8px; color: #607367; font-size: 12px; font-weight: 700; letter-spacing: .08em; }
.patients-heading h1 { margin: 0; color: #203129; font-size: clamp(28px, 3vw, 38px); }
.patients-heading p:last-child { margin: 8px 0 0; color: #627267; }
.patients-heading > a, .patients-search button { border: 0; border-radius: 9px; background: #caff83; color: #203129; font-weight: 700; padding: 12px 18px; text-decoration: none; white-space: nowrap; }
.patients-directory { overflow:hidden; border:1px solid #dfe8e9; border-radius:13px; background:white; }
.patient-tabs { display:flex; gap:5px; overflow:auto; padding:12px 14px 8px; border-bottom:1px solid #edf1f2; }
.patient-tabs button { display:flex; align-items:center; gap:7px; flex:none; padding:8px 12px; border:0; border-radius:7px; background:transparent; color:#657781; font-size:.74rem; font-weight:650; cursor:pointer; }
.patient-tabs button.active { background:#edf5f5; color:#263d45; }.patient-tabs b { padding:2px 6px; border-radius:10px; background:#e1f3fa; color:#198ac0; font-size:.65rem; }
.patients-search { display:flex; align-items:center; gap:8px; margin:0; padding:9px 14px; border-bottom:1px solid #e8eef0; }
.patients-search input { width:min(350px,60vw); min-height:38px; padding:8px 11px; border:1px solid #dce6e8; border-radius:7px; background:#fafcfc; color:#233b43; font:inherit; font-size:.76rem; }
.patients-search button { min-height:36px; padding:7px 11px; border:1px solid #dce6e8; border-radius:7px; background:#fff; color:#465c64; font-size:.75rem; font-weight:650; cursor:pointer; }
.rm-filter{display:flex;align-items:center;gap:7px;color:#657781;font-size:.72rem}.rm-filter select{min-height:34px;padding:6px 9px;border:1px solid #dce6e8;border-radius:6px;background:white;color:#344b54;font:inherit;font-size:.72rem}
.patients-search button:disabled, .patients-pagination button:disabled { opacity: .55; cursor: not-allowed; }
.patients-table-wrap, .patients-state, .patients-error { overflow-x: auto; border: 1px solid #dce6dc; border-radius: 14px; background: #fff; }
.patients-table-summary { padding: 11px 14px; color: #71838a; font-size: .7rem; border-bottom: 1px solid #e7edef; }
table { width: 100%; border-collapse: collapse; text-align: left; }
th, td { padding: 12px; border-bottom: 1px solid #e7edef; color: #344b54; font-size: .73rem; }
th { background:#f7fafa; color: #71838a; font-size: .64rem; letter-spacing: .04em; text-transform: uppercase; white-space:nowrap; }
td:first-child { min-width:170px; }td:first-child b { vertical-align:middle; color:#29424c; }.patient-avatar { display:inline-grid; place-items:center; width:28px;height:28px;margin-right:8px;border-radius:50%;background:#dff2ee;color:#087b69;font-size:.64rem;font-weight:750;vertical-align:middle; }
.rm-value { font-variant-numeric: tabular-nums; font-weight: 700; }
.rm-pending { color: #87611a; }
.patients-empty { padding: 34px 18px; text-align: center; color: #64766a; }
.patients-pagination { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 18px; color: #64766a; font-size: 13px; }
.patients-pagination button, .patients-error button { border: 1px solid #bac8bc; border-radius: 8px; background: white; color: #34473b; padding: 8px 12px; cursor: pointer; }
.patients-state, .patients-error { margin: 0; padding: 18px; color: #46584d; }
.patients-error { border-color: #f0c4c4; color: #932f2f; }
.patients-privacy { margin-top: 14px; color: #6d7e72; font-size: 12px; }
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
@media (max-width: 600px) { .patients-heading { align-items: flex-start; flex-direction: column; }.patients-heading>a { align-self:stretch;text-align:center }.patients-search { flex-wrap:wrap; }.patients-search input { width:100%;flex:1 }th, td { padding: 10px; white-space: nowrap; } }
</style>
