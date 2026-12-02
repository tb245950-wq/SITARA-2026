<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import AppLayout from '../src/components/AppLayout.vue'
import { adminNavigation } from './access'
const route = useRoute()
const unavailable = computed(() => route.name === 'admin-unavailable')
const retry = computed(() => adminNavigation.some(item => item.path === route.query.retry) ? String(route.query.retry) : '/admin/dashboard')
</script>
<template><AppLayout workspace="admin"><section class="workspace-empty" role="alert"><h1>{{ unavailable ? 'Administrasi belum tersedia' : 'Akses ditolak' }}</h1><p>{{ unavailable ? 'Tidak dapat memeriksa izin atau memuat layanan administrasi. Coba kembali.' : 'Akun Anda tidak memiliki izin teknis untuk halaman ini.' }}</p><RouterLink v-if="unavailable" :to="retry">Coba kembali</RouterLink><p><RouterLink to="/">Kembali ke beranda</RouterLink></p></section></AppLayout></template>
