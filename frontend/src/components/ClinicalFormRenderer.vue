<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import ClinicalFormField from './ClinicalFormField.vue'
import FormValidationSummary from './FormValidationSummary.vue'
import { getFormProgress, groupFieldsBySection, isPreviewableDraft, isRenderableTemplate, type ClinicalFormTemplate } from '../clinicalForms/schema'

const props = withDefaults(defineProps<{
  template: unknown
  modelValue?: Record<string, unknown>
  savedModelValue?: Record<string, unknown>
  errors?: Record<string, string[]>
  loading?: boolean
  error?: string | null
  readOnly?: boolean
  previewMode?: boolean
}>(), { modelValue: () => ({}), errors: () => ({}), loading: false, error: null, readOnly: false, previewMode: false })

const emit = defineEmits<{
  'update:modelValue': [value: Record<string, unknown>]
  retry: []
}>()
const readyTemplate = computed(() => {
  if (props.previewMode) return isPreviewableDraft(props.template) ? props.template : null
  return isRenderableTemplate(props.template) ? props.template : null
})
const sections = computed(() => readyTemplate.value ? groupFieldsBySection(readyTemplate.value) : [])
const activeSectionIndex = ref(0)
const initialSnapshot = ref('{}')
const baselineReady = ref(false)
const progress = computed(() => readyTemplate.value ? getFormProgress(readyTemplate.value, props.modelValue, props.errors) : { completed: 0, total: 0, percent: 0 })
const isDirty = computed(() => {
  if (!baselineReady.value || props.readOnly) return false
  const baseline = props.savedModelValue === undefined ? initialSnapshot.value : serialize(props.savedModelValue)
  return serialize(props.modelValue) !== baseline
})
const fieldLabels = computed(() => {
  const labels: Record<string, string> = {}
  function collect(schema: ClinicalFormTemplate['field_schema'], prefix = '') {
    for (const [name, field] of Object.entries(schema)) {
      const path = prefix ? `${prefix}.${name}` : name
      labels[path] = field.label
      if (field.items) collect(field.items, path)
    }
  }
  if (readyTemplate.value) collect(readyTemplate.value.field_schema)
  return labels
})

watch(() => [props.loading, readyTemplate.value?.code, readyTemplate.value?.version], () => {
  activeSectionIndex.value = 0
  if (!props.loading && props.savedModelValue === undefined) {
    initialSnapshot.value = serialize(props.modelValue)
    baselineReady.value = true
  }
}, { immediate: true })

function serialize(value: Record<string, unknown>) {
  try { return JSON.stringify(value) } catch { return '' }
}

function updateField(name: string, value: unknown) {
  if (!props.readOnly) emit('update:modelValue', { ...props.modelValue, [name]: value })
}

function onSectionKeydown(event: KeyboardEvent, index: number) {
  if (!sections.value.length) return
  let next = index
  if (event.key === 'ArrowRight' || event.key === 'ArrowDown') next = (index + 1) % sections.value.length
  else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') next = (index - 1 + sections.value.length) % sections.value.length
  else if (event.key === 'Home') next = 0
  else if (event.key === 'End') next = sections.value.length - 1
  else return
  event.preventDefault()
  activeSectionIndex.value = next
  nextTick(() => document.getElementById(`${readyTemplate.value?.code}-tab-${next}`)?.focus())
}

async function focusField(path: string) {
  const field = path.split('.')[0]
  const sectionIndex = sections.value.findIndex(section => section.fields.some(([name]) => name === field))
  if (sectionIndex >= 0) activeSectionIndex.value = sectionIndex
  await nextTick()
  document.getElementById(`${readyTemplate.value?.code}-${path}`)?.focus()
}

function warnBeforeUnload(event: BeforeUnloadEvent) {
  if (!isDirty.value) return
  event.preventDefault()
  event.returnValue = ''
}

