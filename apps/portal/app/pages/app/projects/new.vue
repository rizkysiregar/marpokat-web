<script setup lang="ts">
import { unwrap, type ProjectWithSecret } from '@marpokat/console-client'
import { useQueryClient } from '@tanstack/vue-query'

definePageMeta({ layout: 'dashboard', middleware: 'auth' })
const back = { to: '/app', label: 'Projects' }
useSeoMeta({ title: 'New project' })

const queryClient = useQueryClient()
const form = useForm(projectSchema, { name: '' })
const environment = ref('')
// the secret is in memory only, on this page: it is shown once and gone when the page is left
const created = ref<ProjectWithSecret | null>(null)
const copied = ref('')

async function create() {
  await form.submit(async (d) => {
    created.value = await unwrap(
      useApi().POST('/projects', { body: { name: d.name, environment: environment.value as never } }),
    )
    await queryClient.invalidateQueries({ queryKey: ['projects'] })
  })
}

async function copy(what: 'key' | 'secret', text: string) {
  await navigator.clipboard.writeText(text)
  copied.value = what
  setTimeout(() => (copied.value = ''), 2000)
}
</script>

<template>
  <div class="mx-auto max-w-xl">
    <template v-if="created">
      <h1 class="text-3xl">{{ created.name }} is ready</h1>
      <FormAlert tone="warn" class="mt-4">
        Copy the secret now and keep it on your backend. It is shown <strong>only this once</strong>; if it is lost,
        make a new one.
      </FormAlert>
      <div class="card card--raised mt-4 space-y-5">
        <div>
          <span class="label">API key (public, goes into your apps)</span>
          <div class="flex gap-2">
            <code class="inline-code min-w-0 flex-1 truncate py-2">{{ created.api_key }}</code>
            <button type="button" class="mp-btn mp-btn--ghost" @click="copy('key', created.api_key)">
              {{ copied === 'key' ? 'Copied' : 'Copy' }}
            </button>
          </div>
        </div>
        <div>
          <span class="label">API secret (private, stays on your backend)</span>
          <div class="flex gap-2">
            <code class="inline-code min-w-0 flex-1 truncate py-2">{{ created.api_secret }}</code>
            <button type="button" class="mp-btn mp-btn--ghost" @click="copy('secret', created.api_secret)">
              {{ copied === 'secret' ? 'Copied' : 'Copy' }}
            </button>
          </div>
        </div>
      </div>
      <div class="mt-6 flex flex-wrap gap-3">
        <NuxtLink :to="`/app/projects/${created.id}`" class="mp-btn mp-btn--primary"
          >I saved it, open the project</NuxtLink
        >
        <NuxtLink to="/docs" class="mp-btn mp-btn--ghost">What next?</NuxtLink>
      </div>
    </template>
    <template v-else>
      <PageHeader
        title="New project"
        subtitle="One project is one app: its own API key, users and conversations."
        :back="back.to"
        :back-label="back.label"
      />
      <FormAlert v-if="form.formError.value" class="mt-4">{{ form.formError.value }}</FormAlert>
      <form class="ws-section mt-4 space-y-4 p-6" novalidate @submit.prevent="create">
        <FormField
          v-model="form.values.name"
          name="name"
          label="Project name"
          :maxlength="100"
          hint="You can change it later."
          :error="form.errors.name"
        />
        <div>
          <label for="new-environment" class="label">Label <span class="soft font-normal">(optional)</span></label>
          <EnvironmentSelect id="new-environment" v-model="environment" />
          <p class="hint">
            Making a project per environment? Label it so you can tell them apart. It changes nothing else.
          </p>
        </div>
        <button class="mp-btn mp-btn--primary" :disabled="form.busy.value">
          {{ form.busy.value ? 'Creating…' : 'Create project' }}
        </button>
      </form>
    </template>
  </div>
</template>
