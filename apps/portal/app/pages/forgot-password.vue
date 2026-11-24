<script setup lang="ts">
import { unwrap } from '@marpokat/console-client'

useSeoMeta({ title: 'Forgot your password' })

const { config, load } = useSiteConfig()
onMounted(() => load())
const form = useForm(forgotSchema, { email: '' })
const captcha = ref('')
const turnstile = ref<{ reset: () => void }>()
const sent = ref(false)

async function send() {
  const ok = await form.submit(async (d) => {
    await unwrap(useApi().POST('/auth/forgot-password', { body: { email: d.email, turnstile_token: captcha.value } }))
    sent.value = true
  })
  if (!ok) turnstile.value?.reset()
}
</script>

<template>
  <AuthCard
    heading="Forgot your password?"
    :lead="sent ? undefined : 'Enter your e-mail and we send a link to choose a new one.'"
  >
    <template #above>
      <FormAlert v-if="form.formError.value" class="mb-4">{{ form.formError.value }}</FormAlert>
    </template>
    <div v-if="sent" class="text-center">
      <p>
        If an account uses <strong class="break-all">{{ form.values.email }}</strong>, a link to choose a new password
        is on its way. It works for one hour.
      </p>
    </div>
    <form v-else class="space-y-4" novalidate @submit.prevent="send">
      <FormField
        v-model="form.values.email"
        name="email"
        label="E-mail"
        type="email"
        autocomplete="email"
        :maxlength="254"
        :error="form.errors.email"
      />
      <TurnstileWidget ref="turnstile" v-model="captcha" :site-key="config?.turnstileSiteKey ?? ''" />
      <button class="mp-btn mp-btn--primary w-full" :disabled="form.busy.value">
        {{ form.busy.value ? 'Sending…' : 'Send the link' }}
      </button>
    </form>
    <template #below>
      <p><NuxtLink to="/login">Back to sign in</NuxtLink></p>
    </template>
  </AuthCard>
</template>
