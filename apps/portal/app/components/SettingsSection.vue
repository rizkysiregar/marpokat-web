<!-- A titled card of setting rows (SettingsRow), like the sections of a Google account page. -->
<script setup lang="ts">
defineProps<{ title: string; description?: string; danger?: boolean }>()
</script>

<template>
  <section class="ws-section" :class="{ 'card--danger': danger }">
    <header class="ws-section__head">
      <h2 class="text-lg" :class="{ 'text-mp-danger': danger }">{{ title }}</h2>
      <p v-if="description" class="soft mt-1 text-sm">{{ description }}</p>
    </header>
    <slot />
  </section>
</template>
