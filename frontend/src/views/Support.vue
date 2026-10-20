<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { api, ApiError, useAuth } from '../auth'
import StateMessage from '../components/StateMessage.vue'
import AppButton from '../components/AppButton.vue'
interface Message { sender: 'staff' | 'admin'; text: string; time: string }
interface Thread { id: string; messages: Message[] }
const auth = useAuth(), admin = computed(() => auth.user?.demo_workspace === 'admin')
const online = ref<boolean | null>(null), loading = ref(true), sending = ref(false), error = ref(''), text = ref('')
const messages = ref<Message[]>([]), threads = ref<Thread[]>([]), selected = ref('')
const currentMessages = computed(() => admin.value ? threads.value.find(thread => thread.id === selected.value)?.messages ?? [] : messages.value)
let timer: ReturnType<typeof setInterval> | undefined, polling = false, disposed = false
async function refresh() {
  if (polling || disposed) return
  polling = true
  try {
    if (admin.value) {
      const [result, presence] = await Promise.all([api('/api/support/inbox'), api('/api/support/status')])
      if (disposed) return
      threads.value = result.threads
      if (!threads.value.some(thread => thread.id === selected.value)) selected.value = threads.value[0]?.id ?? ''
      online.value = presence.online
    } else {
      const result = await api('/api/support/conversation')
      if (disposed) return
      online.value = result.online; messages.value = result.messages
    }
    error.value = ''
  } catch { if (!disposed) { online.value = null; error.value = 'Status dukungan belum dapat diperiksa. Coba kembali.' } }
  finally { if (!disposed) loading.value = false; polling = false }
}
async function send() {
  if (!text.value.trim() || sending.value) return
  sending.value = true; error.value = ''
  try {
    await api('/sanctum/csrf-cookie')
    await api(admin.value ? `/api/support/inbox/${selected.value}/reply` : '/api/support/messages', 'POST', { message: text.value.trim() })
    text.value = ''; await refresh()
  } catch (e) {
    if (e instanceof ApiError && e.status === 409) { online.value = false; error.value = '' }
    else error.value = e instanceof ApiError && e.status === 429 ? 'Terlalu banyak pesan. Tunggu satu menit.' : 'Pesan belum terkirim. Silakan coba lagi.'
  } finally { sending.value = false }
}
onMounted(() => { void refresh(); timer = setInterval(refresh, 5000) })
onBeforeUnmount(() => { disposed = true; if (timer) clearInterval(timer) })
</script>
<template>
  <main class="support-page">
    <header class="page-header"><div><p class="eyebrow">DUKUNGAN STAF · DEMO LOKAL</p><h1>{{ admin ? 'Kotak Masuk Dukungan' : 'Hubungi Dukungan' }}</h1><p class="muted">Bantuan akun dan penggunaan SITARA. Jangan kirim data pasien, kata sandi, atau tautan reset.</p></div><RouterLink :to="auth.user ? '/' : '/login'">{{ auth.user ? 'Kembali ke SITARA' : 'Kembali ke login' }}</RouterLink></header>
    <StateMessage v-if="loading" kind="loading">Memeriksa dukungan…</StateMessage>
    <StateMessage v-else-if="!admin && online === false" kind="error">tidak ada admin yang sedang online</StateMessage>
    <StateMessage v-if="error" kind="error">{{ error }} <button type="button" class="text-action" @click="refresh">Coba lagi</button></StateMessage>
    <p v-if="!loading && !error && online === true" role="status" class="online-status">{{ admin ? 'Anda tersedia untuk dukungan selama tab SITARA aktif.' : 'Admin sedang online. Silakan kirim pesan.' }}</p>
    <StateMessage v-if="!loading && admin && online === false">Status admin belum aktif. Biarkan tab ini terbuka lalu coba lagi.</StateMessage>
    <label v-if="admin && threads.length" class="thread-picker">Percakapan staf <select v-model="selected"><option v-for="(thread, index) in threads" :key="thread.id" :value="thread.id">Percakapan {{ index + 1 }}</option></select></label>
    <section class="support-chat" aria-label="Percakapan dukungan">
      <StateMessage v-if="!loading && !currentMessages.length">{{ admin ? 'Belum ada percakapan staf.' : 'Belum ada pesan.' }}</StateMessage>
      <ol class="chat-messages" aria-live="polite" aria-relevant="additions text"><li v-for="(message, index) in currentMessages" :key="`${message.time}-${index}`" :class="message.sender"><strong>{{ message.sender === 'admin' ? 'Admin' : 'Staf' }}</strong><p>{{ message.text }}</p><time :datetime="message.time">{{ new Date(message.time).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}</time></li></ol>
      <form @submit.prevent="send" :aria-busy="sending" class="chat-form"><label for="support-message">Pesan</label><textarea id="support-message" v-model="text" maxlength="1000" rows="3" required :disabled="sending || (!admin && online !== true) || (admin && !selected)" placeholder="Tuliskan kendala akun atau aplikasi…"></textarea><AppButton type="submit" :disabled="sending || !text.trim() || (!admin && online !== true) || (admin && !selected)">{{ sending ? 'Mengirim…' : 'Kirim pesan' }}</AppButton></form>
    </section>
    <p class="muted">Status online diperbarui berkala dan berakhir setelah 45 detik tanpa aktivitas tab. Percakapan demo disimpan sementara selama satu jam.</p>
  </main>
</template>
