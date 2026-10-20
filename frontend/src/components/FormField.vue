<script setup lang="ts">
defineProps<{ id: string; label: string; icon: string }>()
</script>
<template>
  <div class="form-field">
    <label :for="id">{{ label }}</label>
    <div class="input-wrap"><img :src="icon" alt=""><slot /></div>
  </div>
</template>
