<script setup lang="ts">
import {
  navigationIcon,
  workspaceAsset,
  workspaceNavigation,
  workspaces,
  type WorkspaceKey,
} from '../workspaces'
import { useAuth } from '../auth'
import { ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
defineProps<{ workspace: WorkspaceKey }>()
const auth = useAuth(),
  router = useRouter(),
  route = useRoute()
const uatEnabled = import.meta.env.DEV && import.meta.env.VITE_SITARA_PROVISIONAL_UAT === 'true'
const adminMenuIcons: Record<string, string> = {
  '': workspaceAsset('admin', 'navDashboard'),
  pendaftaran: workspaceAsset('admin', 'navClipboard'),
  pasien: workspaceAsset('admin', 'navPatients'),
  'janji-antrean': workspaceAsset('admin', 'navAppointments'),
  pembayaran: workspaceAsset('admin', 'navPayment'),
  'paket-tka': workspaceAsset('admin', 'navMedicalBag'),
  pengingat: workspaceAsset('admin', 'navBellRing'),
  rekap: workspaceAsset('admin', 'navBarChart'),
  'impor-data': workspaceAsset('admin', 'navFileUpload'),
}
const menuOpen = ref(false)
watch(
  () => route.fullPath,
  () => {
    menuOpen.value = false
  },
)
async function logout() {
  try {
    await auth.logout()
    await router.replace('/login')
  } catch {
    /* Store exposes retry error. */
  }
}
</script>
<template>
  <aside class="app-sidebar">
    <div class="sidebar-heading">
      <img
        class="sidebar-brand"
        :src="workspaceAsset(workspace, 'imgLogoJmcTransparant1')"
        alt="Jogja Medical Center"
        width="141"
        height="64"
      />
      <button
        class="mobile-menu-toggle"
        type="button"
        :aria-expanded="menuOpen"
        aria-controls="workspace-navigation"
        @click="menuOpen = !menuOpen"
      >
        {{ menuOpen ? 'Tutup menu' : 'Buka menu fitur' }}
        <span aria-hidden="true">☰</span>
      </button>
    </div>
    <p class="sidebar-section-label">WORKSPACE</p>
    <nav
      id="workspace-navigation"
      :class="{ 'mobile-open': menuOpen }"
      aria-label="Navigasi workspace"
    >
      <ul>
        <li v-for="(item, index) in workspaceNavigation(workspace)" :key="item.slug">
          <RouterLink
            :to="item.path"
            class="nav-item"
            :class="{ active: route.path === item.path }"
            :aria-current="route.path === item.path ? 'page' : undefined"
          >
            <span
              v-if="workspace === 'admin' && adminMenuIcons[item.slug]"
              class="admin-menu-icon"
              :style="{ '--admin-menu-icon': `url(${adminMenuIcons[item.slug]})` }"
              aria-hidden="true"
            ></span>
            <img
              v-else
              :src="
                workspaceAsset(
                  workspace,
                  navigationIcon(
                    index,
                    index === workspaces[workspace].navigation.length - 1,
                    workspace,
                  ),
                )
              "
              alt=""
            />{{ item.label }}
          </RouterLink>
        </li>
      </ul>
    </nav>
    <RouterLink
      v-if="workspace === 'admin' && uatEnabled"
      to="/admin/exploratory-uat"
      class="nav-item uat-link"
      :aria-current="route.path === '/admin/exploratory-uat' ? 'page' : undefined"
    >🧪 Exploratory UAT</RouterLink>
    <div class="sidebar-tools">
      <RouterLink to="/support">Dukungan staf</RouterLink>
      <button type="button" @click="logout" :disabled="auth.loading">
        {{ auth.loading ? 'Memproses…' : 'Keluar' }}
      </button>
      <p v-if="auth.error" role="alert">{{ auth.error }}</p>
    </div>
    <div class="sidebar-profile">
      <span class="profile-avatar" aria-hidden="true">
        {{ workspaces[workspace].label.slice(0, 1) }}
      </span>
      <div>
        {{ workspaces[workspace].label }}<small>{{ auth.user?.email }}</small>
      </div>
    </div>
  </aside>
</template>
<style scoped>
.admin-menu-icon {
  display: block;
  flex: none;
  width: 20px;
  height: 20px;
  background-color: #edf5ff;
  mask: var(--admin-menu-icon) center / contain no-repeat;
}
.nav-item.active .admin-menu-icon {
  background-color: currentColor;
}
.uat-link {
  display: block;
  margin: 10px 12px;
  padding: 10px 12px;
  border: 1px solid rgba(255, 255, 255, 0.17);
  border-radius: 8px;
  color: #d6ecf5;
  text-decoration: none;
  font-size: 0.8rem;
  font-weight: 700;
}
.uat-link[aria-current='page'] {
  background: #d4ff9d;
  color: #263b36;
}
</style>