watch(isDirty, dirty => {
  if (typeof window === 'undefined') return
  if (dirty) window.addEventListener('beforeunload', warnBeforeUnload)
  else window.removeEventListener('beforeunload', warnBeforeUnload)
})
onMounted(() => { if (isDirty.value) window.addEventListener('beforeunload', warnBeforeUnload) })
onUnmounted(() => { window.removeEventListener('beforeunload', warnBeforeUnload) })
</script>

<template>
  <section v-if="loading" class="clinical-form-state" role="status" aria-live="polite" aria-busy="true">
    <span class="loading-indicator" aria-hidden="true"></span>
    <h2>Memuat formulir…</h2>
    <p>Konten formulir sedang disiapkan.</p>
  </section>

  <section v-else-if="error" class="clinical-form-state clinical-form-error" role="alert">
    <h2>Formulir tidak dapat dimuat</h2>
    <p>{{ error }}</p>
    <button type="button" class="state-action" @click="emit('retry')">Coba lagi</button>
  </section>

  <section v-else-if="!readyTemplate" class="clinical-form-state" role="status" aria-live="polite">
    <h2>Formulir klinis belum tersedia</h2>
    <p>Template menunggu persetujuan dan verifikasi sumber. Formulir ini belum bisa digunakan.</p>
  </section>

  <section v-else class="clinical-form-renderer" :aria-labelledby="`${readyTemplate.code}-title`">
    <header class="form-heading">
      <div>
        <p class="form-code">{{ readyTemplate.code }} · {{ readyTemplate.version }}</p>
        <h2 :id="`${readyTemplate.code}-title`">{{ readyTemplate.name }}</h2>
      </div>
      <span v-if="previewMode" class="approval-state draft-state">DRAFT · BELUM DISETUJUI</span>
      <span v-else class="approval-state">Template disetujui</span>
    </header>

    <div v-if="previewMode" class="preview-notice" role="note">
      <strong>Preview lokal saja.</strong> Gunakan data sintetis. Jangan masukkan data pasien atau informasi klinis nyata. Nilai hanya berada di memori halaman dan tidak disimpan.
    </div>
    <div v-if="readOnly" class="readonly-notice" role="status">Dokumen hanya dapat dibaca.</div>
    <div v-else-if="isDirty" class="unsaved-notice" role="status" aria-live="polite">Perubahan belum disimpan. Jika meninggalkan halaman, perubahan dapat hilang.</div>

    <div class="progress-heading">
      <span id="form-progress-label">Kemajuan pengisian</span>
      <span>{{ progress.completed }} dari {{ progress.total }} field · {{ progress.percent }}%</span>
    </div>
    <progress :value="progress.percent" max="100" aria-labelledby="form-progress-label">{{ progress.percent }}%</progress>

    <FormValidationSummary :errors="errors" :labels="fieldLabels" :id-prefix="`${readyTemplate.code}-`" @navigate="focusField" />

    <div v-if="sections.length > 1" class="section-navigation-wrap">
      <p class="section-navigation-label" :id="`${readyTemplate.code}-sections-label`">Bagian formulir</p>
      <div class="section-navigation" role="tablist" :aria-labelledby="`${readyTemplate.code}-sections-label`" aria-orientation="horizontal">
        <button
          v-for="(section, index) in sections"
          :id="`${readyTemplate.code}-tab-${index}`"
          :key="section.name"
          type="button"
          role="tab"
          :aria-selected="activeSectionIndex === index"
          :aria-controls="`${readyTemplate.code}-panel-${index}`"
          :tabindex="activeSectionIndex === index ? 0 : -1"
          @click="activeSectionIndex = index"
          @keydown="onSectionKeydown($event, index)"
        >
          {{ section.name }}
          <span class="section-count">{{ section.fields.length }}</span>
        </button>
      </div>
    </div>

    <fieldset
      v-for="(section, index) in sections"
      v-show="activeSectionIndex === index"
      :id="`${readyTemplate.code}-panel-${index}`"
      :key="section.name"
      class="form-section"
      role="tabpanel"
      :aria-labelledby="`${readyTemplate.code}-tab-${index}`"
      :tabindex="0"
    >
      <legend>{{ section.name }}</legend>
      <ClinicalFormField
        v-for="[name, field] in section.fields"
        :key="name"
        :name="`${readyTemplate.code}-${name}`"
        :error-path="name"
        :field="field"
        :model-value="modelValue[name]"
        :errors="errors[name]"
        :all-errors="errors"
        :read-only="readOnly"
        @update:model-value="updateField(name, $event)"
      />
    </fieldset>
  </section>
