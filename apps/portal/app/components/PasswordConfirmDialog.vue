<!--
  Asks the account password before something that cannot be undone (rotate the secret, switch a project off, remove
  push credentials). The server checks it (marpokat PLAN D65); this only collects it and shows the answer.
-->
<script setup lang="ts">
import { ConsoleError, errorMessage } from '@marpokat/console-client'

const open = defineModel<boolean>('open', { required: true })
const props = defineProps<{
  title: string
  description: string
  confirmLabel: string
  danger?: boolean
  action: (password: string) => Promise<void>
}>()

const password = ref('')
const error = ref('')
const busy = ref(false)

watch(open, (o) => {
  if (o) {
    password.value = ''
    error.value = ''
  }
})

async function confirm() {
  if (!password.value) {
    error.value = 'Enter your password.'
    return
  }
  busy.value = true
  error.value = ''
  try {
    await props.action(password.value)
    open.value = false
  } catch (e) {
    error.value =
      e instanceof ConsoleError && e.code === 'wrong_password' ? 'That password is not right.' : errorMessage(e)
    password.value = ''
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <AppDialog v-model:open="open" :title="title" :description="description">
    <form class="space-y-4" novalidate @submit.prevent="confirm">
      <FormField
        v-model="password"
        name="confirm-password"
        label="Your password"
        type="password"
        autocomplete="current-password"
        :error="error"
      />
      <div class="flex justify-end gap-2">
        <button type="button" class="mp-btn mp-btn--ghost" :disabled="busy" @click="open = false">Cancel</button>
        <button class="mp-btn" :class="danger ? 'mp-btn--danger' : 'mp-btn--primary'" :disabled="busy">
          {{ busy ? 'Working…' : confirmLabel }}
        </button>
      </div>
    </form>
  </AppDialog>
</template>
