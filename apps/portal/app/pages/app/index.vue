<script setup lang="ts">
import MpLogo from '@marpokat/theme/MpLogo.vue'
import { ChevronRight, Plus } from 'lucide-vue-next'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { useQuery } from '@tanstack/vue-query'

definePageMeta({ layout: 'dashboard', middleware: 'auth' })
useSeoMeta({ title: 'Projects' })

const session = useSessionStore()
const { data, isPending, error } = useQuery({
  queryKey: ['projects'],
  queryFn: async () => (await unwrap(useApi().GET('/projects'))).projects ?? [],
})
const canCreate = computed(() => (session.account?.email_verified ?? false) && !session.account?.delete_after)
</script>

<template>
  <div>
    <PageHeader title="Projects" subtitle="Each project is one app: its own API key, users and conversations.">
      <template #actions>
        <NuxtLink v-if="canCreate" to="/app/projects/new" class="mp-btn mp-btn--primary">
          <Plus :size="18" aria-hidden="true" /> New project
        </NuxtLink>
      </template>
    </PageHeader>

    <div v-if="isPending" class="grid gap-3" aria-busy="true">
      <div v-for="n in 2" :key="n" class="ws-section h-20 animate-pulse" />
    </div>
    <FormAlert v-else-if="error">{{ errorMessage(error) }}</FormAlert>

    <div v-else-if="!data?.length" class="ws-section flex flex-col items-center px-6 py-14 text-center">
      <MpLogo class="size-16" decorative />
      <h2 class="mt-5 text-xl">No projects yet</h2>
      <p class="soft mt-2 max-w-sm text-sm">
        Create a project to get an API key for your app and a secret for your backend.
      </p>
      <NuxtLink v-if="canCreate" to="/app/projects/new" class="mp-btn mp-btn--primary mt-6">
        <Plus :size="18" aria-hidden="true" /> Create your first project
      </NuxtLink>
    </div>

    <ul v-else class="ws-section divide-y divide-mp-line">
      <li v-for="project in data" :key="project.id">
        <NuxtLink
          :to="`/app/projects/${project.id}`"
          class="flex items-center gap-4 px-5 py-4 no-underline hover:bg-mp-surface-2 hover:no-underline"
        >
          <AppAvatar :name="project.name" class="size-11 text-base" />
          <span class="min-w-0 flex-1">
            <span class="flex flex-wrap items-center gap-2">
              <span class="font-display text-lg font-bold text-mp-ink">{{ project.name }}</span>
              <EnvironmentChip :env="project.environment" />
              <ProjectStatus
                :disabled="project.disabled"
                :delete-after="project.delete_after"
                :suspended="project.suspended"
              />
            </span>
            <span class="soft mt-0.5 block truncate text-sm">
              {{ project.slug }} · created {{ shortDate(project.created_at) }}
              <template v-if="project.push_configured"> · push on</template>
            </span>
          </span>
          <ChevronRight :size="20" class="text-mp-soft" aria-hidden="true" />
        </NuxtLink>
      </li>
    </ul>
  </div>
</template>
