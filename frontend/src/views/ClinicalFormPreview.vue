<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { onBeforeRouteLeave, useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import AppLayout from '../components/AppLayout.vue'
import ClinicalFormRenderer from '../components/ClinicalFormRenderer.vue'
import { catalogEntry, catalogPreviewTemplate, loadRoleSchemas } from '../clinicalForms/catalog'
import { validateClinicalPayload } from '../clinicalForms/schema'
import type { WorkspaceKey } from '../workspaces'

const props = defineProps<{ workspace: Extract<WorkspaceKey, 'tka' | 'psychologist'> }>()
const route = useRoute(), router = useRouter()
const role = computed(() => props.workspace === 'tka' ? 'terapis' : 'psikolog')
const catalogPath = computed(() => props.workspace === 'tka' ? '/terapis/forms' : '/psikolog/forms')
const entry = computed(() => catalogEntry(String(route.params.code ?? ''), role.value))
const sourceSchemas = ref<Record<string, unknown>>({})
const loading = ref(true), loadError = ref('')
let requestId = 0
const preview = computed(() => entry.value ? catalogPreviewTemplate(entry.value, sourceSchemas.value[entry.value.code]) : { template: null, unsupported: [] as string[] })
const values = ref<Record<string, unknown>>({})
const validateNow = ref(false)
const errors = computed(() => preview.value.template && validateNow.value ? validateClinicalPayload(preview.value.template, values.value) : {})
const dirty = computed(() => Object.keys(values.value).length > 0)
const status = ref('')

async function loadPreviewSchema() {
  const currentRequest = ++requestId
  values.value = {}; validateNow.value = false; status.value = ''; loadError.value = ''
  if (!entry.value || entry.value.availability !== 'preview') { loading.value = false; return }
  loading.value = true
  try {
    const loaded = await loadRoleSchemas(role.value)
    if (currentRequest === requestId) sourceSchemas.value = loaded
  } catch {
    if (currentRequest === requestId) loadError.value = 'Schema draft tidak dapat dimuat. Coba lagi atau kembali ke katalog.'
  } finally {
    if (currentRequest === requestId) loading.value = false
  }
}

watch([role, () => route.params.code], loadPreviewSchema, { immediate: true })

function leavePreview() {
  void router.push(catalogPath.value)
}

function validatePreview() {
  validateNow.value = true
  const count = Object.values(errors.value).reduce((total, messages) => total + messages.length, 0)
  status.value = count ? `${count} masalah validasi ditemukan pada preview.` : 'Tidak ditemukan masalah pada field yang didukung. Ini bukan hasil verifikasi klinis.'
}

function clearPreview() {
  values.value = {}
  validateNow.value = false
  status.value = 'Nilai sementara sudah dibuang dari halaman ini.'
}

onBeforeRouteLeave(() => {
  if (!dirty.value) return true
  if (typeof window === 'undefined' || window.confirm('Tinggalkan preview dan buang semua nilai sementara?')) {
    values.value = {}
    return true
  }
  return false
})
</script>

<template>
  <AppLayout :workspace="workspace">
    <AppHeader :workspace="workspace" />
    <header class="preview-heading"><div><p class="eyebrow">PREVIEW LOKAL · DATA SINTETIS SAJA</p><h1>{{ entry?.name ?? 'Preview tidak tersedia' }}</h1></div><button class="preview-close" type="button" @click="leavePreview">Tutup preview</button></header>
    <section v-if="loading" class="preview-state" role="status" aria-live="polite" aria-busy="true">Memuat schema preview…</section>
    <section v-else-if="loadError" class="preview-state preview-error" role="alert"><p>{{ loadError }}</p><button type="button" @click="loadPreviewSchema">Coba lagi</button></section>
    <template v-else-if="entry && entry.availability === 'preview' && preview.template">
      <div class="preview-provenance"><strong>DRAFT · BELUM DISETUJUI UNTUK PENGGUNAAN KLINIS</strong><span>{{ entry.sourceRevisionStatus }}</span><span>Sumber: {{ entry.sourceReference }}</span><span>Checksum salinan: {{ entry.sourceSha256 ?? 'Tidak tersedia di schema' }}</span></div>
      <ClinicalFormRenderer :template="preview.template" preview-mode :model-value="values" :errors="errors" @update:model-value="values = $event" />
      <section v-if="preview.unsupported.length" class="preview-unsupported" aria-labelledby="unsupported-title"><h2 id="unsupported-title">Bagian schema yang belum dapat dirender</h2><p>Field berikut tidak ditampilkan karena schema sumber tidak mendefinisikan struktur inputnya: {{ preview.unsupported.join(', ') }}.</p></section>
      <div v-if="entry.code === 'FORM-013'" class="preview-provenance"><strong>Konteks sesi belum diputuskan.</strong><span>Preview ini tidak memerlukan appointment atau attendance dan tidak mewakili workflow layanan.</span></div>
      <div class="preview-actions"><button type="button" class="preview-primary" @click="validatePreview">Validasi preview</button><button type="button" class="preview-secondary" :disabled="!dirty" @click="clearPreview">Buang nilai</button><p v-if="status" role="status" aria-live="polite">{{ status }}</p></div>
    </template>
    <section v-else class="preview-unavailable" role="status"><h2>Preview tidak tersedia</h2><p v-if="entry">{{ entry.description }} {{ entry.sourceRevisionStatus }}</p><p v-else>Kode formulir ini tidak tersedia pada katalog peran Anda.</p><p v-if="preview.unsupported.length">Schema hanya memuat struktur yang belum didukung: {{ preview.unsupported.join(', ') }}.</p><p>Formulir diblokir atau terbatas tidak dapat dibuka melalui URL langsung.</p><RouterLink :to="catalogPath">Kembali ke katalog</RouterLink></section>
  </AppLayout>
</template>

<style scoped>
.preview-heading { display: flex; align-items: center; justify-content: space-between; gap: 18px; padding-bottom: 18px; border-bottom: 1px solid #e1e7ef; }.preview-heading h1 { color: #24384b; font-size: 25px; }.preview-close, .preview-primary, .preview-secondary { min-height: 42px; padding: 9px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font: inherit; font-size: 12px; font-weight: 650; }.preview-close, .preview-secondary { background: white; color: #34495d; }.preview-provenance, .preview-unsupported, .preview-unavailable, .preview-state { display: grid; gap: 7px; padding: 14px 16px; border: 1px solid #efdfb3; border-radius: 10px; background: #fff9e9; color: #654d1e; font-size: 12px; line-height: 1.6; overflow-wrap: anywhere; }.preview-unsupported { border-color: #dbe3ee; background: #f8fafc; color: #4b5e70; }.preview-unavailable h2, .preview-unsupported h2 { font-size: 16px; }.preview-unavailable a { justify-self: start; }.preview-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }.preview-primary { border-color: #123c50; background: #123c50; color: white; }.preview-primary:hover { background: #1d5870; }.preview-secondary:disabled { opacity: .55; cursor: not-allowed; }.preview-actions p { flex-basis: 100%; color: #405468; font-size: 12px; }.preview-unavailable { border-color: #e2e8f0; background: white; color: #43566b; }.preview-state { border-color: #dbe3ee; background: white; color: #4b5e70; }.preview-error { border-color: #fecaca; background: #fff7f7; color: #7f1d1d; }.preview-error button { justify-self: start; min-height: 38px; padding: 7px 12px; border: 1px solid currentColor; border-radius: 7px; background: white; color: inherit; font: inherit; }
@media (max-width: 520px) { .preview-heading { align-items: flex-start; flex-direction: column; }.preview-heading h1 { font-size: 22px; } }
</style>
