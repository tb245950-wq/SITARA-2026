<script setup lang="ts">
withDefaults(defineProps<{ kind?: 'error' | 'loading' | 'empty' | 'info' | 'success' }>(), { kind: 'empty' })
</script>
<template><p class="state-message" :class="kind" :role="kind === 'error' ? 'alert' : 'status'"><slot /></p></template>
