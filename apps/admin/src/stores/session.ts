import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import { ConsoleError, unwrap, type Account } from '@marpokat/console-client'
import { api } from '../api'

/** The administrator signed in to this app. The session is an HttpOnly cookie only the server sees. */
export const useSessionStore = defineStore('session', () => {
  const account = ref<Account | null>(null)
  const status = ref<'unknown' | 'signed-in' | 'signed-out'>('unknown')
  let pending: Promise<void> | undefined

  const signedIn = computed(() => status.value === 'signed-in')

  function load(force = false): Promise<void> {
    if (!force && status.value !== 'unknown') return Promise.resolve()
    pending ??= unwrap(api.GET('/me'))
      .then((me) => {
        account.value = me
        status.value = 'signed-in'
      })
      .catch((e) => {
        if (e instanceof ConsoleError && e.status === 401) forget()
        else throw e
      })
      .finally(() => (pending = undefined))
    return pending
  }

  async function login(email: string, password: string) {
    const session = await unwrap(api.POST('/auth/login', { body: { email, password } }))
    account.value = session.account
    status.value = 'signed-in'
  }

  async function logout() {
    try {
      await unwrap(api.POST('/auth/logout'))
    } finally {
      forget()
    }
  }

  function forget() {
    account.value = null
    status.value = 'signed-out'
  }

  return { account, status, signedIn, load, login, logout, forget }
})
