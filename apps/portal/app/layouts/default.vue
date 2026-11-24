<!-- The public pages: header with docs and sign in, footer with the legal links. -->
<script setup lang="ts">
const session = useSessionStore()
const route = useRoute()
onMounted(() => session.load().catch(() => {}))
const year = new Date().getFullYear()
</script>

<template>
  <div class="flex min-h-dvh flex-col">
    <header class="border-b border-mp-line bg-mp-surface/80 backdrop-blur">
      <nav class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3" aria-label="Main">
        <AppBrand />
        <div class="flex items-center gap-2 sm:gap-4">
          <NuxtLink to="/docs" class="nav-link" :aria-current="route.path.startsWith('/docs') ? 'page' : undefined"
            >Docs</NuxtLink
          >
          <ThemeToggle />
          <!-- who is signed in is only known in the browser: the page as built shows the signed-out links -->
          <ClientOnly>
            <NuxtLink v-if="session.signedIn" to="/app" class="mp-btn mp-btn--primary">Dashboard</NuxtLink>
            <template v-else>
              <NuxtLink
                to="/login"
                class="nav-link hidden sm:inline"
                :aria-current="route.path === '/login' ? 'page' : undefined"
                >Sign in</NuxtLink
              >
              <NuxtLink to="/register" class="mp-btn mp-btn--primary">Get started</NuxtLink>
            </template>
            <template #fallback>
              <NuxtLink to="/login" class="nav-link hidden sm:inline">Sign in</NuxtLink>
              <NuxtLink to="/register" class="mp-btn mp-btn--primary">Get started</NuxtLink>
            </template>
          </ClientOnly>
        </div>
      </nav>
    </header>
    <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-10">
      <slot />
    </main>
    <footer class="border-t border-mp-line py-8">
      <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 text-sm text-mp-soft">
        <AppBrand />
        <nav class="flex flex-wrap items-center gap-x-5 gap-y-1" aria-label="Legal">
          <NuxtLink to="/terms" class="soft">Terms</NuxtLink>
          <NuxtLink to="/privacy" class="soft">Privacy</NuxtLink>
          <span>© {{ year }} Marpokat</span>
        </nav>
      </div>
    </footer>
  </div>
</template>
