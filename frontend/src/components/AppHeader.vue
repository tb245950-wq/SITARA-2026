<script setup lang="ts">
import { workspaces, type WorkspaceKey } from '../workspaces'
defineProps<{ workspace: WorkspaceKey }>()
const today = new Intl.DateTimeFormat('id-ID', { dateStyle: 'full' }).format(new Date())
</script>
<template>
  <header class="page-header"><div><p class="eyebrow">WORKSPACE {{ workspaces[workspace].label.toUpperCase() }}</p><h1>{{ workspaces[workspace].title }}</h1><p class="muted">{{ workspaces[workspace].description }}</p></div><div class="workspace-date"><span class="date-caption">Hari ini</span>{{ today }}</div></header>
</template>
