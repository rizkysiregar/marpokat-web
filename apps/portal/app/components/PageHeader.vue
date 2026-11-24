<script setup lang="ts">
import { ArrowLeft } from 'lucide-vue-next'

defineProps<{ title: string; subtitle?: string; back?: string; backLabel?: string }>()
</script>

<template>
  <header class="mb-6">
    <NuxtLink
      v-if="back"
      :to="back"
      class="soft mb-3 inline-flex items-center gap-1.5 text-sm font-semibold no-underline"
    >
      <ArrowLeft :size="16" aria-hidden="true" /> {{ backLabel ?? 'Back' }}
    </NuxtLink>
    <div class="flex flex-wrap items-start justify-between gap-4">
      <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-3">
          <h1 class="text-3xl">{{ title }}</h1>
          <slot name="badge" />
        </div>
        <p v-if="subtitle" class="soft mt-1">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="flex flex-wrap gap-2"><slot name="actions" /></div>
    </div>
  </header>
</template>
