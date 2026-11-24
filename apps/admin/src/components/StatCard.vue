<script setup lang="ts">
defineProps<{ label: string; value: string; hint?: string; icon?: string; loading?: boolean }>()
</script>

<template>
  <q-card flat class="mp-stat-card">
    <div class="row items-center no-wrap q-gutter-x-sm mp-soft text-body2 text-weight-medium">
      <q-icon v-if="icon" :name="icon" size="18px" />
      <span>{{ label }}</span>
    </div>
    <q-skeleton v-if="loading" type="text" width="60%" height="40px" />
    <div v-else class="mp-stat">{{ value }}</div>
    <div v-if="hint" class="mp-soft text-caption">{{ hint }}</div>
  </q-card>
</template>
