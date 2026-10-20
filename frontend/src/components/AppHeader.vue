<script setup lang="ts">
import { workspaces, workspaceAsset, type WorkspaceKey } from '../workspaces'
defineProps<{ workspace: WorkspaceKey }>()
</script>
<template>
  <header class="page-header"><div><p v-if="workspace !== 'admin'" class="eyebrow">WORKSPACE {{ workspaces[workspace].label.toUpperCase() }}</p><h1>{{ workspaces[workspace].title }}</h1><p class="muted"><img v-if="workspace === 'admin'" class="system-dot" :src="workspaceAsset(workspace, 'imgEllipse')" alt="">{{ workspaces[workspace].description }}</p></div>
    <button v-if="workspace === 'admin'" class="date-reference" disabled><img :src="workspaceAsset(workspace, 'imgCalendar')" alt="">24 Okt · contoh</button>
    <div v-if="workspace !== 'admin'" class="header-actions"><label class="search-field"><img :src="workspaceAsset(workspace, 'imgSearch')" alt=""><input aria-label="Cari (belum tersedia)" placeholder="Cari..." disabled></label><button class="icon-button" disabled aria-label="Notifikasi belum tersedia"><img :src="workspaceAsset(workspace, 'imgBell')" alt=""></button><button class="workspace-action" disabled><img :src="workspaceAsset(workspace, 'imgPlus')" alt="">{{ workspaces[workspace].action }}</button></div>
  </header>
</template>
