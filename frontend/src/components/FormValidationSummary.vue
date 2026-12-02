<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  errors: Record<string, string[]>
  labels?: Record<string, string>
  idPrefix?: string
}>()
const emit = defineEmits<{ navigate: [field: string] }>()

const items = computed(() => Object.entries(props.errors).flatMap(([field, messages]) =>
  messages.map(message => ({ field, message, label: labelFor(field) })),
))

function labelFor(field: string) {
  const normalized = field.split('.').filter(part => !/^\d+$/.test(part)).join('.')
  return props.labels?.[field] ?? props.labels?.[normalized] ?? props.labels?.[normalized.split('.')[0]] ?? field
}

function fieldHref(field: string) {
  return `#${props.idPrefix ?? ''}${field}`
}
</script>

<template>
  <section v-if="items.length" class="validation-summary" role="alert" aria-labelledby="validation-summary-title">
    <h3 id="validation-summary-title">Periksa kembali formulir</h3>
    <ul>
      <li v-for="(item, index) in items" :key="`${item.field}-${index}`">
        <a :href="fieldHref(item.field)" @click.prevent="emit('navigate', item.field)">{{ item.label }}: {{ item.message }}</a>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.validation-summary { padding: .9rem 1rem; border: 1px solid #b91c1c; border-radius: .65rem; background: #fff7f7; color: #7f1d1d; }
.validation-summary h3 { margin: 0 0 .45rem; font-size: 1rem; }
.validation-summary ul { margin: 0; padding-left: 1.2rem; }
.validation-summary a { color: inherit; text-decoration: underline; }
</style>
