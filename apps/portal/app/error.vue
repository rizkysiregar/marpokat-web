<!--
  The error page (404, the API out of reach, ...). Nuxt's own error page uses inline styles and scripts, which the
  Content-Security-Policy refuses, so the portal has this one, styled like the rest.
-->
<script setup lang="ts">
import type { NuxtError } from '#app'
import MpLogo from '@marpokat/theme/MpLogo.vue'

const props = defineProps<{ error: NuxtError }>()
const notFound = computed(() => props.error.statusCode === 404)
useSeoMeta({ title: () => (notFound.value ? 'Page not found' : 'Something went wrong'), robots: 'noindex' })
</script>

<template>
  <NuxtLayout name="default">
    <div class="mx-auto flex max-w-md flex-col items-center py-10 text-center">
      <MpLogo class="size-14" decorative />
      <h1 class="mt-4 text-3xl">{{ notFound ? 'This page does not exist' : 'Something went wrong' }}</h1>
      <p class="soft mt-3">
        {{ notFound ? 'The link may be old, or mistyped.' : error.statusMessage || 'Please try again in a moment.' }}
      </p>
      <div class="mt-6 flex flex-wrap justify-center gap-3">
        <button
          v-if="!notFound"
          type="button"
          class="mp-btn mp-btn--primary"
          @click="clearError({ redirect: $route.fullPath })"
        >
          Try again
        </button>
        <button type="button" class="mp-btn mp-btn--ghost" @click="clearError({ redirect: '/' })">
          Go to the home page
        </button>
      </div>
    </div>
  </NuxtLayout>
</template>
