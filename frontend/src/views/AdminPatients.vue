<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import AdminPageHeading from '../components/AdminPageHeading.vue'
import AppLayout from '../components/AppLayout.vue'
import { ApiError, api } from '../auth'

type PatientRow = { id: number; name: string; rm_number: string | null; created_at: string | null }
type PatientPage = {
  data: PatientRow[]
  meta: { current_page: number; last_page: number; total: number }
}
const rows = ref<PatientRow[]>([])
const search = ref('')
const page = ref(1)
const lastPage = ref(1)
const total = ref(0)
const pageSize = ref(10)
const rmStatus = ref('ALL')
const filterOpen = ref(false)
const loading = ref(false)
const error = ref('')
let appliedSearch = ''
let requestedPage = 1
let listRequest = 0

const pageNumbers = computed(() => {
  const start = Math.max(1, Math.min(page.value - 2, lastPage.value - 4))
  return Array.from({ length: Math.min(5, lastPage.value) }, (_, index) => start + index)
})
const pageSummary = computed(() => {
  if (loading.value) return 'Memuat data pasien…'
  if (error.value) return 'Daftar pasien belum dapat dimuat.'
  if (!rows.value.length) return '0 pasien'
  const first = (page.value - 1) * pageSize.value + 1
  return `Menampilkan ${first}–${first + rows.value.length - 1} dari ${total.value.toLocaleString('id-ID')} pasien`
})

function formatDate(value: string | null) {
  if (!value) return '—'
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(value))
}

async function load(pageNumber = 1) {
  const request = ++listRequest
  requestedPage = pageNumber
  loading.value = true
  error.value = ''
  try {
    const params = new URLSearchParams({
      page: String(pageNumber),
      per_page: String(pageSize.value),
      search: appliedSearch,
      rm_status: rmStatus.value,
    })
    const result: PatientPage = await api(`/api/admin/patients?${params}`)
    if (request !== listRequest) return
    if (pageNumber > result.meta.last_page) {
      await load(result.meta.last_page)
      return
    }
    rows.value = result.data
    page.value = result.meta.current_page
    lastPage.value = result.meta.last_page
    total.value = result.meta.total
  } catch (cause) {
    if (request !== listRequest) return
    error.value =
      cause instanceof ApiError && cause.status === 403
        ? 'Akun ini tidak memiliki izin melihat daftar Pasien & RM.'
        : 'Daftar pasien belum dapat dimuat. Silakan coba lagi.'
  } finally {
    if (request === listRequest) loading.value = false
  }
}

function submitSearch() {
  appliedSearch = search.value.trim()
  void load()
}

function selectRmStatus(status: string) {
  rmStatus.value = status
  void load()
}

function goToPage(pageNumber: number) {
  if (pageNumber < 1 || pageNumber > lastPage.value || pageNumber === page.value) return
  void load(pageNumber)
}

onMounted(load)
</script>

