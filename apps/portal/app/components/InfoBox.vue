<!--
  A box of explanation inside a settings section: what a setting means before someone flips it. Not an alert: nothing
  went wrong, it is reading material (FormAlert is for results and warnings). Inline code in the slot is styled here.
-->
<script setup lang="ts">
defineProps<{ title?: string }>()
</script>

<template>
  <aside
    class="rounded-mp-md border border-l-4 border-mp-line border-l-mp-primary bg-mp-flesh/25 px-4 py-3.5 text-sm leading-relaxed text-mp-ink [&_code]:rounded-md [&_code]:border [&_code]:border-mp-line [&_code]:bg-mp-surface [&_code]:px-1.5 [&_code]:py-px [&_code]:text-xs [&_code]:break-all"
  >
    <p v-if="title" class="mb-2 font-semibold">{{ title }}</p>
    <slot />
  </aside>
</template>
