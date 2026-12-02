<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import AppLayout from '../components/AppLayout.vue'
import { catalogForRole, catalogPreviewTemplate, loadRoleSchemas, type ClinicalCatalogEntry } from '../clinicalForms/catalog'
import type { WorkspaceKey } from '../workspaces'

const props = defineProps<{ workspace: Extract<WorkspaceKey, 'tka' | 'psychologist'> }>()
const role = computed(() => props.workspace === 'tka' ? 'terapis' : 'psikolog')
const roleLabel = computed(() => props.workspace === 'tka' ? 'Terapis' : 'Psikolog')
const sourceSchemas = ref<Record<string, unknown>>({})
const loading = ref(true), loadError = ref('')
let requestId = 0
const forms = computed(() => catalogForRole(role.value).map(entry => ({ entry, preview: catalogPreviewTemplate(entry, sourceSchemas.value[entry.code]) })))
const previewable = computed(() => forms.value.filter(item => item.entry.availability === 'preview' && item.preview.template))
const unavailable = computed(() => forms.value.filter(item => item.entry.availability === 'preview' && !item.preview.template))
const blocked = computed(() => forms.value.filter(item => item.entry.availability === 'blocked'))
const restricted = computed(() => forms.value.filter(item => item.entry.availability === 'restricted'))

function previewPath(entry: ClinicalCatalogEntry) {
  return props.workspace === 'tka' ? `/terapis/forms/${entry.code}/preview` : `/psikolog/forms/${entry.code}/preview`
}

async function loadCatalogSchemas() {
  const currentRequest = ++requestId
  loading.value = true
  loadError.value = ''
  try {
    const loaded = await loadRoleSchemas(role.value)
    if (currentRequest === requestId) sourceSchemas.value = loaded
  } catch {
    if (currentRequest === requestId) loadError.value = 'Schema draft tidak dapat dimuat. Silakan coba lagi.'
  } finally {
    if (currentRequest === requestId) loading.value = false
  }
}

onMounted(loadCatalogSchemas)
watch(role, loadCatalogSchemas)
</script>

<template>
  <AppLayout :workspace="workspace">
    <AppHeader :workspace="workspace" />
    <header class="catalog-heading">
      <div><p class="eyebrow">REFERENSI {{ roleLabel.toLocaleUpperCase('id-ID') }}</p><h1>Formulir {{ roleLabel }}</h1><p>Daftar ini berasal dari metadata registry dan schema draft. Tidak ada formulir yang aktif untuk pelayanan.</p></div>
      <RouterLink :to="workspace === 'tka' ? '/terapis' : '/psikolog'">Kembali ke dashboard</RouterLink>
    </header>
    <div class="catalog-notice" role="note">
      <strong>Preview demo saja.</strong> Sumber yang tersedia adalah salinan backup; revisi kanonik JMC dan persetujuan klinis belum terverifikasi. Preview menggunakan data yang Anda ketik di memori halaman saja. Isi hanya data sintetis.
    </div>

    <section v-if="loading" class="catalog-load-state" role="status" aria-live="polite" aria-busy="true">Memuat metadata schema draft…</section>
    <section v-else-if="loadError" class="catalog-load-state catalog-load-error" role="alert"><p>{{ loadError }}</p><button type="button" @click="loadCatalogSchemas">Coba lagi</button></section>
    <template v-else>
    <section class="catalog-section" aria-labelledby="previewable-title">
      <div class="catalog-section-heading"><div><h2 id="previewable-title">Draft untuk preview</h2><p>Field dan opsi yang tersedia pada schema draft ditampilkan apa adanya; isian wajib hanya digunakan jika ditandai sumber.</p></div><span class="catalog-count">{{ previewable.length }}</span></div>
      <div v-if="previewable.length" class="catalog-grid">
        <article v-for="item in previewable" :key="item.entry.code" class="catalog-card">
          <div class="catalog-card-top"><span class="form-code-chip">{{ item.entry.code }}</span><span class="status-chip status-draft">DRAFT · BELUM DISETUJUI</span></div>
          <h3>{{ item.entry.name }}</h3><p>{{ item.entry.description }}</p>
          <dl><div><dt>Layanan</dt><dd>{{ item.entry.service }}</dd></div><div><dt>Sumber</dt><dd>{{ item.entry.sourceReference }}</dd></div><div><dt>Checksum</dt><dd>{{ item.entry.sourceSha256 ?? 'Tidak tersedia di schema' }}</dd></div><div><dt>Revisi</dt><dd>{{ item.entry.sourceRevisionStatus }}</dd></div></dl>
          <p v-if="item.preview.unsupported.length" class="unsupported-note"><strong>Struktur belum didukung:</strong> {{ item.preview.unsupported.join(', ') }}. Bagian ini tidak ditampilkan sebagai input.</p>
          <RouterLink class="catalog-action" :to="previewPath(item.entry)">Buka preview lokal <span aria-hidden="true">→</span></RouterLink>
        </article>
      </div>
      <div v-else class="catalog-empty">Belum ada schema dengan field yang dapat dipreview.</div>
    </section>

    <section v-if="unavailable.length" class="catalog-section" aria-labelledby="unavailable-title">
      <div class="catalog-section-heading"><div><h2 id="unavailable-title">Schema belum dapat dirender</h2><p>Struktur field berulang atau tabel pada schema sumber durung cukup diterangake kanggo preview.</p></div><span class="catalog-count">{{ unavailable.length }}</span></div>
      <article v-for="item in unavailable" :key="item.entry.code" class="restricted-card"><div><span class="form-code-chip">{{ item.entry.code }}</span><span class="status-chip status-draft">DRAFT · BELUM DISETUJUI</span><h3>{{ item.entry.name }}</h3><p>{{ item.entry.description }}</p><p v-if="item.preview.unsupported.length">Field yang belum didukung: {{ item.preview.unsupported.join(', ') }}.</p></div></article>
    </section>

    <section v-if="blocked.length" class="catalog-section" aria-labelledby="blocked-title">
      <div class="catalog-section-heading"><div><h2 id="blocked-title">Diblokir</h2><p>Formulir dengan konflik sumber atau pemetaan yang belum selesai.</p></div><span class="catalog-count">{{ blocked.length }}</span></div>
      <article v-for="item in blocked" :key="item.entry.code" class="restricted-card"><div><span class="form-code-chip">{{ item.entry.code }}</span><span class="status-chip status-blocked">DIBLOKIR</span><h3>{{ item.entry.name }}</h3><p>{{ item.entry.description }}</p><small>{{ item.entry.sourceRevisionStatus }}</small></div></article>
    </section>

    <section v-if="restricted.length" class="catalog-section" aria-labelledby="restricted-title">
      <div class="catalog-section-heading"><div><h2 id="restricted-title">Instrumen eksternal terbatas</h2><p>Konten, pertanyaan, lampiran, dan scoring tidak direproduksi dalam aplikasi.</p></div><span class="catalog-count">{{ restricted.length }}</span></div>
      <article v-for="item in restricted" :key="item.entry.code" class="restricted-card"><div><span class="form-code-chip">{{ item.entry.code }}</span><span class="status-chip status-restricted">ISI TIDAK TERSEDIA</span><h3>{{ item.entry.name }}</h3><p>{{ item.entry.description }}</p><small>{{ item.entry.sourceRevisionStatus }}</small></div></article>
    </section>
    </template>
  </AppLayout>