<template>
  <AppLayout workspace="admin">
    <AdminPageHeading
      class="patients-heading"
      eyebrow="Administrasi Klinik"
      title="Daftar pasien"
      description="Cari pasien berdasarkan nama atau nomor rekam medis."
    >
      <template #action>
        <RouterLink class="page-primary-action" to="/admin/registrations?new=1">
          <span aria-hidden="true">＋</span> Tambah pasien
        </RouterLink>
      </template>
    </AdminPageHeading>

    <section class="patients-directory" aria-label="Daftar pasien">
      <div class="patient-tabs" role="tablist" aria-label="Filter nomor rekam medis">
        <button
          type="button"
          role="tab"
          :aria-selected="rmStatus === 'ALL'"
          :class="{ active: rmStatus === 'ALL' }"
          @click="selectRmStatus('ALL')"
        >Semua <b>{{ rmStatus === 'ALL' ? total : ' ' }}</b>
        </button>
        <button
          type="button"
          role="tab"
          :aria-selected="rmStatus === 'NOT_ISSUED'"
          :class="{ active: rmStatus === 'NOT_ISSUED' }"
          @click="selectRmStatus('NOT_ISSUED')"
        >RM belum terbit</button>
      </div>
      <form class="patients-search" role="search" @submit.prevent="submitSearch">
        <label class="sr-only" for="patient-search">Cari pasien</label>
        <input
          id="patient-search"
          v-model="search"
          type="search"
          maxlength="150"
          placeholder="Cari nama atau nomor RM"
        />
        <button type="submit" :disabled="loading">⌕ <span class="sr-only">Cari</span>
        </button>
        <button type="button" :aria-expanded="filterOpen" @click="filterOpen = !filterOpen">☷ Filter</button>
        <label v-if="filterOpen" class="rm-filter">Status RM
          <select v-model="rmStatus" @change="load()">
            <option value="ALL">Semua</option>
            <option value="NOT_ISSUED">Belum terbit</option>
            <option value="ISSUED">Sudah terbit</option>
          </select>
        </label>
      </form>

      <p v-if="loading" class="patients-state">Memuat data pasien…</p>
      <section v-else-if="error" class="patients-error" role="alert">
        <p>{{ error }}</p>
        <button type="button" @click="load(requestedPage)">Coba lagi</button>
      </section>
      <div v-else class="patients-table-wrap">
        <table>
          <thead>
            <tr>
              <th>Nama pasien</th>
              <th>No. RM</th>
              <th>Kontak utama</th>
              <th>Layanan aktif</th>
              <th>Form awal</th>
              <th>Diperbarui</th>
              <th class="patients-row-action">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="patient in rows" :key="patient.id">
              <td class="patient-name">
                <b :id="`patient-name-${patient.id}`">{{ patient.name }}</b>
              </td>
              <td>
                <span v-if="patient.rm_number" class="rm-value">{{ patient.rm_number }}</span>
                <span v-else class="rm-pending">Belum diterbitkan</span>
              </td>
              <td>—</td>
              <td>—</td>
              <td>—</td>
              <td>{{ formatDate(patient.created_at) }}</td>
              <td class="patients-row-action">
                <RouterLink
                  class="patient-detail-link"
                  :to="`/admin/patients/${patient.id}/report`"
                  :aria-describedby="`patient-name-${patient.id}`"
                >Lihat detail</RouterLink>
              </td>
            </tr>
            <tr v-if="rows.length === 0">
              <td colspan="7" class="patients-empty">Belum ada pasien pada pilihan ini.</td>
            </tr>
          </tbody>
        </table>
      </div>
      <footer class="patients-pagination">
        <span role="status" aria-live="polite">{{ pageSummary }}</span>
        <div class="patients-page-controls">
          <label>
            Data per halaman
            <select v-model.number="pageSize" @change="load()">
              <option :value="5">5</option>
              <option :value="10">10</option>
            </select>
          </label>
          <nav v-if="lastPage > 1" aria-label="Halaman pasien">
            <button
              type="button"
              aria-label="Halaman sebelumnya"
              :disabled="page <= 1"
              @click="goToPage(page - 1)"
            >‹</button>
            <button
              v-for="number in pageNumbers"
              :key="number"
              type="button"
              :aria-label="`Halaman ${number}`"
              :aria-current="number === page ? 'page' : undefined"
              @click="goToPage(number)"
            >{{ number }}</button>
            <button
              type="button"
              aria-label="Halaman berikutnya"
              :disabled="page >= lastPage"
              @click="goToPage(page + 1)"
            >›</button>
          </nav>
        </div>
      </footer>
    </section>
    <p class="patients-privacy">Kolom wali, layanan aktif, dan formulir awal belum tersedia pada data pasien saat ini. Informasi klinis tidak ditampilkan.</p>
  </AppLayout>
</template>

