<script setup lang="ts">
import type { ClinicalFieldSchema } from '../clinicalForms/schema'

defineOptions({ name: 'ClinicalFormField' })

const props = withDefaults(defineProps<{
  name: string
  errorPath?: string
  field: ClinicalFieldSchema
  modelValue: unknown
  errors?: string[]
  allErrors?: Record<string, string[]>
  compact?: boolean
  readOnly?: boolean
}>(), { errorPath: '', errors: () => [], allErrors: () => ({}), compact: false, readOnly: false })

const emit = defineEmits<{ 'update:modelValue': [value: unknown] }>()

function update(event: Event) {
  if (props.readOnly) return
  const target = event.target
  if (target instanceof HTMLInputElement && target.type === 'number') {
    emit('update:modelValue', target.value === '' ? null : Number(target.value))
  } else if (target instanceof HTMLInputElement && target.type === 'checkbox') {
    emit('update:modelValue', target.checked)
  } else if (target instanceof HTMLInputElement || target instanceof HTMLTextAreaElement || target instanceof HTMLSelectElement) {
    emit('update:modelValue', target.value)
  }
}

function checked(option: string) {
  return Array.isArray(props.modelValue) && props.modelValue.includes(option)
}

function updateChoice(option: string, enabled: boolean) {
  if (props.readOnly) return
  const current = Array.isArray(props.modelValue) ? props.modelValue.filter((item): item is string => typeof item === 'string') : []
  emit('update:modelValue', enabled ? [...new Set([...current, option])] : current.filter(item => item !== option))
}

function rows(): Array<Record<string, unknown>> {
  return Array.isArray(props.modelValue) ? props.modelValue.filter((row): row is Record<string, unknown> => !!row && typeof row === 'object' && !Array.isArray(row)) : []
}

function emptyRow() {
  return Object.fromEntries(Object.entries(props.field.items ?? {}).map(([key, field]) => [
    key,
    field.type === 'boolean' ? false : field.type === 'checkbox' ? [] : field.type === 'repeatable_group' || field.type === 'structured_table' ? [] : null,
  ]))
}

function addRow() {
  if (props.readOnly) return
  emit('update:modelValue', [...rows(), emptyRow()])
}

function removeRow(index: number) {
  if (props.readOnly) return
  emit('update:modelValue', rows().filter((_, rowIndex) => rowIndex !== index))
}

function updateRow(index: number, key: string, value: unknown) {
  if (props.readOnly) return
  const next = rows().map(row => ({ ...row }))
  if (next[index]) next[index][key] = value
  emit('update:modelValue', next)
}
</script>

