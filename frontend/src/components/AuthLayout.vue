<script setup lang="ts">
withDefaults(defineProps<{ headingId?: string }>(), { headingId: 'login-heading' })
</script>
<template>
  <main class="auth-layout">
    <div class="auth-watermark" aria-hidden="true"><img src="/assets/jmc/login-imgLogoJmcTransparant2.png" alt=""></div>
    <section class="auth-card" :aria-labelledby="headingId"><slot /></section>
  </main>
</template>
