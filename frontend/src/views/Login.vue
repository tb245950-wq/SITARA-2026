<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuth } from '../auth'
import { safeRedirect, sessionHome } from '../router'
import AuthLayout from '../components/AuthLayout.vue'
import FormField from '../components/FormField.vue'
import AppButton from '../components/AppButton.vue'
import StateMessage from '../components/StateMessage.vue'
const auth = useAuth(), route = useRoute(), router = useRouter()
const email = ref(''), password = ref('')
const showPassword = ref(false)
async function submit() {
  try { await auth.login(email.value, password.value); await router.replace(route.query.redirect && route.query.redirect !== '/' ? safeRedirect(route.query.redirect) : sessionHome()) }
  catch { /* Store provides a generic accessible error. */ }
  finally { password.value = ''; showPassword.value = false }
}
</script>
<template>
  <AuthLayout>
  <header class="auth-heading"><h1 id="login-heading">Selamat Datang</h1>
  <p>Login untuk masuk ke dalam sistem Jogja Medical Center.</p></header>
  <StateMessage v-if="route.query.unavailable" kind="error">Sesi belum dapat diperiksa. Silakan coba masuk kembali.</StateMessage>
  <form @submit.prevent="submit" :aria-busy="auth.loading">
    <FormField id="email" label="Email" icon="/assets/jmc/login-imgMail.svg">
      <input id="email" v-model="email" type="email" autocomplete="username" placeholder="nama@admin.jmc.id" maxlength="254" required :disabled="auth.loading" :aria-describedby="auth.error ? 'login-error' : undefined">
    </FormField>
    <div class="password-group">
      <FormField id="password" label="Kata Sandi" icon="/assets/jmc/login-imgLock.svg">
        <input id="password" v-model="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="Masukkan kata sandi" maxlength="1024" required :disabled="auth.loading" :aria-describedby="auth.error ? 'login-error' : undefined">
        <button type="button" class="password-toggle" :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :aria-pressed="showPassword" :disabled="auth.loading" @click="showPassword = !showPassword"><img src="/assets/jmc/login-imgEye.svg" alt=""></button>
      </FormField>
      <RouterLink to="/forgot-password" class="text-action forgot">Lupa kata sandi?</RouterLink>
    </div>
    <StateMessage v-if="auth.error" id="login-error" kind="error">{{ auth.error }}</StateMessage>
    <AppButton type="submit" :disabled="auth.loading">{{ auth.loading ? 'Memproses…' : 'Masuk' }}</AppButton>
  </form>
  <p class="support-note">Butuh bantuan? <RouterLink to="/support">Hubungi dukungan</RouterLink></p>
  </AuthLayout>
</template>
