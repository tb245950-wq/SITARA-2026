<script setup lang="ts">
import { computed, onMounted, onBeforeUnmount, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import AppLayout from '../src/components/AppLayout.vue'
import { adminNavigation, useTechnicalAccess } from '../task007/access'
import './admin.css'
import { api, ApiError, useAuth, onUnauthorized } from '../src/auth'
type Staff = { id?: number; name: string; email: string; is_active: boolean; roles: string[]; password?: string }
type Service = { id?: number; code: string; name: string; description: string; is_active: boolean }
type Role = { code: string; label: string; permissions: string[] }
type Dashboard = { active_internal_users: number; active_services: number; staff_by_role: { code: string; label: string; count: number }[]; recent_activity: { id: number; action: string; actor_id: number; entity_id: number; created_at: string }[]; health: { status: string; checks: Record<string,string> } }
const route = useRoute(), router = useRouter(), access = useTechnicalAccess()
const auth = useAuth(), permissions = ref<string[]>([]), roles = ref<Role[]>([]), available = ref<string[]>([])
const tab = ref('dashboard'), busy = ref(false), saving = ref(false), error = ref(''), notice = ref(''), ready = ref(false)
const users = ref<Staff[]>([]), services = ref<Service[]>([]), dashboard = ref<Dashboard | null>(null)
const search = ref(''), active = ref(''), roleFilter = ref(''), page = ref(1), lastPage = ref(1)
const staffForm = ref<Staff | null>(null), serviceForm = ref<Service | null>(null)
let revision = 0
const can = (p: string) => permissions.value.includes(p)
const nav = computed(() => adminNavigation.filter(n => can(n.permission)).map(n => ({ ...n, key: n.path.split('/').pop()!, title: n.label })))
function message(e: unknown) { return e instanceof ApiError ? ({ 401: 'Sesi berakhir. Silakan masuk kembali.', 403: 'Anda tidak memiliki izin untuk tindakan ini.', 419: 'Sesi keamanan kedaluwarsa. Muat ulang halaman.', 422: 'Data tidak valid, kode/email sudah digunakan, atau perubahan akun dilindungi.', 429: 'Terlalu banyak permintaan. Coba kembali sebentar lagi.' }[e.status] ?? 'Layanan tidak tersedia. Coba kembali.') : 'Koneksi gagal. Coba kembali.' }
const unsubscribe = onUnauthorized(() => { auth.expire(); permissions.value = []; ready.value = false; revision++; users.value = []; services.value = []; dashboard.value = null; staffForm.value = null; serviceForm.value = null })
async function loadRoles() { if (can('users.read')) { const data = await api('/api/admin/roles'); roles.value = data.roles; available.value = data.permissions } }
async function load() {
  const ticket = ++revision
  busy.value = true; error.value = ''; staffForm.value = null; serviceForm.value = null
  try {
    const params = new URLSearchParams({ search: search.value, page: String(page.value) })
    if (tab.value === 'users') { if (active.value) params.set('active', active.value); if (roleFilter.value) params.set('role', roleFilter.value) }
    if (tab.value === 'dashboard') { const data = await api('/api/admin/dashboard'); if (ticket === revision) dashboard.value = data }
    else if (tab.value === 'roles') { await loadRoles() }
    else { const data = await api(`/api/admin/${tab.value}?${params}`); if (ticket === revision) { if (tab.value === 'users') users.value = data.data; else services.value = data.data; lastPage.value = data.last_page } }
  } catch (e) { if (ticket === revision) error.value = message(e) } finally { if (ticket === revision) busy.value = false }
}

async function start() {
  busy.value = true; error.value = ''
  try {
    if (!auth.user) { ready.value = false; return }
    await access.refresh()
    permissions.value = [...access.permissions]
    ready.value = true
    await loadRoles()
    tab.value = route.path.split('/').pop() ?? ''
    const item = nav.value.find(n => n.key === tab.value)
    if (!item) { await router.replace('/admin/denied'); return }
    if (tab.value) await load()
  } catch (e) { error.value = message(e) } finally { busy.value = false }
}
async function save(kind: 'users' | 'services') {
  const form = kind === 'users' ? staffForm.value : serviceForm.value
  if (!form) return
  saving.value = true; error.value = ''; notice.value = ''
  try {
    const body = { ...form }
    if ('password' in body && !body.password) delete body.password
    await api('/sanctum/csrf-cookie')
    await api(`/api/admin/${kind}${form.id ? `/${form.id}` : ''}`, form.id ? 'PUT' : 'POST', body)
    if (kind === 'users' && form.id === auth.user?.id) { await start() } else await load()
    notice.value = 'Perubahan tersimpan dan dicatat dalam audit.'
  } catch (e) { error.value = message(e) } finally { saving.value = false }
}
async function saveRole(role: Role) {
  saving.value = true; error.value = ''
  try { await api('/sanctum/csrf-cookie'); await api(`/api/admin/roles/${role.code}`, 'PUT', { permissions: role.permissions }); await loadRoles(); notice.value = 'Izin teknis diperbarui dan diaudit.' }
  catch (e) { error.value = message(e) } finally { saving.value = false }
}
onMounted(start)
onBeforeUnmount(() => { revision++; unsubscribe() })
watch(() => route.path, async () => { page.value = 1; search.value = ''; active.value = ''; roleFilter.value = ''; notice.value = ''; users.value = []; services.value = []; dashboard.value = null; await start() })
</script>
<template>
  <AppLayout workspace="admin">
    <div class="admin-main">
      <header><div><small>Fondasi Teknis SITARA</small><h1>{{ nav.find(n => n.key === tab)?.title ?? 'Administrasi' }}</h1></div></header>
      <p class="scope">Peran bersifat provisional. Izin pada halaman ini hanya untuk administrasi teknis dan tidak memberikan akses rekam klinis.</p>
      <p v-if="error" role="alert" class="admin-error">{{ error }} <button @click="ready ? load() : start()">Coba kembali</button></p>
      <p v-if="notice" role="status" class="admin-success">{{ notice }}</p>
      <p v-if="busy" role="status">Memuat data…</p>
      <p v-else-if="!ready">Sesi diperlukan. <RouterLink to="/login">Masuk kembali</RouterLink></p>
      <p v-else-if="!nav.length">Akun ini tidak memiliki izin administrasi teknis.</p>
      <template v-else>
        <section v-if="tab === 'dashboard' && dashboard">
          <div class="admin-cards"><article><h2>Pengguna internal aktif</h2><strong>{{ dashboard.active_internal_users }}</strong></article><article><h2>Layanan aktif</h2><strong>{{ dashboard.active_services }}</strong></article><article><h2>Kesehatan sistem</h2><strong>{{ dashboard.health.status }}</strong><p v-for="(state, key) in dashboard.health.checks" :key="key">{{ key }}: {{ state }}</p></article></div>
          <article><h2>Staf aktif per peran</h2><p>Satu staf dapat memiliki beberapa peran.</p><ul><li v-for="role in dashboard.staff_by_role" :key="role.code">{{ role.label }}: {{ role.count }}</li></ul></article>
          <article><h2>Aktivitas administratif terbaru</h2><p v-if="!dashboard.recent_activity.length">Belum ada aktivitas administratif.</p><ul><li v-for="event in dashboard.recent_activity" :key="event.id">{{ new Date(event.created_at).toLocaleString('id-ID') }} — {{ event.action }} — Akun pelaku {{ event.actor_id ?? 'CLI' }}, objek #{{ event.entity_id }}</li></ul></article>
        </section>
        <section v-if="tab === 'users' || tab === 'services'">
          <form class="admin-filters" @submit.prevent="page = 1; load()"><label>Pencarian<input v-model="search" maxlength="150" placeholder="Nama, email, atau kode"></label><template v-if="tab === 'users'"><label>Status<select v-model="active"><option value="">Semua</option><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label><label>Peran<select v-model="roleFilter"><option value="">Semua</option><option v-for="r in roles" :key="r.code" :value="r.code">{{ r.label }}</option></select></label></template><button>Cari</button></form>
          <button v-if="tab === 'users' && can('users.write')" @click="staffForm = { name: '', email: '', password: '', is_active: true, roles: [] }">Tambah staf internal</button>
          <button v-if="tab === 'services' && can('services.write')" @click="serviceForm = { code: '', name: '', description: '', is_active: true }">Tambah layanan</button>
          <form v-if="staffForm" class="admin-editor" @submit.prevent="save('users')"><h2>{{ staffForm.id ? 'Edit' : 'Tambah' }} staf internal</h2><label>Nama<input v-model="staffForm.name" required maxlength="150" autocomplete="name"></label><label>Email<input v-model="staffForm.email" type="email" required maxlength="254" autocomplete="email"></label><label>{{ staffForm.id ? 'Sandi baru (opsional)' : 'Sandi' }}<input v-model="staffForm.password" type="password" :required="!staffForm.id" minlength="12" maxlength="128" autocomplete="new-password"></label><small>Minimal 12 karakter, huruf besar/kecil, angka, dan simbol.</small><fieldset><legend>Peran teknis</legend><label v-for="r in roles" :key="r.code"><input type="checkbox" v-model="staffForm.roles" :value="r.code" :disabled="!can('roles.manage') && r.permissions.length > 0">{{ r.label }}</label></fieldset><label><input type="checkbox" v-model="staffForm.is_active" :disabled="staffForm.id === auth.user?.id">Akun aktif</label><button :disabled="saving">{{ saving ? 'Menyimpan…' : 'Simpan' }}</button><button type="button" @click="staffForm = null" :disabled="saving">Batal</button></form>
          <form v-if="serviceForm" class="admin-editor" @submit.prevent="save('services')"><h2>{{ serviceForm.id ? 'Edit' : 'Tambah' }} layanan</h2><label>Kode unik<input v-model="serviceForm.code" required maxlength="40" pattern="[A-Z][A-Z0-9_-]*"></label><label>Nama<input v-model="serviceForm.name" required maxlength="150"></label><label>Deskripsi<textarea v-model="serviceForm.description" maxlength="5000"></textarea></label><label><input type="checkbox" v-model="serviceForm.is_active">Layanan aktif</label><button :disabled="saving">{{ saving ? 'Menyimpan…' : 'Simpan' }}</button><button type="button" @click="serviceForm = null" :disabled="saving">Batal</button></form>
          <div class="admin-table"><table v-if="tab === 'users'"><thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th>Tindakan</th></tr></thead><tbody><tr v-for="user in users" :key="user.id"><td>{{ user.name }}</td><td>{{ user.email }}</td><td>{{ user.roles.map(code => roles.find(r => r.code === code)?.label ?? code).join(', ') }}</td><td>{{ user.is_active ? 'Aktif' : 'Nonaktif' }}</td><td><button v-if="can('users.write')" @click="staffForm = { ...user, roles: [...user.roles], password: '' }" :disabled="saving">Edit</button></td></tr><tr v-if="!users.length"><td colspan="5">Tidak ada pengguna yang sesuai.</td></tr></tbody></table>
          <table v-else><thead><tr><th>Kode</th><th>Layanan</th><th>Deskripsi</th><th>Status</th><th>Tindakan</th></tr></thead><tbody><tr v-for="service in services" :key="service.id"><td>{{ service.code }}</td><td>{{ service.name }}</td><td>{{ service.description }}</td><td>{{ service.is_active ? 'Aktif' : 'Nonaktif' }}</td><td><button v-if="can('services.write')" @click="serviceForm = { ...service, is_active: Boolean(service.is_active) }" :disabled="saving">Edit</button></td></tr><tr v-if="!services.length"><td colspan="5">Belum ada layanan.</td></tr></tbody></table></div>
          <div class="admin-pagination"><button :disabled="page <= 1 || saving" @click="page--; load()">Sebelumnya</button><span>Halaman {{ page }} / {{ lastPage }}</span><button :disabled="page >= lastPage || saving" @click="page++; load()">Berikutnya</button></div>
        </section>
        <section v-if="tab === 'roles'"><p>Izin berlaku untuk seluruh anggota peran. System Administrator dilindungi dan tidak dapat diubah.</p><article v-for="role in roles" :key="role.code"><h2>{{ role.label }}</h2><fieldset :disabled="role.code === 'system-administrator' || saving"><legend>Izin teknis</legend><label v-for="p in available" :key="p"><input type="checkbox" v-model="role.permissions" :value="p" :disabled="p === 'roles.manage'">{{ p }}</label></fieldset><button v-if="role.code !== 'system-administrator'" :disabled="saving" @click="saveRole(role)">Simpan izin</button></article></section>
      </template>
    </div>
  </AppLayout>
</template>
