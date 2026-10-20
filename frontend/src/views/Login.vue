<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../auth'
import { safeRedirect } from '../router'
const auth = useAuth(), route = useRoute(), router = useRouter()
const email = ref(''), password = ref('')
async function submit() {
  try { await auth.login(email.value, password.value); await router.replace(safeRedirect(route.query.redirect)) }
  catch { /* Store provides a generic accessible error. */ }
  finally { password.value = '' }
}
</script>
<template>
  <h1>Masuk ke SITARA</h1>
  <p v-if="route.query.unavailable" role="status">Sesi belum dapat diperiksa. Silakan coba masuk kembali.</p>
  <form @submit.prevent="submit" :aria-busy="auth.loading">
    <label for="email">Email</label>
    <input id="email" v-model="email" type="email" autocomplete="username" maxlength="254" required :disabled="auth.loading">
    <label for="password">Kata sandi</label>
    <input id="password" v-model="password" type="password" autocomplete="current-password" maxlength="1024" required :disabled="auth.loading">
    <p v-if="auth.error" role="alert">{{ auth.error }}</p>
    <button :disabled="auth.loading">{{ auth.loading ? 'Memproses…' : 'Masuk' }}</button>
  </form>
</template>
