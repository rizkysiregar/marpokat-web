<script setup lang="ts">
definePageMeta({ middleware: 'guest' })
useSeoMeta({ title: 'Sign in' })

const session = useSessionStore()
const route = useRoute()
const form = useForm(loginSchema, { email: '', password: '' })

async function signIn() {
  const ok = await form.submit((d) => session.login(d.email, d.password))
  if (ok) await navigateTo(safeNext(route.query.next))
  else form.values.password = ''
}
</script>

<template>
  <AuthCard heading="Welcome back" lead="Sign in to manage your projects.">
    <template #above>
      <FormAlert v-if="form.formError.value" class="mb-4">{{ form.formError.value }}</FormAlert>
    </template>
    <form class="space-y-4" novalidate @submit.prevent="signIn">
      <FormField
        v-model="form.values.email"
        name="email"
        label="E-mail"
        type="email"
        autocomplete="email"
        :maxlength="254"
        :error="form.errors.email"
      />
      <FormField
        v-model="form.values.password"
        name="password"
        label="Password"
        type="password"
        autocomplete="current-password"
        :error="form.errors.password"
      />
      <button class="mp-btn mp-btn--primary w-full" :disabled="form.busy.value">
        {{ form.busy.value ? 'Signing in…' : 'Sign in' }}
      </button>
    </form>
    <template #below>
      <p><NuxtLink to="/forgot-password">Forgot your password?</NuxtLink></p>
      <p>New here? <NuxtLink to="/register">Create an account</NuxtLink></p>
    </template>
  </AuthCard>
</template>
