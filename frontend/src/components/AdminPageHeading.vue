<script setup lang="ts">
defineProps<{
  eyebrow: string
  title: string
  description: string
  titleId?: string
}>()
</script>

<template>
  <header class="admin-page-heading">
    <div class="heading-copy">
      <p class="heading-eyebrow">{{ eyebrow }}</p>
      <div class="heading-title">
        <h1 :id="titleId" :tabindex="titleId ? -1 : undefined">{{ title }}</h1>
        <slot name="status" />
      </div>
      <p class="heading-description">{{ description }}</p>
    </div>
    <div v-if="$slots.action" class="heading-action">
      <slot name="action" />
    </div>
  </header>
</template>

<style scoped>
.admin-page-heading {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: start;
  gap: 12px 28px;
  padding-top: 16px;
}
.heading-eyebrow {
  margin: 0 0 8px;
  color: #085e86;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.08em;
  line-height: 1.5;
  text-transform: uppercase;
}
.heading-title {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 4px 10px;
  margin: 3px 0 8px;
}
.heading-title h1 {
  margin: 0;
  color: #1f3128;
  font-size: clamp(1.7rem, 2vw, 2.15rem);
  font-weight: 700;
  letter-spacing: -0.045em;
  line-height: 1.16;
  overflow-wrap: anywhere;
}
.heading-description {
  max-width: 580px;
  margin: 0;
  color: #607067;
  font-size: 0.98rem;
  line-height: 1.6;
}
.heading-action {
  display: flex;
  padding-top: 26px;
}
@media (max-width: 680px) {
  .admin-page-heading {
    grid-template-columns: minmax(0, 1fr);
    padding-top: 8px;
  }
  .heading-action {
    padding-top: 0;
  }
  .heading-action :slotted(.page-primary-action) {
    width: 100%;
  }
}
</style>
