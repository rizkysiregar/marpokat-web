<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuasar } from 'quasar'
import BrandMark from '@/components/BrandMark.vue'
import UserAvatar from '@/components/UserAvatar.vue'
import { useSessionStore } from '@/stores/session'
import { loadConfig } from '@/config'
import { toggleDark } from '@/theme'

const session = useSessionStore()
const router = useRouter()
const route = useRoute()
const $q = useQuasar()
const drawer = ref(false)
const portalUrl = ref('')
const search = ref('')
onMounted(async () => (portalUrl.value = (await loadConfig()).portalUrl))

const links = [
  { to: '/', label: 'Overview', icon: 'space_dashboard' },
  { to: '/accounts', label: 'Accounts', icon: 'group' },
  { to: '/projects', label: 'Projects', icon: 'apps' },
  { to: '/audit', label: 'Audit log', icon: 'policy' },
]
// a section stays lit on its detail pages (/accounts/:id under Accounts)
const isActive = (to: string) =>
  to === '/' ? route.path === '/' : route.path === to || route.path.startsWith(`${to}/`)

function find() {
  const q = search.value.trim()
  router.push({ name: 'accounts', query: q ? { q } : {} })
}

async function signOut() {
  await session.logout().catch(() => {})
  await router.replace({ name: 'login' })
}

// the session ended elsewhere (signed out, disabled, demoted): back to sign in
watch(
  () => session.status,
  (s) => {
    if (s === 'signed-out') router.replace({ name: 'login', query: { next: route.fullPath } })
  },
)
</script>

<template>
  <q-layout view="hHh Lpr lFf">
    <q-header class="mp-topbar">
      <q-toolbar class="q-py-sm q-gutter-x-sm">
        <q-btn flat round dense icon="menu" aria-label="Menu" class="lt-md" @click="drawer = !drawer" />
        <router-link to="/" class="mp-plain-link"><BrandMark /></router-link>
        <q-space />
        <q-form class="gt-xs" @submit.prevent="find">
          <q-input
            v-model="search"
            dense
            outlined
            borderless
            class="mp-search"
            placeholder="Search accounts by e-mail or name"
          >
            <template #prepend><q-icon name="search" /></template>
          </q-input>
        </q-form>
        <q-space />
        <q-btn
          flat
          round
          dense
          :icon="$q.dark.isActive ? 'light_mode' : 'dark_mode'"
          :aria-label="$q.dark.isActive ? 'Light mode' : 'Dark mode'"
          @click="toggleDark"
        />
        <q-btn v-if="session.account" flat round dense :aria-label="`Signed in as ${session.account.email}`">
          <UserAvatar :name="session.account.name" size="sm" />
          <q-menu anchor="bottom right" self="top right" class="q-pa-sm">
            <div class="q-pa-sm">
              <div class="text-weight-bold">{{ session.account.name }}</div>
              <div class="mp-soft text-caption">{{ session.account.email }}</div>
            </div>
            <q-separator spaced />
            <q-list dense>
              <q-item v-if="portalUrl" v-close-popup clickable :href="portalUrl">
                <q-item-section avatar><q-icon name="open_in_new" /></q-item-section>
                <q-item-section>Open the portal</q-item-section>
              </q-item>
              <q-item v-close-popup clickable @click="signOut">
                <q-item-section avatar><q-icon name="logout" /></q-item-section>
                <q-item-section>Sign out</q-item-section>
              </q-item>
            </q-list>
          </q-menu>
        </q-btn>
      </q-toolbar>
    </q-header>

    <q-drawer v-model="drawer" show-if-above :width="248" :breakpoint="1024">
      <q-list class="q-pt-md">
        <q-item
          v-for="l in links"
          :key="l.to"
          :to="l.to"
          clickable
          class="mp-nav-item"
          :class="{ 'mp-nav-item--active': isActive(l.to) }"
          active-class="mp-none"
          exact-active-class="mp-none"
          :aria-current="isActive(l.to) ? 'page' : undefined"
        >
          <q-item-section avatar><q-icon :name="l.icon" /></q-item-section>
          <q-item-section>{{ l.label }}</q-item-section>
        </q-item>
      </q-list>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>
