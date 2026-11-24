<!-- The link in the confirmation e-mail: /verify-email?token=... It is spent on arrival. -->
<script setup lang="ts">
import { unwrap } from '@marpokat/console-client'

useSeoMeta({ title: 'E-mail confirmation', robots: 'noindex' })

const route = useRoute()
const session = useSessionStore()
const state = ref<'checking' | 'ok' | 'failed'>('checking')

onMounted(async () => {
  const token = typeof route.query.token === 'string' ? route.query.token : ''
  try {
    if (!token) throw new Error('no token')
    await unwrap(useApi().POST('/auth/verify-email', { body: { token } }))
    state.value = 'ok'
    if (session.signedIn) await session.load(true).catch(() => {})
  } catch {
    state.value = 'failed'
  }
})
</script>

<template>
  <AuthCard
    :heading="state === 'checking' ? 'Confirming…' : state === 'ok' ? 'E-mail confirmed' : 'This link does not work'"
  >
    <p v-if="state === 'checking'" class="text-center">One moment.</p>
    <template v-else-if="state === 'ok'">
      <p class="text-center">Thank you. You can create projects now.</p>
      <NuxtLink to="/app" class="mp-btn mp-btn--primary mt-5 w-full">Go to your projects</NuxtLink>
    </template>
    <template v-else>
      <p class="text-center">It was already used, or it is older than 24 hours. Sign in and ask for a new one.</p>
      <NuxtLink to="/login" class="mp-btn mp-btn--primary mt-5 w-full">Sign in</NuxtLink>
    </template>
  </AuthCard>
</template>
