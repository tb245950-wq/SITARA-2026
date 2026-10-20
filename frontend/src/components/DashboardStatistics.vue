<script setup lang="ts">
import { workspaces, workspaceAsset, type WorkspaceKey } from '../workspaces'
defineProps<{ workspace: WorkspaceKey }>()
</script>
<template><div class="statistics"><article v-for="(stat, index) in workspaces[workspace].stats" :key="stat[0]" class="statistic" :class="{ notification: workspace === 'admin' && index === 0 }"><div class="statistic-heading"><h2>{{ stat[0] }}</h2><span class="statistic-icon" :class="`tone-${index}`"><img v-if="!(workspace === 'admin' && index === 0)" :src="workspaceAsset(workspace, stat[3]!)" alt=""></span></div><strong>{{ stat[1] }}</strong><p>{{ stat[2] }}</p></article></div></template>
