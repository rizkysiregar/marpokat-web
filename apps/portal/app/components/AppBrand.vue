<script setup lang="ts">
import MpLogo from '@marpokat/theme/MpLogo.vue'

withDefaults(defineProps<{ to?: string; onskin?: boolean }>(), { to: '/', onskin: false })
</script>

<template>
  <NuxtLink :to="to" class="flex items-center gap-2.5 no-underline hover:no-underline" aria-label="Marpokat, home">
    <MpLogo class="size-9" decorative />
    <span
      class="font-display text-[22px] leading-none font-extrabold tracking-tight"
      :class="onskin ? 'text-mp-on-skin' : 'text-mp-ink'"
      >marpokat</span
    >
  </NuxtLink>
</template>
