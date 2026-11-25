<!--
  A box of explanation inside a settings section: what a setting means before someone flips it. Not an alert: nothing
  went wrong, it is reading material (FormAlert is for results and warnings).
-->
<script setup lang="ts">
defineProps<{ title?: string }>()
</script>

<template>
  <aside class="ws-note">
    <p v-if="title" class="ws-note__title">{{ title }}</p>
    <slot />
  </aside>
</template>
