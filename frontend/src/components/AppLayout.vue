<script setup lang="ts">
import AppSidebar from './AppSidebar.vue'
import type { WorkspaceKey } from '../workspaces'
defineProps<{ workspace: WorkspaceKey }>()
</script>
<template>
  <a class="skip-link" href="#workspace-main">Lewati navigasi</a>
  <div class="workspace-layout" :class="workspace"><AppSidebar :workspace="workspace" /><main id="workspace-main" class="workspace-main" tabindex="-1"><slot /></main></div>
</template>
