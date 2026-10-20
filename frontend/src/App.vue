<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { fetchHealth } from './health'

const state = ref('Memeriksa koneksi…')
onMounted(async () => {
  try {
    const health = await fetchHealth()
    state.value = health.status === 'ok' ? 'Foundation siap' : 'Layanan pendukung belum siap'
  } catch {
    state.value = 'Foundation belum dapat dihubungi'
  }
})
</script>

<template>
  <main>
    <h1>SITARA</h1>
    <p>Independent development foundation</p>
    <p role="status">{{ state }}</p>
  </main>
</template>
