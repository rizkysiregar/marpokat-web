<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ConsoleError, errorMessage } from '@marpokat/console-client'
import BrandMark from '@/components/BrandMark.vue'
import { useSessionStore } from '@/stores/session'
import { safeNext } from '@/safe-next'

const session = useSessionStore()
const route = useRoute()
const router = useRouter()
const email = ref('')
const password = ref('')
const busy = ref(false)
const error = ref('')

async function signIn() {
  busy.value = true
  error.value = ''
  try {
    await session.login(email.value.trim(), password.value)
    await router.replace(safeNext(route.query.next))
  } catch (e) {
    password.value = ''
    // the server refuses a sign in here to anyone who is not a platform administrator (403 forbidden)
    error.value =
      e instanceof ConsoleError && e.status === 403 && e.code === 'forbidden'
        ? 'This account is not a platform administrator.'
        : errorMessage(e)
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <q-layout view="hHh lpR fFf">
    <q-page-container>
      <q-page class="flex flex-center q-pa-md">
        <div class="mp-narrow">
          <div class="column items-center q-mb-lg">
            <BrandMark />
            <h1 class="text-h5 q-mt-md q-mb-none">Sign in to the admin</h1>
            <p class="mp-soft q-mt-sm text-body2">For platform administrators only.</p>
          </div>
          <q-card class="q-pa-md">
            <q-form class="q-gutter-md" @submit.prevent="signIn">
              <q-banner v-if="error" rounded class="bg-negative text-white" role="alert">{{ error }}</q-banner>
              <q-input
                v-model="email"
                outlined
                type="email"
                label="E-mail"
                autocomplete="email"
                maxlength="254"
                :rules="[(v: string) => !!v.trim() || 'Enter your e-mail address.']"
                lazy-rules
              />
              <q-input
                v-model="password"
                outlined
                type="password"
                label="Password"
                autocomplete="current-password"
                :rules="[(v: string) => !!v || 'Enter your password.']"
                lazy-rules
              />
              <q-btn
                type="submit"
                color="primary"
                unelevated
                rounded
                no-caps
                class="full-width"
                :loading="busy"
                label="Sign in"
              />
            </q-form>
          </q-card>
        </div>
      </q-page>
    </q-page-container>
  </q-layout>
</template>
