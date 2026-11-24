<!-- The narrow column of the sign in pages: logo, heading, a card with the form, links under it. -->
<script setup lang="ts">
import MpLogo from '@marpokat/theme/MpLogo.vue'

defineProps<{ heading: string; lead?: string }>()
</script>

<template>
  <div class="mx-auto w-full max-w-sm">
    <slot name="above" />
    <div class="mb-6 flex flex-col items-center text-center">
      <MpLogo class="size-14" decorative />
      <h1 class="mt-4 text-3xl">{{ heading }}</h1>
      <p v-if="lead" class="soft mt-2 text-sm">{{ lead }}</p>
    </div>
    <div class="card card--raised"><slot /></div>
    <div v-if="$slots.below" class="soft mt-5 space-y-2 text-center text-sm"><slot name="below" /></div>
  </div>
</template>
