<script setup lang="ts">
defineProps<{ disabled?: boolean; deleteAfter?: string | null }>()
</script>

<template>
  <span v-if="deleteAfter" class="ws-chip ws-chip--off">Deleting {{ shortDate(deleteAfter) }}</span>
  <span v-else class="ws-chip" :class="disabled ? 'ws-chip--off' : 'ws-chip--on'">{{
    disabled ? 'Off' : 'Active'
  }}</span>
</template>
