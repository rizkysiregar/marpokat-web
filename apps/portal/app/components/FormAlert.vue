<script setup lang="ts">
withDefaults(defineProps<{ tone?: 'ok' | 'error' | 'warn' }>(), { tone: 'error' })
</script>

<template>
  <div :role="tone === 'ok' ? 'status' : 'alert'" class="alert" :class="`alert--${tone}`"><slot /></div>
</template>
