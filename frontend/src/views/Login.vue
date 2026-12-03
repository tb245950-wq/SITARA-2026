<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ApiError, useAuth } from '../auth'
import { safeRedirect, sessionHome } from '../router'
import AuthLayout from '../components/AuthLayout.vue'
import FormField from '../components/FormField.vue'
import AppButton from '../components/AppButton.vue'
import StateMessage from '../components/StateMessage.vue'
const auth = useAuth(), route = useRoute(), router = useRouter()
const email = ref(''), password = ref('')
const showPassword = ref(false)
const showWorkspaceChoice = import.meta.env.VITE_SITARA_HIDE_LOGIN_WORKSPACE !== 'true'
type Workspace = 'admin' | 'tka' | 'psychologist'
const workspaceChoice = ref<Workspace | ''>('')
const accountPrefix = import.meta.env.VITE_SITARA_STAGING_LOGIN_ACCOUNTS === 'true'
  ? 'stg03.'
  : import.meta.env.DEV ? '' : null
const accountNames: Record<Workspace, string> = {
  admin: 'admin',
  tka: 'terapis',
  psychologist: 'psikolog',
}

function selectWorkspace(workspace: Workspace) {
  if (accountPrefix === null) {
    workspaceChoice.value = workspaceChoice.value === workspace ? '' : workspace
    return
  }
  const accountEmail = `${accountPrefix}${accountNames[workspace]}@sitara.test`
  if (email.value !== accountEmail) {
    password.value = ''
    showPassword.value = false
  }
  email.value = accountEmail
  workspaceChoice.value = workspace
}
const connectionError = ref('')
const roleChoices = [
  { id: 'admin', label: 'Admin Klinik' },
  { id: 'tka', label: 'Terapis' },
  { id: 'psychologist', label: 'Psikolog' },
] as const
const isExpired = computed(() => Boolean(route.query.expired))
const isDenied = computed(() => Boolean(route.query.denied))
async function submit(event: SubmitEvent) {
  connectionError.value = ''
  try {
    const fields = new FormData(event.currentTarget as HTMLFormElement)
    await auth.login(String(fields.get('username') ?? ''), String(fields.get('password') ?? ''))
    const actualWorkspace = auth.user?.demo_workspace
    if (showWorkspaceChoice && workspaceChoice.value && actualWorkspace && workspaceChoice.value !== actualWorkspace) {
      await auth.logout()
      connectionError.value = 'Akun ini tidak memiliki akses ke area kerja yang dipilih.'
      return
    }
    await router.replace(route.query.redirect && route.query.redirect !== '/' ? safeRedirect(route.query.redirect) : sessionHome())
  } catch (cause) {
    if (!(cause instanceof ApiError)) connectionError.value = 'SITARA belum dapat dihubungi. Periksa koneksi, lalu coba lagi.'
  } finally { password.value = ''; showPassword.value = false }
}
</script>
<template>
  <AuthLayout>
  <header class="auth-heading"><span class="login-kicker">JOGJA MEDICAL CENTER</span><h1 id="login-heading">{{ auth.loading ? 'Sedang masuk' : isDenied ? 'Akses ditolak' : isExpired ? 'Sesi Anda berakhir' : 'Selamat Datang' }}</h1>
  <p>{{ auth.loading ? 'Memeriksa kredensial dan menyiapkan area kerja Anda.' : 'Masuk ke portal staf Jogja Medical Center.' }}</p></header>
  <StateMessage v-if="route.query.unavailable" kind="error">Sesi belum dapat diperiksa. Silakan coba masuk kembali.</StateMessage>
  <StateMessage v-else-if="isExpired" kind="info">Sesi Anda telah berakhir. Masuk kembali untuk melanjutkan.</StateMessage>
  <StateMessage v-else-if="isDenied" kind="error">Akun Anda tidak diizinkan membuka halaman tersebut. Masuk dengan akun yang sesuai atau hubungi administrator.</StateMessage>
  <StateMessage v-if="connectionError" kind="error">{{ connectionError }}</StateMessage>
  <form @submit.prevent="submit" :aria-busy="auth.loading">
    <fieldset v-if="showWorkspaceChoice" class="workspace-choice" :disabled="auth.loading"><legend>Area kerja <span>(opsional)</span></legend><div class="workspace-choice-options"><button v-for="choice in roleChoices" :key="choice.id" type="button" :aria-pressed="workspaceChoice === choice.id" :class="{ selected: workspaceChoice === choice.id }" @click="selectWorkspace(choice.id)">{{ choice.label }}</button></div><small>{{ accountPrefix === null ? 'Akses akhir tetap ditentukan oleh akun dan izin server.' : 'Pilih akun uji untuk mengisi email. Gunakan pengelola kata sandi atau isi kata sandi akun.' }}</small></fieldset>
    <FormField id="email" label="Email" icon="/assets/jmc/login-imgMail.svg">
      <input id="email" name="username" v-model="email" @input="workspaceChoice = ''" type="email" autocomplete="username" placeholder="nama@admin.jmc.id" maxlength="254" required :disabled="auth.loading" :aria-describedby="auth.error ? 'login-error' : undefined">
    </FormField>
    <div class="password-group">
      <FormField id="password" label="Kata Sandi" icon="/assets/jmc/login-imgLock.svg">
        <input id="password" name="password" v-model="password" :type="showPassword ? 'text' : 'password'" autocomplete="current-password" placeholder="Masukkan kata sandi" maxlength="1024" required :disabled="auth.loading" :aria-describedby="auth.error ? 'login-error' : undefined">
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

<style scoped>
.login-kicker{display:block;margin-bottom:8px;color:#337394;font-size:9px;font-weight:750;letter-spacing:.12em}.workspace-choice{display:grid;gap:8px;min-width:0;margin:0;padding:0;border:0}.workspace-choice legend{margin-bottom:1px;color:#526478;font-size:11px;font-weight:700}.workspace-choice legend span{color:#526577;font-weight:400}.workspace-choice-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.workspace-choice-options button{min-height:34px;padding:6px 5px;border:1px solid #dce4eb;border-radius:7px;background:#fff;color:#53677a;font-size:10px;font-weight:650}.workspace-choice-options button:hover{border-color:#69a8c4}.workspace-choice-options button.selected{border-color:#075b7e;background:#075b7e;color:white}.workspace-choice small{color:#526577;font-size:9px;line-height:1.4}.auth-card form{gap:14px}
</style>
