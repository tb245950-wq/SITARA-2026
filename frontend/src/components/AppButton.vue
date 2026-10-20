<script setup lang="ts">
withDefaults(defineProps<{ type?: 'button' | 'submit'; disabled?: boolean }>(), { type: 'button', disabled: false })
</script>
<template><button class="app-button" :type="type" :disabled="disabled"><slot /></button></template>
