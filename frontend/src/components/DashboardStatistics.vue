<script setup lang="ts">
import { workspaces, workspaceAsset, type WorkspaceKey } from '../workspaces'
defineProps<{ workspace: WorkspaceKey }>()
</script>
<template>
  <section class="statistics" aria-label="Ringkasan workspace">
    <article v-for="(stat, index) in workspaces[workspace].stats" :key="stat[0]" class="statistic">
      <div class="statistic-heading"><h2>{{ stat[0] }}</h2><span class="statistic-icon" :class="`tone-${index}`"><img :src="workspaceAsset(workspace, stat[3]!)" alt="" width="18" height="18"></span></div>
      <strong aria-label="Data belum tersedia">{{ stat[1] }}</strong><p>Belum ada data</p>
    </article>
  </section>
</template>