</template>

<style scoped>
.catalog-heading { display: flex; align-items: end; justify-content: space-between; gap: 20px; padding-bottom: 22px; border-bottom: 1px solid #e1e7ef; }
.catalog-heading h1 { margin: 0; color: #24384b; font-size: 27px; }.catalog-heading p:not(.eyebrow) { max-width: 720px; margin-top: 8px; color: #526577; font-size: 13px; line-height: 1.65; }.catalog-heading > a { flex: none; font-size: 13px; }
.catalog-notice { padding: 14px 16px; border: 1px solid #efdfb3; border-radius: 10px; background: #fff9e9; color: #654d1e; font-size: 13px; line-height: 1.65; }
.catalog-section { display: grid; gap: 16px; }.catalog-section-heading { display: flex; justify-content: space-between; align-items: center; gap: 15px; }.catalog-section-heading h2 { margin: 0; color: #24384b; font-size: 18px; }.catalog-section-heading p { margin: 6px 0 0; color: #526577; font-size: 12px; line-height: 1.6; }.catalog-count { display: grid; place-items: center; min-width: 32px; height: 32px; border-radius: 50%; background: #eaf1f6; color: #42576c; font-size: 13px; font-weight: 700; }
.catalog-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }.catalog-card, .restricted-card, .catalog-empty { min-width: 0; padding: 20px; border: 1px solid #e2e8f0; border-radius: 12px; background: white; }.catalog-card { display: flex; flex-direction: column; align-items: flex-start; }.catalog-card-top { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; }.form-code-chip, .status-chip { display: inline-flex; align-items: center; min-height: 24px; padding: 4px 8px; border-radius: 99px; font-size: 10px; font-weight: 700; letter-spacing: .3px; }.form-code-chip { background: #edf2f7; color: #42576c; }.status-draft { background: #fff2d9; color: #744210; }.status-blocked { margin-left: 7px; background: #fff0f0; color: #8d2525; }.status-restricted { margin-left: 7px; background: #f0eef9; color: #514175; }
.catalog-card h3, .restricted-card h3 { margin: 14px 0 5px; color: #263b4d; font-size: 16px; line-height: 1.45; }.catalog-card > p, .restricted-card p { margin: 0; color: #526577; font-size: 12px; line-height: 1.65; }.catalog-card dl { display: grid; gap: 9px; width: 100%; margin: 16px 0; }.catalog-card dl > div { display: grid; grid-template-columns: minmax(72px, .28fr) minmax(0, 1fr); gap: 10px; }.catalog-card dt, .restricted-card small { color: #526577; font-size: 11px; }.catalog-card dd { margin: 0; color: #405468; font-size: 11px; line-height: 1.55; overflow-wrap: anywhere; }.unsupported-note { width: 100%; margin: 0 0 12px !important; padding: 9px 10px; border-radius: 7px; background: #f6f7f9; color: #4e5e6d !important; }
.catalog-action { display: inline-flex; align-items: center; gap: 12px; min-height: 40px; margin-top: auto; padding: 9px 13px; border-radius: 8px; background: #123c50; color: white; text-decoration: none; font-size: 12px; font-weight: 650; }.catalog-action:hover { background: #1d5870; }.restricted-card { display: flex; gap: 12px; }.restricted-card p { margin-bottom: 9px; }.catalog-empty { color: #526577; font-size: 13px; }
.catalog-load-state { padding: 18px; border: 1px solid #dbe3ee; border-radius: 10px; background: white; color: #4a5e70; font-size: 13px; }.catalog-load-error { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; color: #7f1d1d; }.catalog-load-error button { min-height: 38px; padding: 7px 12px; border: 1px solid #7f1d1d; border-radius: 7px; background: white; color: inherit; font: inherit; }
@media (max-width: 720px) { .catalog-heading { align-items: flex-start; flex-direction: column; }.catalog-grid { grid-template-columns: minmax(0, 1fr); } }
</style>
