<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppLayout from '../components/AppLayout.vue'
import AppHeader from '../components/AppHeader.vue'
import DashboardCard from '../components/DashboardCard.vue'
import DashboardStatistics from '../components/DashboardStatistics.vue'
import { workspaceKeys, workspaceNavigation, type WorkspaceKey } from '../workspaces'
const route = useRoute()
const workspace = computed<WorkspaceKey>(() => workspaceKeys.find(key => key === route.params.workspace) ?? 'admin')
const features = computed(() => workspaceNavigation(workspace.value).filter(item => item.slug))
</script>
<template>
  <AppLayout :workspace="workspace">
    <AppHeader :workspace="workspace" />
    <DashboardStatistics :workspace="workspace" />
    <section class="workspace-empty" aria-labelledby="empty-dashboard-title"><span class="empty-symbol" aria-hidden="true">▤</span><h2 id="empty-dashboard-title">Belum ada data untuk ditampilkan</h2><p>Ringkasan pasien dan aktivitas akan ditampilkan di sini saat data tersedia.</p></section>
    <DashboardCard title="Akses cepat" description="Buka fitur sesuai kebutuhan Anda.">
      <div class="feature-links"><RouterLink v-for="feature in features" :key="feature.slug" :to="feature.path"><span>{{ feature.label }}</span><span aria-hidden="true">↗</span></RouterLink></div>
    </DashboardCard>
  </AppLayout>
</template>
