<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppHeader from '../components/AppHeader.vue'
import AppLayout from '../components/AppLayout.vue'
import { api, ApiError } from '../auth'
import type { WorkspaceKey } from '../workspaces'

const props = defineProps<{ workspace: Extract<WorkspaceKey, 'tka' | 'psychologist'> }>()
type Profile = { id: number; name: string; email: string; roles: string[] }
type Notification = { id: number; event_type: string; result: string; occurred_at: string; read_at: string | null }
type HelpItem = { title: string; body: string }
const route = useRoute(), router = useRouter()
const base = computed(() => props.workspace === 'tka' ? '/terapis' : '/psikolog')
const roleName = computed(() => props.workspace === 'tka' ? 'terapis' : 'psikolog')
const activeTab = computed(() => ['profile', 'notifications', 'help'].includes(String(route.query.tab)) ? String(route.query.tab) : 'profile')
const profile = ref<Profile>({ id: 0, name: '', email: '', roles: [] })
const notifications = ref<Notification[]>([])
const help = ref<HelpItem[]>([])
const notificationsEnabled = ref(true)
const notificationCategories = ref({ appointments: true, clinical: true, patients: true, administration: true })
const loading = ref(false), saving = ref(false), error = ref(''), notice = ref('')
const currentPassword = ref(''), newPassword = ref(''), newPasswordConfirmation = ref('')

async function loadTab(tab = activeTab.value) {
  loading.value = true; error.value = ''; notice.value = ''
  try {
    if (tab === 'profile') {
      const response = await api('/api/provisional-uat/profile')
      profile.value = response.data
    } else if (tab === 'notifications') {
      const response = await api('/api/provisional-uat/notifications')
      notifications.value = response.data
      notificationsEnabled.value = response.preferences.in_app_enabled
      notificationCategories.value = response.preferences.categories
    } else {
      const response = await api('/api/provisional-uat/help')
      help.value = response.data
    }
  } catch (cause) {
    error.value = cause instanceof ApiError && cause.status === 403
      ? 'Akun ini tidak memiliki akses ke bagian tersebut.'
      : 'Data akun UAT tidak dapat dimuat. Coba lagi.'
  } finally { loading.value = false }
}

async function selectTab(tab: string) {
  await router.replace({ query: { tab } })
}

async function saveProfile() {
  saving.value = true; error.value = ''; notice.value = ''
  const payload: Record<string, string> = { name: profile.value.name }
  if (newPassword.value) {
    payload.current_password = currentPassword.value
    payload.new_password = newPassword.value
    payload.new_password_confirmation = newPasswordConfirmation.value
  }
  try {
    const response = await api('/api/provisional-uat/profile', 'PUT', payload)
    profile.value = { ...profile.value, ...response.data }
    currentPassword.value = ''; newPassword.value = ''; newPasswordConfirmation.value = ''
    notice.value = 'Profil tersimpan untuk akun sintetis ini.'
  } catch (cause) {
    error.value = cause instanceof ApiError && cause.status === 422
      ? 'Perubahan ditolak. Periksa kata sandi saat ini dan pastikan kata sandi baru cocok serta minimal 12 karakter.'
      : 'Profil tidak dapat disimpan. Coba lagi.'
  } finally { saving.value = false }
}

async function updatePreference(event: Event) {
  const checkbox = event.target as HTMLInputElement
  const previous = notificationsEnabled.value
  notificationsEnabled.value = checkbox.checked
  try {
    await api('/api/provisional-uat/notifications/preferences', 'PUT', { in_app_enabled: checkbox.checked, categories: notificationCategories.value })
    if (checkbox.checked) await loadTab('notifications')
    else notifications.value = []
    notice.value = checkbox.checked ? 'Notifikasi dalam aplikasi diaktifkan.' : 'Notifikasi dalam aplikasi dinonaktifkan.'
  } catch {
    notificationsEnabled.value = previous
    error.value = 'Preferensi notifikasi tidak dapat disimpan.'
  }
}

async function updateCategoryPreference(key: keyof typeof notificationCategories.value, event: Event) {
  const checkbox = event.target as HTMLInputElement
  const previous = notificationCategories.value[key]
  notificationCategories.value[key] = checkbox.checked
  try {
    await api('/api/provisional-uat/notifications/preferences', 'PUT', { categories: notificationCategories.value })
    await loadTab('notifications')
    notice.value = 'Kategori notifikasi diperbarui.'
  } catch {
    notificationCategories.value[key] = previous
    error.value = 'Preferensi kategori notifikasi tidak dapat disimpan.'
  }
}

