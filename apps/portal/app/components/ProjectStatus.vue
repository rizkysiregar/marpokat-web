<script setup lang="ts">
defineProps<{ disabled?: boolean }>()
</script>

<template>
  <span class="ws-chip" :class="disabled ? 'ws-chip--off' : 'ws-chip--on'">{{ disabled ? 'Off' : 'Active' }}</span>
</template>
