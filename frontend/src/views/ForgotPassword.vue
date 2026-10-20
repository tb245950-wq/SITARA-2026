<script setup lang="ts">
import { ref } from 'vue'
import { api, ApiError } from '../auth'
import AuthLayout from '../components/AuthLayout.vue'
import FormField from '../components/FormField.vue'
import AppButton from '../components/AppButton.vue'
import StateMessage from '../components/StateMessage.vue'
const email = ref(''), loading = ref(false), error = ref(''), sent = ref(false)
async function submit() {
  loading.value = true; error.value = ''; sent.value = false
  try {
    await api('/sanctum/csrf-cookie')
    await api('/api/auth/forgot-password', 'POST', { email: email.value })
    sent.value = true
  } catch (e) {
    error.value = e instanceof ApiError && e.status === 429 ? 'Terlalu banyak permintaan. Tunggu satu menit.' : 'Permintaan belum berhasil diproses. Silakan coba kembali.'
  } finally { loading.value = false }
}
</script>
<template>
  <AuthLayout heading-id="forgot-heading">
    <header class="auth-heading"><h1 id="forgot-heading">Lupa Kata Sandi</h1><p>Masukkan email staf yang Anda gunakan untuk masuk.</p></header>
    <form @submit.prevent="submit" :aria-busy="loading">
      <FormField id="staff-email" label="Email staf" icon="/assets/jmc/login-imgMail.svg"><input id="staff-email" v-model="email" type="email" autocomplete="username" maxlength="254" required :disabled="loading"></FormField>
      <StateMessage v-if="error" kind="error">{{ error }}</StateMessage>
      <StateMessage v-if="sent">Jika email staf terdaftar, tautan reset telah dikirim. Periksa kotak masuk Anda. Tautan berlaku 15 menit dan hanya dapat dipakai sekali.</StateMessage>
      <AppButton type="submit" :disabled="loading">{{ loading ? 'Mengirim…' : 'Kirim tautan reset' }}</AppButton>
    </form>
    <p class="support-note">Development lokal: email disimpan di kotak masuk simulasi. <RouterLink to="/support">Hubungi dukungan</RouterLink></p>
    <p class="auth-back"><RouterLink to="/login">Kembali ke login</RouterLink></p>
  </AuthLayout>
</template>
