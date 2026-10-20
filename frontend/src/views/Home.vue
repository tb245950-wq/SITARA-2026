<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useAuth } from '../auth'
const auth = useAuth(), router = useRouter()
const development = import.meta.env.DEV
async function logout() {
  try { await auth.logout(); await router.replace('/login') } catch { /* Store exposes retry error. */ }
}
</script>
<template>
  <main class="foundation-home">
  <h1>SITARA</h1>
  <p>Independent development foundation</p>
  <p>Sesi aktif: {{ auth.user?.email }}</p>
  <p v-if="auth.error" role="alert">{{ auth.error }}</p>
  <button @click="logout" :disabled="auth.loading">{{ auth.loading ? 'Memproses…' : 'Keluar' }}</button>
  <p v-if="development"><RouterLink to="/preview/admin">Buka preview desain · data sintetis</RouterLink></p>
  </main>
</template>
