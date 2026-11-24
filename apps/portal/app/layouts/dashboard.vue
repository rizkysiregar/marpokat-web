<!--
  The signed-in area, Workspace style: a quiet top bar, the navigation on the left (a row of tabs on a phone), the page
  in the middle, short messages (snackbars) at the bottom.
-->
<script setup lang="ts">
import { BookOpen, FolderKanban, LogOut, ShieldCheck, UserRound } from 'lucide-vue-next'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { useQueryClient } from '@tanstack/vue-query'

const session = useSessionStore()
const route = useRoute()
const { config, load } = useSiteConfig()
onMounted(() => load())
useHead({ meta: [{ name: 'robots', content: 'noindex, nofollow' }] })

const nav = computed(() => [
  {
    to: '/app',
    label: 'Projects',
    icon: FolderKanban,
    active: route.path === '/app' || route.path.startsWith('/app/projects'),
  },
  { to: '/app/account', label: 'Account', icon: UserRound, active: route.path.startsWith('/app/account') },
  { to: '/docs', label: 'Docs', icon: BookOpen, active: false },
])

const signingOut = ref(false)
async function signOut() {
  signingOut.value = true
  await session.logout().catch(() => {})
  await navigateTo('/login')
}

// the account is being deleted (by its owner, marpokat PLAN D80): say when, offer to restore it
const queryClient = useQueryClient()
const restoring = ref(false)
async function restoreAccount() {
  restoring.value = true
  try {
    session.account = await unwrap(useApi().POST('/me/restore'))
    queryClient.invalidateQueries()
  } catch (e) {
    resend.error = errorMessage(e)
  } finally {
    restoring.value = false
  }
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
    <header class="sticky top-0 z-30 border-b border-mp-line bg-mp-bg/90 backdrop-blur">
      <div class="flex h-16 items-center gap-3 px-4 lg:px-6">
        <AppBrand to="/app" />
        <div class="ml-auto flex items-center gap-2">
          <ThemeToggle />
          <NuxtLink
            v-if="session.account"
            to="/app/account"
            class="flex items-center gap-2 rounded-full py-1 pr-3 pl-1 no-underline hover:bg-mp-surface-2 hover:no-underline"
            :aria-label="`Your account, ${session.account.email}`"
          >
            <AppAvatar :name="session.account.name" class="size-[34px] text-xs" />
            <span class="hidden max-w-[14rem] truncate text-sm text-mp-ink md:inline">{{ session.account.email }}</span>
          </NuxtLink>
        </div>
      </div>
      <!-- phone: the navigation as tabs under the bar -->
      <nav class="flex gap-1 overflow-x-auto px-3 pb-2 lg:hidden" aria-label="Main">
        <NuxtLink
          v-for="item in nav"
          :key="item.to"
          :to="item.to"
          class="ws-nav-item h-9 shrink-0"
          :aria-current="item.active ? 'page' : undefined"
        >
          <component :is="item.icon" :size="18" aria-hidden="true" />{{ item.label }}
        </NuxtLink>
      </nav>
    </header>

    <div class="lg:grid lg:grid-cols-[256px_minmax(0,1fr)]">
      <aside class="hidden lg:block">
        <nav class="sticky top-16 flex flex-col gap-1 p-3" aria-label="Main">
          <NuxtLink
            v-for="item in nav"
            :key="item.to"
            :to="item.to"
            class="ws-nav-item"
            :aria-current="item.active ? 'page' : undefined"
          >
            <component :is="item.icon" :size="20" aria-hidden="true" />{{ item.label }}
          </NuxtLink>
          <a v-if="session.account?.is_platform_admin && config?.adminUrl" :href="config.adminUrl" class="ws-nav-item">
            <ShieldCheck :size="20" aria-hidden="true" />Admin
          </a>
          <button type="button" class="ws-nav-item mt-4 w-full text-left" :disabled="signingOut" @click="signOut">
            <LogOut :size="20" aria-hidden="true" />{{ signingOut ? 'Signing out…' : 'Sign out' }}
          </button>
        </nav>
      </aside>

      <main class="mx-auto w-full max-w-5xl px-4 py-6 lg:px-8 lg:py-8">
        <div
          v-if="session.account?.delete_after"
          role="alert"
          class="alert alert--error mb-6 flex-wrap items-center justify-between"
        >
          <span class="min-w-0 flex-1">
            Your account is deleted. It is removed for good with all its projects on
            <strong>{{ dateTime(session.account.delete_after) }}</strong> ({{
              relativeTime(session.account.delete_after)
            }}). Your projects are stopped until then.
          </span>
          <button type="button" class="mp-btn mp-btn--primary" :disabled="restoring" @click="restoreAccount">
            {{ restoring ? 'Restoring…' : 'Restore my account' }}
          </button>
        </div>
        <div
          v-if="session.account && !session.account.email_verified"
          role="alert"
          class="alert alert--warn mb-6 flex-wrap items-center justify-between"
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
        <!-- phone: sign out at the end of the page -->
        <div class="mt-10 border-t border-mp-line pt-6 lg:hidden">
          <button type="button" class="mp-btn mp-btn--ghost" :disabled="signingOut" @click="signOut">
            <LogOut :size="16" aria-hidden="true" />{{ signingOut ? 'Signing out…' : 'Sign out' }}
          </button>
        </div>
      </main>
    </div>
    <SnackbarHost />
  </div>
</template>
