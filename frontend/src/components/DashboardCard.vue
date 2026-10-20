<script setup lang="ts">
defineProps<{ title: string; description?: string }>()
</script>
<template><section class="dashboard-card"><header class="card-heading"><h2>{{ title }}</h2><p v-if="description" class="muted">{{ description }}</p></header><slot /></section></template>
