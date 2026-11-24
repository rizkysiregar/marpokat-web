<script setup lang="ts">
import { ConsoleError, unwrap } from '@marpokat/console-client'

definePageMeta({ middleware: 'guest' })
useSeoMeta({ title: 'Create an account' })

const { config, load } = useSiteConfig()
// sign up can be closed on the server (CONSOLE_REGISTRATION_OPEN); the page says so instead of offering the form
const closed = ref(false)
onMounted(async () => {
  load()
  try {
    const st = await unwrap(useApi().GET('/status'))
    closed.value = st.registration_open === false
  } catch {
    // unknown: offer the form, the server answers if it is closed
  }
})
const form = useForm(registerSchema, { name: '', email: '', password: '' })
const captcha = ref('')
const turnstile = ref<{ reset: () => void }>()
const sentTo = ref('')

async function register() {
  const ok = await form.submit(async (d) => {
    try {
      await unwrap(useApi().POST('/auth/register', { body: { ...d, turnstile_token: captcha.value } }))
    } catch (e) {
      if (e instanceof ConsoleError && e.code === 'registration_closed') closed.value = true
      throw e
    }
    sentTo.value = d.email
  })
  if (!ok) turnstile.value?.reset()
}
</script>

<template>
  <AuthCard v-if="closed" heading="Sign up is closed for now" lead="New accounts cannot be made at the moment.">
    <p class="text-center">
      If you already have an account, you can sign in as usual. Please come back later to create one.
    </p>
    <NuxtLink to="/login" class="mp-btn mp-btn--primary mt-5 w-full">Go to sign in</NuxtLink>
  </AuthCard>
  <AuthCard v-else-if="sentTo" heading="Check your e-mail">
    <p class="text-center">
      If <strong class="break-all">{{ sentTo }}</strong> can be used, a message with a link to confirm it is on its way.
      The link works for 24 hours.
    </p>
    <NuxtLink to="/login" class="mp-btn mp-btn--primary mt-5 w-full">Go to sign in</NuxtLink>
  </AuthCard>
  <AuthCard v-else heading="Create your account" lead="Free while you build. No card needed.">
    <template #above>
      <FormAlert v-if="form.formError.value" class="mb-4">{{ form.formError.value }}</FormAlert>
    </template>
    <form class="space-y-4" novalidate @submit.prevent="register">
      <FormField
        v-model="form.values.name"
        name="name"
        label="Your name"
        autocomplete="name"
        :maxlength="100"
        :error="form.errors.name"
      />
      <FormField
        v-model="form.values.email"
        name="email"
        label="E-mail"
        type="email"
        autocomplete="email"
        :maxlength="254"
        hint="We send a link to confirm it."
        :error="form.errors.email"
      />
      <FormField
        v-model="form.values.password"
        name="password"
        label="Password"
        type="password"
        autocomplete="new-password"
        hint="At least 10 characters."
        :error="form.errors.password"
      />
      <TurnstileWidget ref="turnstile" v-model="captcha" :site-key="config?.turnstileSiteKey ?? ''" />
      <p class="hint">
        By creating an account you agree to the <NuxtLink to="/terms">Terms</NuxtLink> and the
        <NuxtLink to="/privacy">Privacy Policy</NuxtLink>.
      </p>
      <button class="mp-btn mp-btn--primary w-full" :disabled="form.busy.value">
        {{ form.busy.value ? 'Creating your account…' : 'Create account' }}
      </button>
    </form>
    <template #below>
      <p>Already have an account? <NuxtLink to="/login">Sign in</NuxtLink></p>
    </template>
  </AuthCard>
</template>
