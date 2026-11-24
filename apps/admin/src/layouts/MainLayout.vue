<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import BrandMark from '@/components/BrandMark.vue'
import { useSessionStore } from '@/stores/session'
import { loadConfig } from '@/config'
import { toggleDark } from '@/theme'

const session = useSessionStore()
const router = useRouter()
const drawer = ref(false)
const portalUrl = ref('')
onMounted(async () => (portalUrl.value = (await loadConfig()).portalUrl))

const links = [
  { to: '/', label: 'Overview', icon: 'insights' },
  { to: '/accounts', label: 'Accounts', icon: 'group' },
  { to: '/projects', label: 'Projects', icon: 'apps' },
]

async function signOut() {
  await session.logout().catch(() => {})
  await router.replace({ name: 'login' })
}

// the session ended elsewhere (signed out, disabled): back to sign in
watch(
  () => session.status,
  (s) => {
    if (s === 'signed-out') router.replace({ name: 'login', query: { next: router.currentRoute.value.fullPath } })
  },
)
</script>

<template>
  <q-layout view="hHh Lpr lFf">
    <q-header class="mp-rail">
      <q-toolbar>
        <q-btn flat round dense icon="menu" aria-label="Menu" class="lt-md" @click="drawer = !drawer" />
        <router-link to="/" class="mp-plain-link"><BrandMark /></router-link>
        <q-space />
        <q-btn flat round dense icon="dark_mode" aria-label="Light or dark" @click="toggleDark" />
        <span v-if="session.account" class="gt-sm q-mx-sm text-body2">{{ session.account.email }}</span>
        <q-btn flat no-caps rounded label="Sign out" @click="signOut" />
      </q-toolbar>
    </q-header>

    <q-drawer v-model="drawer" show-if-above :width="220" :breakpoint="1024" bordered>
      <q-list padding>
        <q-item v-for="l in links" :key="l.to" v-ripple :to="l.to" exact clickable active-class="text-primary">
          <q-item-section avatar><q-icon :name="l.icon" /></q-item-section>
          <q-item-section>{{ l.label }}</q-item-section>
        </q-item>
        <q-separator spaced />
        <q-item v-if="portalUrl" :href="portalUrl" clickable>
          <q-item-section avatar><q-icon name="open_in_new" /></q-item-section>
          <q-item-section>Portal</q-item-section>
        </q-item>
      </q-list>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>
  </q-layout>
</template>
