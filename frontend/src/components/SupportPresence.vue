<script setup lang="ts">
import { onBeforeUnmount, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api, ApiError, useAuth } from '../auth'
const auth = useAuth(), router = useRouter()
let timer: ReturnType<typeof setInterval> | undefined, pending = false
async function heartbeat() {
  if (pending || document.visibilityState !== 'visible' || auth.user?.demo_workspace !== 'admin') return
  pending = true
  try { await api('/api/support/presence', 'POST', { online: true }) }
  catch (e) { if (e instanceof ApiError && e.status === 401) { auth.user = null; auth.restored = true; await router.replace('/login') } }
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
