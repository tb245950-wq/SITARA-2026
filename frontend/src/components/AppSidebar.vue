<script setup lang="ts">
import { navigationIcon, workspaceAsset, workspaces, type WorkspaceKey } from '../workspaces'
defineProps<{ workspace: WorkspaceKey }>()
</script>
<template>
  <aside class="app-sidebar">
    <img class="sidebar-brand" :src="workspaceAsset(workspace, 'imgLogoJmcTransparant1')" alt="Jogja Medical Center" width="141" height="64">
    <nav aria-label="Navigasi referensi workspace"><ul>
      <li v-for="(label, index) in workspaces[workspace].navigation" :key="label">
        <a v-if="index === 0" href="#workspace-main" class="nav-item active" aria-current="page"><img :src="workspaceAsset(workspace, 'imgLayoutGrid')" alt="">{{ label }}</a>
        <button v-else class="nav-item" disabled><img :src="workspaceAsset(workspace, navigationIcon(index, index === workspaces[workspace].navigation.length - 1, workspace))" alt="">{{ label }}</button>
      </li>
    </ul></nav>
    <div class="sidebar-profile"><span class="profile-avatar" aria-hidden="true"></span><div>Demo {{ workspaces[workspace].label }}<small>Identitas sintetis</small></div></div>
  </aside>
</template>
