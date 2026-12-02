<script setup lang="ts">
import { computed, onMounted, watch } from 'vue'
import { useAuth } from '../src/auth'
import { adminNavigation, useTechnicalAccess } from './access'
defineProps<{ mobileOpen?: boolean }>()
const auth = useAuth(), access = useTechnicalAccess()
const items = computed(() => adminNavigation.filter(item => item.path !== '/admin/registrations' && access.can(item.permission)))
async function refresh() { try { await access.refresh() } catch { /* Protected routes display availability errors; hide navigation on failed authorization. */ } }
onMounted(refresh)
watch(() => auth.user?.id, refresh)
</script>
<template>
  <nav v-if="items.length" aria-label="Administrasi teknis" id="technical-admin-navigation" class="technical-navigation" :class="{ 'mobile-open': mobileOpen }">
    <p class="sidebar-section-label">ADMINISTRASI TEKNIS</p>
    <ul><li v-for="item in items" :key="item.path"><RouterLink class="nav-item" :to="item.path" active-class="active">{{ item.label }}</RouterLink></li></ul>
  </nav>
</template>
<style scoped>
.technical-navigation ul{list-style:none;padding:0;margin:0}.technical-navigation{margin:20px 0}.technical-navigation .nav-item{display:block;padding:10px 12px;border-radius:8px;color:inherit;text-decoration:none}.technical-navigation .active{background:#d3ff98;color:#253c17}
</style>
