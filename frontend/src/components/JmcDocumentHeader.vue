<script setup lang="ts">
defineProps<{ title: string; reference?: string }>()
</script>

<template>
  <header class="jmc-document-header">
    <img src="/assets/jmc/admin-imgLogoJmcTransparant1.png" alt="Jogja Medical Center" width="150" height="68">
    <div class="jmc-document-heading">
      <p>JOGJA MEDICAL CENTER</p>
      <h1>{{ title }}</h1>
      <span v-if="reference">No. RM: {{ reference }}</span>
    </div>
  </header>
</template>

<style scoped>
.jmc-document-header { display: flex; align-items: center; gap: 22px; padding: 0 0 18px; border-bottom: 2px solid #33483a; }
.jmc-document-header img { width: 150px; height: auto; object-fit: contain; }
.jmc-document-heading p { margin: 0 0 5px; color: #48614e; font-size: 11px; font-weight: 800; letter-spacing: .12em; }
.jmc-document-heading h1 { margin: 0; color: #1f3025; font-size: 21px; }
.jmc-document-heading span { display: inline-block; margin-top: 7px; color: #607367; font-size: 13px; font-weight: 650; }
@media print { .jmc-document-header { margin-bottom: 22px; } }
</style>
