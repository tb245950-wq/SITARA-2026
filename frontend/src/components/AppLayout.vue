<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppSidebar from './AppSidebar.vue'
import type { WorkspaceKey } from '../workspaces'
const props = defineProps<{ workspace: WorkspaceKey }>()
const localUatAdmin = computed(() => props.workspace === 'admin' && import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true')
const localUatClinical = computed(() => props.workspace !== 'admin' && import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true')
const route = useRoute()
const pageTitle = computed(() => {
  const titles: Record<string, string> = {
    '/admin/clinic-dashboard': 'Dashboard', '/admin/registrations': 'Pendaftaran', '/admin/patients': 'Pasien', '/admin/appointments': 'Janji & Kehadiran',
    '/terapis': 'Dashboard', '/terapis/forms': 'Formulir', '/terapis/schedule': 'Jadwal Saya', '/terapis/services': 'Layanan TKA',
    '/psikolog': 'Dashboard', '/psikolog/forms': 'Formulir', '/psikolog/schedule': 'Jadwal Saya', '/psikolog/cases': 'Kasus',
    '/terapis/account': 'Akun & Pengaturan', '/psikolog/account': 'Akun & Pengaturan',
  }
  if (route.path.startsWith('/admin/patients/')) return 'Detail Pasien'
  return titles[route.path] ?? route.path.split('/').filter(Boolean).at(-1)?.replaceAll('-', ' ') ?? 'SITARA'
})
const dateLabel = new Intl.DateTimeFormat('id-ID', { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }).format(new Date())
</script>
<template>
  <a class="skip-link" href="#workspace-main">Lewati navigasi</a>
  <div class="workspace-layout" :class="workspace"><AppSidebar :workspace="workspace" /><main id="workspace-main" class="workspace-main" tabindex="-1"><header class="workspace-topbar"><nav aria-label="Breadcrumb"><RouterLink to="/admin/clinic-dashboard">SITARA</RouterLink><span aria-hidden="true">/</span><strong>{{ pageTitle }}</strong></nav><div class="topbar-meta"><time>{{ dateLabel }}</time><RouterLink v-if="localUatAdmin" to="/admin/exploratory-uat?module=notifications" aria-label="Buka notifikasi UAT">♧</RouterLink><RouterLink v-else-if="localUatClinical" :to="workspace === 'tka' ? '/terapis/account?tab=notifications' : '/psikolog/account?tab=notifications'" aria-label="Buka notifikasi UAT">♧</RouterLink><button v-else type="button" disabled aria-label="Notifikasi belum tersedia">♧</button></div></header><div class="workspace-content"><slot /></div></main></div>
</template>
<style scoped>
.workspace-topbar{position:sticky;top:0;z-index:10;display:flex;align-items:center;justify-content:space-between;gap:16px;min-height:48px;margin:-24px -28px 22px;padding:0 28px;border-bottom:1px solid #e5eaec;background:#fff}.workspace-topbar nav,.topbar-meta{display:flex;align-items:center;gap:9px}.workspace-topbar nav{color:#849197;font-size:.68rem}.workspace-topbar nav a{color:#52636a;text-decoration:none}.workspace-topbar nav strong{color:#31464d;font-weight:700}.topbar-meta{color:#60757b;font-size:.66rem}.topbar-meta time{padding:6px 10px;border:1px solid #e1e8e9;border-radius:18px;background:#fafcfc}.topbar-meta button,.topbar-meta>a{display:grid;place-items:center;width:30px;height:30px;border:1px solid #e1e8e9;border-radius:8px;background:white;color:#70848b;text-decoration:none}.topbar-meta button:disabled{opacity:.7}@media(max-width:900px){.workspace-topbar{margin-right:-24px;margin-left:-24px;padding-right:24px;padding-left:24px}}@media(max-width:700px){.workspace-topbar{margin:-16px -16px 18px;padding:0 16px}.topbar-meta time{max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}}
@media(max-width:360px){.workspace-topbar{gap:8px}.workspace-topbar nav{flex:1;min-width:0}.workspace-topbar nav strong{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.topbar-meta{gap:5px}.topbar-meta time{max-width:92px;padding:5px 6px}}
</style>