</template>

<style scoped>
.clinical-form-renderer, .clinical-form-state { display: grid; gap: 1rem; min-width: 0; }
.clinical-form-renderer { width: min(100%, 68rem); margin-inline: auto; }
.form-heading { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .8rem; }
.form-code { margin: 0; color: #53647a; font-size: .85rem; }
h2 { margin: .2rem 0 0; font-size: 1.35rem; }
.approval-state { padding: .3rem .6rem; border-radius: 99px; background: #e8f5ee; color: #14532d; font-size: .85rem; }
.draft-state { background: #fff2d9; color: #744210; }
.preview-notice { padding: .8rem .95rem; border: 1px solid #f0d391; border-radius: .6rem; background: #fff9e9; color: #624617; line-height: 1.55; }
.readonly-notice, .unsaved-notice { padding: .75rem .9rem; border-radius: .55rem; }
.readonly-notice { background: #eef3f8; color: #25364a; }
.unsaved-notice { background: #fff8e6; color: #713f12; }
.progress-heading { display: flex; flex-wrap: wrap; justify-content: space-between; gap: .5rem; font-size: .9rem; }
progress { display: block; width: 100%; height: .75rem; accent-color: #176b87; }
.section-navigation-wrap { min-width: 0; }
.section-navigation-label { margin: 0 0 .45rem; font-weight: 650; }
.section-navigation { display: flex; gap: .4rem; overflow-x: auto; padding: .2rem .15rem .6rem; }
.section-navigation button { flex: 0 0 auto; min-height: 2.75rem; padding: .5rem .8rem; border: 1px solid #cbd5e1; border-radius: .6rem; background: #fff; color: #172033; font: inherit; }
.section-navigation button[aria-selected="true"] { border-color: #176b87; background: #e8f4f7; color: #0b4255; font-weight: 700; }
.section-count { display: inline-grid; min-width: 1.35rem; min-height: 1.35rem; margin-left: .3rem; place-items: center; border-radius: 50%; background: #e5e7eb; font-size: .75rem; }
.form-section { min-width: 0; margin: 0; padding: clamp(.85rem, 3vw, 1.25rem); display: grid; gap: 1.15rem; border: 1px solid #dbe3ee; border-radius: .8rem; }
.form-section legend { padding: 0 .35rem; font-weight: 700; }
.clinical-form-state { padding: clamp(1rem, 4vw, 1.5rem); border: 1px solid #dbe3ee; border-radius: .8rem; background: #f8fafc; }
.clinical-form-state h2 { margin: 0; }
.clinical-form-state p { margin: 0; color: #53647a; }
.clinical-form-error { border-color: #fecaca; background: #fff7f7; color: #7f1d1d; }
.state-action { justify-self: start; min-height: 2.6rem; padding: .45rem .8rem; border: 1px solid #7f1d1d; border-radius: .5rem; background: white; color: inherit; font: inherit; }
.loading-indicator { width: 1.4rem; height: 1.4rem; border: .2rem solid #cbd5e1; border-top-color: #176b87; border-radius: 50%; animation: clinical-spin .8s linear infinite; }
@keyframes clinical-spin { to { transform: rotate(360deg); } }
@media (prefers-reduced-motion: reduce) { .loading-indicator { animation-duration: 2.4s; } }
@media (max-width: 480px) {
  .form-heading { align-items: flex-start; }
  .approval-state { font-size: .78rem; }
  .section-navigation { margin-inline: -.2rem; }
}
</style>
