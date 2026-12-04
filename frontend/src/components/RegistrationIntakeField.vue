<script setup lang="ts">
import { nextTick, ref } from 'vue'

type Field = {
  key: string
  required: boolean
  max_length: number
  options?: string[]
}

const props = defineProps<{ field: Field; label: string; prefix: 'edit' | 'intake'; choices?: string[] }>()
const answer = defineModel<string | null>()
const other = defineModel<boolean>('other', { default: false })
const otherInput = ref<HTMLInputElement | null>(null)
const otherChoice = '__other__'

function choiceLabel(value: string) {
  if (props.field.key !== 'sex' && props.field.key !== 'child_sex') return value
  return value === 'L' ? 'Laki-laki' : value === 'P' ? 'Perempuan' : value
}

function changeChoice(event: Event) {
  const value = (event.target as HTMLSelectElement).value
  const isOther = value === otherChoice && !props.field.options
  other.value = isOther
  answer.value = isOther ? '' : value || null
  if (isOther) void nextTick(() => requestAnimationFrame(() => otherInput.value?.focus()))
}
</script>

<template>
  <div class="intake-field">
    <label :for="prefix + '-' + field.key">{{ label }}</label>
    <template v-if="choices">
      <select
        :id="prefix + '-' + field.key"
        :value="other ? otherChoice : answer ?? ''"
        :required="field.required"
        @change="changeChoice"
      >
        <option v-if="!field.required" value="">Belum diisi</option>
        <option v-else value="" disabled>Pilih satu</option>
        <option v-if="field.options && answer && !field.options.includes(answer)" :value="answer" disabled>
          {{ answer }}
        </option>
        <option v-for="option in choices" :key="option" :value="option">
          {{ choiceLabel(option) }}
        </option>
        <option v-if="!field.options" :value="otherChoice">Lainnya</option>
      </select>
      <label v-if="other" :for="prefix + '-other-' + field.key">
        {{ field.key === 'child_nationality' ? 'Nama negara' : 'Isian lainnya' }}
      </label>
      <input
        v-if="other"
        ref="otherInput"
        :id="prefix + '-other-' + field.key"
        v-model="answer"
        type="text"
        :maxlength="field.max_length"
        required
      />
    </template>
    <textarea
      v-else-if="field.key.includes('address')"
      :id="prefix + '-' + field.key"
      v-model="answer"
      :maxlength="field.max_length"
      :required="field.required"
      rows="2"
    />
    <input
      v-else
      :id="prefix + '-' + field.key"
      v-model="answer"
      type="text"
      :maxlength="field.max_length"
      :required="field.required"
      :aria-describedby="field.key === 'child_full_name' ? prefix + '-name-note' : undefined"
    />
    <small v-if="field.key === 'child_full_name'" :id="prefix + '-name-note'" class="intake-note">
      Gunakan huruf kapital untuk nama lengkap.
    </small>
  </div>
</template>

<style scoped>
.intake-field {
  display: grid;
  min-width: 0;
  gap: 7px;
}
.intake-field label {
  color: #35483c;
  font-size: 0.86rem;
  font-weight: 600;
}
.intake-note {
  color: #8b3038;
  font-size: 0.8rem;
  line-height: 1.45;
}
.intake-field :is(input, select, textarea) {
  box-sizing: border-box;
  width: 100%;
  min-width: 0;
  min-height: 44px;
  padding: 10px 12px;
  border: 1px solid #ccd9cf;
  border-radius: 9px;
  background: #fff;
  color: #304239;
  font: inherit;
}
.intake-field :is(input, select, textarea):focus-visible {
  outline: 2px solid #085e86;
  outline-offset: 2px;
}
</style>