<template>
  <fieldset v-if="field.type === 'repeatable_group' || field.type === 'structured_table'" class="clinical-field group-field" :class="{ compact }">
    <legend :id="`${name}-label`">{{ field.label }}<span v-if="field.required" aria-hidden="true"> *</span></legend>
    <template v-if="field.type === 'repeatable_group'">
      <div v-for="(row, index) in rows()" :key="index" class="repeatable-row">
        <ClinicalFormField
          v-for="(child, key) in field.items"
          :key="key"
          :name="`${name}.${index}.${key}`"
          :error-path="`${errorPath}.${index}.${key}`"
          :field="child"
          :model-value="row[key]"
          :errors="allErrors[`${errorPath}.${index}.${key}`]"
          :all-errors="allErrors"
          :read-only="readOnly"
          :compact="true"
          @update:model-value="updateRow(index, key, $event)"
        />
        <button type="button" class="remove-row" :disabled="readOnly" :aria-label="`Hapus ${field.label} ${index + 1}`" @click="removeRow(index)">Hapus baris</button>
      </div>
      <button type="button" class="add-row" :disabled="readOnly" @click="addRow">Tambah baris</button>
    </template>
    <template v-else>
      <div class="table-wrap">
        <table>
          <thead><tr><th v-for="(child, key) in field.items" :key="key" scope="col">{{ child.label }}</th><th scope="col"><span class="sr-only">Aksi</span></th></tr></thead>
          <tbody>
            <tr v-for="(row, index) in rows()" :key="index">
              <td v-for="(child, key) in field.items" :key="key">
                <ClinicalFormField :name="`${name}.${index}.${key}`" :error-path="`${errorPath}.${index}.${key}`" :field="child" :model-value="row[key]" :errors="allErrors[`${errorPath}.${index}.${key}`]" :all-errors="allErrors" :read-only="readOnly" :compact="true" @update:model-value="updateRow(index, key, $event)" />
              </td>
              <td><button type="button" class="remove-row" :disabled="readOnly" :aria-label="`Hapus ${field.label} ${index + 1}`" @click="removeRow(index)">Hapus</button></td>
            </tr>
          </tbody>
        </table>
      </div>
      <button type="button" class="add-row" :disabled="readOnly" @click="addRow">Tambah baris</button>
    </template>
    <ul v-if="errors.length" class="field-errors" :id="`${name}-errors`" role="alert"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
  </fieldset>
  <div v-else-if="field.type === 'radio' || field.type === 'checkbox'" class="clinical-field choice-field" :class="{ compact }" role="group" :aria-labelledby="`${name}-label`" :aria-describedby="errors.length ? `${name}-errors` : undefined">
    <span :id="`${name}-label`" class="field-label">{{ field.label }}<span v-if="field.required" aria-hidden="true"> *</span></span>
    <div class="choice-list">
      <label v-for="option in field.options" :key="option"><input :type="field.type" :name="field.type === 'radio' ? name : `${name}-${option}`" :value="option" :checked="field.type === 'radio' ? modelValue === option : checked(option)" :disabled="readOnly" :aria-invalid="errors.length > 0" @change="field.type === 'radio' ? update($event) : updateChoice(option, ($event.target as HTMLInputElement).checked)"> {{ option }}</label>
    </div>
    <ul v-if="errors.length" class="field-errors" :id="`${name}-errors`" role="alert"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
  </div>
  <div v-else-if="field.type === 'boolean'" class="clinical-field" :class="{ compact }">
    <label class="boolean-control" :for="name"><input :id="name" type="checkbox" :checked="modelValue === true" :disabled="readOnly" :aria-invalid="errors.length > 0" :aria-describedby="errors.length ? `${name}-errors` : undefined" @change="update"> {{ field.label }}<span v-if="field.required" aria-hidden="true"> *</span></label>
    <ul v-if="errors.length" class="field-errors" :id="`${name}-errors`" role="alert"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
  </div>
  <div v-else class="clinical-field" :class="{ compact }">
    <label class="field-label" :for="name">{{ field.label }}<span v-if="field.required" aria-hidden="true"> *</span></label>
    <textarea v-if="field.type === 'textarea' || field.type === 'clinical_notes'" :id="name" :value="modelValue as string ?? ''" :required="field.required" :maxlength="field.max_length" :readonly="readOnly" :aria-invalid="errors.length > 0" :aria-describedby="errors.length ? `${name}-errors` : undefined" @input="update" />
    <input v-else-if="field.type === 'text' || field.type === 'date' || field.type === 'number'" :id="name" :type="field.type" :value="modelValue as string | number ?? ''" :required="field.required" :min="field.min" :max="field.max" :maxlength="field.max_length" :readonly="readOnly" :aria-invalid="errors.length > 0" :aria-describedby="errors.length ? `${name}-errors` : undefined" @input="update">
    <select v-else-if="field.type === 'select'" :id="name" :value="modelValue as string ?? ''" :required="field.required" :disabled="readOnly" :aria-invalid="errors.length > 0" :aria-describedby="errors.length ? `${name}-errors` : undefined" @change="update">
      <option value="" disabled>Pilih…</option><option v-for="option in field.options" :key="option" :value="option">{{ option }}</option>
    </select>
    <ul v-if="errors.length" class="field-errors" :id="`${name}-errors`" role="alert"><li v-for="error in errors" :key="error">{{ error }}</li></ul>
  </div>
</template>

<style scoped>
.clinical-field { min-width: 0; margin: 0; padding: 0; border: 0; display: grid; gap: .4rem; }
.clinical-field legend, .field-label { margin-bottom: .15rem; font-weight: 600; }
.clinical-field input:not([type=checkbox]):not([type=radio]), .clinical-field textarea, .clinical-field select { width: 100%; min-height: 2.7rem; padding: .55rem .7rem; border: 1px solid #cbd5e1; border-radius: .5rem; background: white; color: #172033; font: inherit; }
.clinical-field textarea { min-height: 7rem; resize: vertical; }
.choice-list { display: flex; flex-wrap: wrap; gap: .8rem 1rem; }
.choice-list label, .boolean-control { display: inline-flex; gap: .45rem; align-items: center; }
.repeatable-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: .85rem; padding: .9rem; border: 1px solid #dbe3ee; border-radius: .6rem; }
.table-wrap { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; }
th, td { padding: .55rem; border-bottom: 1px solid #dbe3ee; text-align: left; vertical-align: top; }
.add-row, .remove-row { min-height: 2.4rem; padding: .4rem .7rem; border: 1px solid #64748b; border-radius: .45rem; background: white; color: #172033; font: inherit; cursor: pointer; }
.add-row:disabled, .remove-row:disabled { cursor: not-allowed; opacity: .6; }
.field-errors { margin: 0; padding-left: 1.2rem; color: #a11b1b; }
.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0; }
</style>
