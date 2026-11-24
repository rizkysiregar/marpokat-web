<script setup lang="ts">
useHead({ titleTemplate: (title) => (title ? `${title} · Marpokat` : 'Marpokat') })
</script>

<template>
  <NuxtLayout>
    <NuxtPage />
  </NuxtLayout>
</template>
