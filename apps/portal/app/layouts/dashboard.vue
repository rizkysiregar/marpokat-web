<!-- The signed-in area. The top bar is the "rail" of the theme: the dark skin of the avocado. -->
<script setup lang="ts">
import { errorMessage, unwrap } from '@marpokat/console-client'

const session = useSessionStore()
const route = useRoute()
const { config, load } = useSiteConfig()
onMounted(() => load())
useHead({ meta: [{ name: 'robots', content: 'noindex, nofollow' }] })

const signingOut = ref(false)
async function signOut() {
  signingOut.value = true
  await session.logout().catch(() => {})
  await navigateTo('/login')
}

const resend = reactive({ busy: false, done: false, error: '' })
async function resendVerification() {
  resend.busy = true
  resend.error = ''
  try {
    await unwrap(useApi().POST('/auth/resend-verification'))
    resend.done = true
  } catch (e) {
    resend.error = errorMessage(e)
  } finally {
    resend.busy = false
  }
}

// the session ended somewhere else (signed out, password changed, account disabled): back to sign in
watch(
  () => session.status,
  (s) => {
    if (s === 'signed-out') navigateTo({ path: '/login', query: { next: route.fullPath } })
  },
)
</script>

<template>
  <div class="min-h-dvh">
    <header class="bg-mp-skin text-mp-on-skin">
      <nav class="mx-auto flex max-w-5xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3" aria-label="Main">
        <div class="order-1"><AppBrand to="/app" onskin /></div>
        <div
          class="order-3 flex w-full flex-wrap items-center gap-1 sm:order-2 sm:ml-2 sm:w-auto sm:border-l sm:border-mp-on-skin/25 sm:pl-3"
        >
          <NuxtLink to="/app" class="bar-link" :aria-current="route.path.startsWith('/app') ? 'page' : undefined"
            >Projects</NuxtLink
          >
          <NuxtLink to="/docs" class="bar-link">Docs</NuxtLink>
          <a v-if="session.account?.is_platform_admin && config?.adminUrl" :href="config.adminUrl" class="bar-link"
            >Admin</a
          >
        </div>
        <div class="order-2 ml-auto flex items-center gap-2 text-sm sm:order-3">
          <ThemeToggle onskin />
          <span v-if="session.account" class="flex items-center gap-2">
            <AppAvatar :name="session.account.name" :tone="1" class="size-[34px] text-xs" />
            <span class="hidden max-w-[12rem] truncate text-mp-on-skin/80 md:inline">{{ session.account.email }}</span>
          </span>
          <button type="button" class="mp-btn mp-btn--onskin" :disabled="signingOut" @click="signOut">
            {{ signingOut ? 'Signing out…' : 'Sign out' }}
          </button>
        </div>
      </nav>
    </header>
    <main class="mx-auto max-w-5xl px-4 py-8">
      <div
        v-if="session.account && !session.account.email_verified"
        role="alert"
        class="alert alert--warn mb-4 flex-wrap items-center justify-between"
      >
        <span class="min-w-0 flex-1">
          <template v-if="resend.done"
            >A new link is on its way to <strong>{{ session.account.email }}</strong>.</template
          >
          <template v-else
            >Confirm your e-mail address to create projects. We sent a link to
            <strong>{{ session.account.email }}</strong>.</template
          >
          <template v-if="resend.error"> {{ resend.error }}</template>
        </span>
        <button
          v-if="!resend.done"
          type="button"
          class="mp-btn mp-btn--ghost"
          :disabled="resend.busy"
          @click="resendVerification"
        >
          {{ resend.busy ? 'Sending…' : 'Send it again' }}
        </button>
      </div>
      <slot />
    </main>
  </div>
</template>
