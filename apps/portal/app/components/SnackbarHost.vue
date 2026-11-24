<script setup lang="ts">
import { X } from 'lucide-vue-next'

const { snacks, dismiss } = useSnackbar()
</script>

<template>
  <div class="pointer-events-none fixed bottom-4 left-4 z-50 flex flex-col gap-2" aria-live="polite">
    <div
      v-for="s in snacks"
      :key="s.id"
      class="ws-snackbar pointer-events-auto"
      :class="{ 'ws-snackbar--error': s.tone === 'error' }"
      :role="s.tone === 'error' ? 'alert' : 'status'"
    >
      <span class="flex-1">{{ s.text }}</span>
      <button type="button" class="opacity-80 hover:opacity-100" aria-label="Dismiss" @click="dismiss(s.id)">
        <X :size="16" aria-hidden="true" />
      </button>
    </div>
  </div>
</template>