<style scoped>
.patients-heading {
  margin-bottom: 24px;
}
.patients-directory {
  overflow: hidden;
  border: 1px solid #dfe8e9;
  border-radius: 13px;
  background: white;
}
.patient-tabs {
  display: flex;
  gap: 5px;
  overflow: auto;
  padding: 12px 14px 8px;
  border-bottom: 1px solid #edf1f2;
}
.patient-tabs button {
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
.patient-tabs button.active {
  background: #edf5f5;
  color: #263d45;
}
.patient-tabs b {
  padding: 2px 6px;
  border-radius: 10px;
  background: #e1f3fa;
  color: #198ac0;
  font-size: 0.65rem;
}
.patients-search {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
  padding: 9px 14px;
  border-bottom: 1px solid #e8eef0;
}
.patients-search input {
  width: min(350px, 60vw);
  min-height: 38px;
  padding: 8px 11px;
  border: 1px solid #dce6e8;
  border-radius: 7px;
  background: #fafcfc;
  color: #233b43;
  font: inherit;
  font-size: 0.76rem;
}
.patients-search button {
  min-height: 36px;
  padding: 7px 11px;
  border: 1px solid #dce6e8;
  border-radius: 7px;
  background: #fff;
  color: #465c64;
  font-size: 0.75rem;
  font-weight: 650;
  white-space: nowrap;
  cursor: pointer;
}
.rm-filter {
  display: flex;
  align-items: center;
  gap: 7px;
  color: #657781;
  font-size: 0.72rem;
}
.rm-filter select {
  min-height: 34px;
  padding: 6px 9px;
  border: 1px solid #dce6e8;
  border-radius: 6px;
  background: white;
  color: #344b54;
  font: inherit;
  font-size: 0.72rem;
}
.patients-search button:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}
.patients-table-wrap {
  overflow-x: auto;
}
.patients-state,
.patients-error {
  border: 1px solid #dce6dc;
  border-radius: 14px;
  background: #fff;
}
table {
  width: 100%;
  border-collapse: collapse;
  text-align: left;
}
th,
td {
  padding: 12px;
  border-bottom: 1px solid #e7edef;
  color: #344b54;
  font-size: 0.73rem;
}
tbody tr:last-child td {
  border-bottom: 0;
}
th {
  background: #f7fafa;
  color: #71838a;
  font-size: 0.64rem;
  letter-spacing: 0.04em;
  text-transform: uppercase;
  white-space: nowrap;
}
.patient-name {
  min-width: 170px;
}
.patient-name b {
  display: block;
  white-space: normal;
  overflow-wrap: anywhere;
  color: #29424c;
}
.patients-row-action {
  text-align: right;
}
.patient-detail-link {
  display: inline-flex;
  align-items: center;
  min-height: 36px;
  padding: 6px 12px;
  border: 1px solid #cfdcde;
  border-radius: 7px;
  background: #fff;
  color: #354c55;
  font: inherit;
  font-weight: 700;
  text-decoration: none;
  white-space: nowrap;
}
.patient-detail-link:hover {
  background: #f1f6f6;
}
.patient-detail-link:focus-visible {
  outline: 2px solid #085e86;
  outline-offset: 2px;
}
.rm-value {
  font-variant-numeric: tabular-nums;
  font-weight: 700;
}
.rm-pending {
  color: #87611a;
}
.patients-empty {
  padding: 34px 18px;
  text-align: center;
  color: #64766a;
}
.patients-pagination {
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
.patients-page-controls {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}
.patients-page-controls :is(label, nav) {
  display: flex;
  align-items: center;
  gap: 6px;
}
.patients-page-controls nav {
  flex-wrap: wrap;
}
.patients-page-controls :is(button, select) {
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
.patients-page-controls button:hover:not(:disabled):not([aria-current='page']) {
  background: #edf5f8;
}
.patients-page-controls [aria-current='page'] {
  border-color: #086d99;
  background: #086d99;
  color: #fff;
}
.patients-page-controls button:disabled {
  opacity: 0.45;
  cursor: not-allowed;
}
.patients-page-controls :is(button, select):focus-visible {
  outline: 2px solid #085e86;
  outline-offset: 2px;
}
.patients-error button {
  border: 1px solid #bac8bc;
  border-radius: 8px;
  background: white;
  color: #34473b;
  padding: 8px 12px;
  cursor: pointer;
}
.patients-state,
.patients-error {
  margin: 0;
  padding: 18px;
  color: #46584d;
}
.patients-error {
  border-color: #f0c4c4;
  color: #932f2f;
}
.patients-privacy {
  margin-top: 14px;
  color: #6d7e72;
  font-size: 12px;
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
@media (max-width: 600px) {
  .patients-search {
    flex-wrap: wrap;
  }
  .patients-search input {
    width: 100%;
    flex: 1;
  }
  th,
  td {
    padding: 10px;
    white-space: nowrap;
  }
}
</style>
