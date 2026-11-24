<!-- The link in the password reset e-mail: /reset-password?token=... (made by the server from CONSOLE_BASE_URL). -->
<script setup lang="ts">
import { unwrap } from '@marpokat/console-client'

useSeoMeta({ title: 'Choose a new password', robots: 'noindex' })

const route = useRoute()
const token = computed(() => (typeof route.query.token === 'string' ? route.query.token : ''))
const form = useForm(resetSchema, { password: '' })
const done = ref(false)

async function change() {
  await form.submit(async (d) => {
    await unwrap(useApi().POST('/auth/reset-password', { body: { token: token.value, password: d.password } }))
    done.value = true
  })
}
</script>

<template>
  <AuthCard :heading="done ? 'Password changed' : 'Choose a new password'">
    <template #above>
      <FormAlert v-if="form.formError.value" class="mb-4">{{ form.formError.value }}</FormAlert>
    </template>
    <div v-if="done" class="text-center">
      <p>Sign in with your new password. Everyone who was signed in with the old one has been signed out.</p>
      <NuxtLink to="/login" class="mp-btn mp-btn--primary mt-5 w-full">Sign in</NuxtLink>
    </div>
    <p v-else-if="!token" class="text-center">
      This link is not complete. Open the link from the e-mail again, or ask for a new one.
    </p>
    <form v-else class="space-y-4" novalidate @submit.prevent="change">
      <FormField
        v-model="form.values.password"
        name="password"
        label="New password"
        type="password"
        autocomplete="new-password"
        hint="At least 10 characters. Everyone signed in with the old one is signed out."
        :error="form.errors.password"
      />
      <button class="mp-btn mp-btn--primary w-full" :disabled="form.busy.value">
        {{ form.busy.value ? 'Changing…' : 'Change password' }}
      </button>
    </form>
    <template #below>
      <p><NuxtLink to="/forgot-password">Ask for a new link</NuxtLink></p>
    </template>
  </AuthCard>
</template>
