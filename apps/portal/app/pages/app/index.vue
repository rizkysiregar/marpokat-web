<script setup lang="ts">
import MpLogo from '@marpokat/theme/MpLogo.vue'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { useQuery } from '@tanstack/vue-query'

definePageMeta({ layout: 'dashboard', middleware: 'auth' })
useSeoMeta({ title: 'Projects' })

const { data, isPending, error } = useQuery({
  queryKey: ['projects'],
  queryFn: async () => (await unwrap(useApi().GET('/projects'))).projects ?? [],
})
</script>

<template>
  <div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <h1 class="text-3xl">Projects</h1>
      <NuxtLink to="/app/projects/new" class="mp-btn mp-btn--primary">New project</NuxtLink>
    </div>

    <p v-if="isPending" class="soft mt-6">Loading your projects…</p>
    <FormAlert v-else-if="error" class="mt-6">{{ errorMessage(error) }}</FormAlert>
    <div v-else-if="!data?.length" class="card card--raised mt-6 flex flex-col items-center py-12 text-center">
      <MpLogo class="size-14" decorative />
      <h2 class="mt-4 text-xl">No projects yet</h2>
      <p class="soft mt-2 max-w-sm text-sm">A project is one app with its own API key, users and conversations.</p>
      <NuxtLink to="/app/projects/new" class="mp-btn mp-btn--primary mt-5">Create your first project</NuxtLink>
    </div>
    <ul v-else class="mt-6 grid gap-4 sm:grid-cols-2">
      <li v-for="project in data" :key="project.id">
        <div class="card block">
          <span class="flex items-start justify-between gap-2">
            <span class="font-display text-lg font-bold text-mp-ink">{{ project.name }}</span>
            <span v-if="project.disabled" class="mp-badge mp-badge--danger">Off</span>
            <span v-else class="mp-badge mp-badge--soft">Active</span>
          </span>
          <span class="soft mt-1 block text-sm">{{ project.slug }}</span>
          <span class="mt-4 block truncate font-mono text-xs text-mp-soft">{{ project.api_key }}</span>
        </div>
      </li>
    </ul>
  </div>
</template>