async function markRead(id: number) {
  try { await api(`/api/provisional-uat/notifications/${id}/read`, 'POST', {}); await loadTab('notifications') }
  catch { error.value = 'Status baca notifikasi tidak dapat diperbarui.' }
}

async function markAllRead() {
  try { await api('/api/provisional-uat/notifications/read-all', 'POST', {}); await loadTab('notifications'); notice.value = 'Semua notifikasi ditandai sudah dibaca.' }
  catch { error.value = 'Notifikasi tidak dapat ditandai sudah dibaca.' }
}

watch(activeTab, tab => { void loadTab(tab) })
onMounted(() => { void loadTab() })
</script>

<template>
  <AppLayout :workspace="workspace">
    <AppHeader :workspace="workspace" />
    <header class="account-heading"><div><p class="eyebrow">AREA KERJA {{ roleName.toLocaleUpperCase('id-ID') }} · DEMO UAT</p><h1>Akun &amp; preferensi</h1><p>Kelola profil akun sintetis, notifikasi aplikasi, dan panduan UAT.</p></div><RouterLink :to="base">Kembali ke workspace</RouterLink></header>
    <nav class="account-tabs" aria-label="Pengaturan akun"><button v-for="tab in [{id:'profile',label:'Profil'},{id:'notifications',label:'Notifikasi'},{id:'help',label:'Panduan'}]" :key="tab.id" type="button" :aria-current="activeTab===tab.id?'page':undefined" @click="selectTab(tab.id)">{{ tab.label }}</button></nav>
    <p v-if="error" class="account-alert" role="alert">{{ error }} <button type="button" @click="loadTab()">Coba lagi</button></p>
    <p v-if="notice" class="account-notice" role="status">{{ notice }}</p>
    <p v-if="loading" class="account-card" role="status" aria-busy="true">Memuat data akun…</p>
    <section v-else-if="activeTab==='profile'" class="account-card" aria-labelledby="profile-title">
      <h2 id="profile-title">Profil akun</h2><p class="account-description">Perubahan hanya berlaku untuk akun lokal sintetis ini.</p>
      <form class="account-form" @submit.prevent="saveProfile">
        <label>Nama tampilan<input v-model="profile.name" autocomplete="name" minlength="2" maxlength="120" required></label>
        <label>Email<input :value="profile.email" type="email" readonly aria-describedby="email-note"></label><small id="email-note">Email akun lokal tidak dapat diubah dari halaman ini.</small>
        <fieldset><legend>Ubah kata sandi <span>(opsional)</span></legend><label>Kata sandi saat ini<input v-model="currentPassword" type="password" autocomplete="current-password" :required="Boolean(newPassword)"></label><label>Kata sandi baru<input v-model="newPassword" type="password" autocomplete="new-password" minlength="12" maxlength="128"></label><label>Konfirmasi kata sandi baru<input v-model="newPasswordConfirmation" type="password" autocomplete="new-password" minlength="12" maxlength="128" :required="Boolean(newPassword)"></label></fieldset>
        <button class="primary" type="submit" :disabled="saving">{{ saving ? 'Menyimpan…' : 'Simpan profil' }}</button>
      </form>
    </section>
    <section v-else-if="activeTab==='notifications'" class="account-card" aria-labelledby="notifications-title">
      <h2 id="notifications-title">Notifikasi dalam aplikasi</h2><p class="account-description">Riwayat ini hanya menampilkan tindakan yang dicatat oleh akun Anda. Tidak ada email atau pesan eksternal yang dikirim.</p>
      <label class="preference"><input type="checkbox" :checked="notificationsEnabled" @change="updatePreference"> Tampilkan notifikasi aktivitas</label>
      <fieldset v-if="notificationsEnabled"><legend>Jenis aktivitas</legend><label v-for="category in [{id:'appointments',label:'Jadwal & kehadiran'},{id:'clinical',label:'Dokumen klinis'},{id:'patients',label:'Pasien & pendaftaran'},{id:'administration',label:'Administrasi'}] as const" :key="category.id" class="preference"><input type="checkbox" :checked="notificationCategories[category.id]" @change="updateCategoryPreference(category.id, $event)"> {{ category.label }}</label></fieldset>
      <button v-if="notificationsEnabled && notifications.some(item=>!item.read_at)" type="button" @click="markAllRead">Tandai semua dibaca</button>
      <ul v-if="notificationsEnabled && notifications.length" class="notification-list"><li v-for="item in notifications" :key="item.id"><div><strong>{{ item.event_type }}</strong><span>{{ item.result }} · {{ new Date(item.occurred_at).toLocaleString('id-ID') }}</span></div><button v-if="!item.read_at" type="button" @click="markRead(item.id)">Tandai dibaca</button><span v-else class="read-badge">Dibaca</span></li></ul>
      <p v-else-if="!notificationsEnabled" class="empty-state">Notifikasi aplikasi sedang dinonaktifkan.</p><p v-else class="empty-state">Belum ada aktivitas untuk akun ini.</p>
    </section>
    <section v-else class="account-card" aria-labelledby="help-title">
      <h2 id="help-title">Panduan eksplorasi UAT</h2><p class="account-description">Batas lingkungan ini berlaku untuk akun {{ roleName }}.</p>
      <article v-for="item in help" :key="item.title" class="help-item"><h3>{{ item.title }}</h3><p>{{ item.body }}</p></article>
    </section>
  </AppLayout>
