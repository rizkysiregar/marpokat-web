<!-- One setting: what it is (label, hint) on the left, its value in the middle, what can be done on the right. -->
<script setup lang="ts">
defineProps<{ label: string; hint?: string }>()
</script>

<template>
  <div class="ws-row">
    <div class="ws-row__label">
      {{ label }}
      <p v-if="hint" class="ws-row__hint">{{ hint }}</p>
    </div>
    <div class="min-w-0"><slot /></div>
    <div v-if="$slots.action" class="flex flex-wrap gap-2 md:justify-end"><slot name="action" /></div>
  </div>
</template>
