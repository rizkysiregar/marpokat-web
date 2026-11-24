<!-- The project's label (Development, Staging, Production). Nothing when it has none. -->
<script setup lang="ts">
defineProps<{ env?: string | null }>()
</script>

<template>
  <span v-if="env" class="ws-chip ws-chip--plain" :class="`ws-env--${env}`">{{ environmentName(env) }}</span>
</template>
