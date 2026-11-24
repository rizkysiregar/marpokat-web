<script setup lang="ts">
defineProps<{ title: string; subtitle?: string; back?: string; backLabel?: string }>()
</script>

<template>
  <header class="q-mb-lg q-mt-md">
    <router-link v-if="back" :to="back" class="mp-back">
      <q-icon name="arrow_back" size="16px" /> {{ backLabel ?? 'Back' }}
    </router-link>
    <div class="row items-start justify-between q-col-gutter-md">
      <div class="col-auto mp-min0">
        <div class="row items-center q-gutter-sm">
          <h1 class="text-h4 q-my-none">{{ title }}</h1>
          <slot name="badge" />
        </div>
        <p v-if="subtitle" class="mp-soft q-mt-xs q-mb-none">{{ subtitle }}</p>
      </div>
      <div v-if="$slots.actions" class="col-auto row q-gutter-sm"><slot name="actions" /></div>
    </div>
  </header>
</template>