</template>

<style scoped>
.account-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;padding-bottom:20px;border-bottom:1px solid #e1e7ef}.account-heading h1{margin:0;color:#24384b;font-size:26px}.account-heading p:not(.eyebrow){margin-top:7px;color:#526577;font-size:13px;line-height:1.6}.account-heading>a{flex:none}.account-tabs{display:flex;gap:8px;overflow:auto;padding:14px 0}.account-tabs button,.account-card button{min-height:38px;padding:8px 12px;border:1px solid #d7e1e5;border-radius:7px;background:white;color:#355161;font:inherit;font-size:12px}.account-tabs button[aria-current=page]{border-color:#1685aa;background:#eaf7fc;color:#126184;font-weight:700}.account-card{display:grid;gap:14px;max-width:760px;padding:20px;border:1px solid #e1e8ed;border-radius:12px;background:white}.account-card h2{margin:0;color:#263f52;font-size:17px}.account-description{margin:-8px 0 0;color:#526577;font-size:12px;line-height:1.6}.account-form{display:grid;gap:13px}.account-form label{display:grid;gap:5px;color:#405563;font-size:12px;font-weight:650}.account-form input{min-height:40px;padding:8px 10px;border:1px solid #cdd9df;border-radius:7px;font:inherit;font-weight:400}.account-form input:focus-visible,.account-card button:focus-visible,.account-tabs button:focus-visible{outline:3px solid #99d9f3;outline-offset:2px}.account-form fieldset{display:grid;gap:12px;padding:14px;border:1px solid #dfe7eb;border-radius:8px}.account-form legend{padding:0 5px;color:#304b5c;font-size:13px;font-weight:700}.account-form legend span{font-weight:400;color:#526577}.account-form>small{margin-top:-11px;color:#526577}.account-form .primary{justify-self:start;border-color:#178ab3;background:#08759c;color:#fff;font-weight:700}.account-form .primary:disabled{opacity:.6}.account-alert,.account-notice{padding:12px 14px;border-radius:8px;font-size:13px;line-height:1.5}.account-alert{background:#fff0f0;color:#842b2b}.account-notice{background:#eef9f3;color:#286343}.account-alert button{margin-left:8px}.preference{display:flex;align-items:center;gap:9px;color:#354f5d;font-size:13px}.notification-list{display:grid;gap:8px;margin:0;padding:0;list-style:none}.notification-list li{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px;border:1px solid #e4ebef;border-radius:8px}.notification-list li div{display:grid;gap:4px}.notification-list strong{color:#30495a;font-size:13px}.notification-list span,.empty-state{color:#526577;font-size:12px}.read-badge{white-space:nowrap}.help-item{padding:13px;border:1px solid #e4ebef;border-radius:8px}.help-item h3{margin:0 0 5px;color:#30495a;font-size:14px}.help-item p{margin:0;color:#617584;font-size:12px;line-height:1.6}.empty-state{padding:14px;border-radius:8px;background:#f6f9fa}.account-card .primary{min-width:120px}
@media(max-width:640px){.account-heading{align-items:flex-start;flex-direction:column}.notification-list li{align-items:flex-start;flex-direction:column}}
</style>
