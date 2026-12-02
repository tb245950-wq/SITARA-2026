<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch } from 'vue'
import { api, useAuth } from '../auth'
const auth = useAuth()
let timer: ReturnType<typeof setInterval> | undefined, pending = false
async function heartbeat() {
  if (pending || document.visibilityState !== 'visible' || auth.user?.demo_workspace !== 'admin') return
  pending = true
  try { await api('/api/support/presence', 'POST', { online: true }) }
  catch { /* SessionBoundary handles expired sessions; presence retries on the next heartbeat. */ }
  finally { pending = false }
}
watch(() => auth.user?.demo_workspace, workspace => {
  if (timer) clearInterval(timer)
  if (workspace === 'admin') { void heartbeat(); timer = setInterval(heartbeat, 20000) }
}, { immediate: true })
onMounted(() => document.addEventListener('visibilitychange', heartbeat))
onBeforeUnmount(() => { if (timer) clearInterval(timer); document.removeEventListener('visibilitychange', heartbeat) })
</script>
<template><span class="sr-only">Status dukungan mengikuti sesi admin yang aktif.</span></template>
