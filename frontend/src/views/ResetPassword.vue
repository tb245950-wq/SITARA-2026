<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { api, ApiError, useAuth } from '../auth'
import AuthLayout from '../components/AuthLayout.vue'
import AppButton from '../components/AppButton.vue'
import FormField from '../components/FormField.vue'
import StateMessage from '../components/StateMessage.vue'
const route = useRoute(), auth = useAuth()
const link = new URLSearchParams(route.hash.slice(1))
const token = ref(link.get('token') ?? ''), email = ref(link.get('email') ?? '')
const password = ref(''), confirmation = ref(''), loading = ref(false), error = ref(''), complete = ref(false)
// Fragment is not sent to HTTP logs; retain the reset credential only in memory.
onMounted(() => { window.history.replaceState(window.history.state, '', window.location.pathname) })
async function submit() {
  if (password.value !== confirmation.value) { error.value = 'Konfirmasi kata sandi tidak sama.'; return }
  loading.value = true; error.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    await api('/api/auth/reset-password', 'POST', { email: email.value, token: token.value, password: password.value, password_confirmation: confirmation.value })
    auth.user = null; auth.restored = true; complete.value = true; token.value = ''; email.value = ''
  } catch (e) {
    error.value = e instanceof ApiError && e.status === 429 ? 'Terlalu banyak percobaan. Tunggu satu menit.' : e instanceof ApiError && e.status === 422 ? 'Tautan tidak valid, sudah dipakai, atau kedaluwarsa. Minta tautan baru.' : 'Kata sandi belum berhasil diperbarui. Silakan coba kembali.'
  } finally { loading.value = false; password.value = ''; confirmation.value = '' }
}
</script>
<template>
  <AuthLayout heading-id="reset-heading">
    <header class="auth-heading"><h1 id="reset-heading">Atur Ulang Kata Sandi</h1><p>Gunakan kata sandi baru minimal 12 karakter.</p></header>
    <StateMessage v-if="complete">Kata sandi berhasil diperbarui. Silakan masuk kembali.</StateMessage>
    <StateMessage v-else-if="!token || !email" kind="error">Tautan reset tidak lengkap. Silakan minta tautan baru.</StateMessage>
    <form v-else @submit.prevent="submit" :aria-busy="loading">
      <FormField id="new-password" label="Kata sandi baru" icon="/assets/jmc/login-imgLock.svg"><input id="new-password" v-model="password" type="password" autocomplete="new-password" minlength="12" maxlength="128" required :disabled="loading"></FormField>
      <FormField id="confirm-password" label="Konfirmasi kata sandi" icon="/assets/jmc/login-imgLock.svg"><input id="confirm-password" v-model="confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="128" required :disabled="loading"></FormField>
      <StateMessage v-if="error" kind="error">{{ error }}</StateMessage>
      <AppButton type="submit" :disabled="loading">{{ loading ? 'Memperbarui…' : 'Simpan kata sandi' }}</AppButton>
    </form>
    <p class="auth-back"><RouterLink :to="complete ? '/login' : '/forgot-password'">{{ complete ? 'Masuk sekarang' : 'Minta tautan baru' }}</RouterLink></p>
  </AuthLayout>
</template>
