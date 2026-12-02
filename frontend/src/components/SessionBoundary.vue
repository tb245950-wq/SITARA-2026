<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { onUnauthorized, useAuth } from '../auth'
const auth = useAuth(), router = useRouter()
let disposed = false, checking = false
async function leaveProtectedPage(unavailable = false) {
  const route = router.currentRoute.value
  if (!disposed && route.meta.requiresAuth) {
    await router.replace({ name: 'login', query: { redirect: route.fullPath, ...(unavailable ? { unavailable: '1' } : { expired: '1' }) } })
  }
}
const unsubscribe = onUnauthorized(() => {
  if (!auth.user) return
  auth.expire()
  void leaveProtectedPage()
})
async function recheck() {
  if (disposed || checking || document.visibilityState !== 'visible' || !auth.user) return
  checking = true
  try {
    await auth.restore(true)
    if (!auth.user) await leaveProtectedPage()
  } catch {
    await leaveProtectedPage(true)
  } finally { checking = false }
}
onMounted(() => {
  window.addEventListener('focus', recheck)
  document.addEventListener('visibilitychange', recheck)
  window.addEventListener('pageshow', recheck)
})
onBeforeUnmount(() => {
  disposed = true; unsubscribe()
  window.removeEventListener('focus', recheck)
  document.removeEventListener('visibilitychange', recheck)
  window.removeEventListener('pageshow', recheck)
})
</script>
<template></template>
