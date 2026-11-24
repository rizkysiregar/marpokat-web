<script setup lang="ts">
defineProps<{ title: string; subtitle?: string }>()
</script>

<template>
  <q-card flat class="mp-section">
    <div class="mp-section__head row items-start justify-between no-wrap">
      <div>
        <div class="text-h6">{{ title }}</div>
        <div v-if="subtitle" class="mp-soft text-body2">{{ subtitle }}</div>
      </div>
      <slot name="actions" />
    </div>
    <slot />
  </q-card>
</template>
