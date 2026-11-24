<!--
  The account. Can change: the name, the password (which signs out every other session). Cannot change here: the
  e-mail address (it is the identity; the API has no way to change it yet).
-->
<script setup lang="ts">
import { Laptop, ShieldAlert } from 'lucide-vue-next'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { useQuery, useQueryClient } from '@tanstack/vue-query'

definePageMeta({ layout: 'dashboard', middleware: 'auth' })
useSeoMeta({ title: 'Account' })

const api = useApi()
const session = useSessionStore()
const queryClient = useQueryClient()
const { show } = useSnackbar()

const { data: sessions, isPending: sessionsPending } = useQuery({
  queryKey: ['me', 'sessions'],
  queryFn: async () => (await unwrap(api.GET('/me/sessions'))).sessions ?? [],
})
// delete the account (always after the grace period, marpokat PLAN D80)
const deleteOpen = ref(false)
const del = reactive({ confirm: '', password: '', confirmError: '', error: '', busy: false })
function openDelete() {
  Object.assign(del, { confirm: '', password: '', confirmError: '', error: '', busy: false })
  deleteOpen.value = true
}
async function deleteAccount() {
  del.confirmError = del.error = ''
  if (del.confirm.trim().toLowerCase() !== session.account?.email.toLowerCase())
    return (del.confirmError = 'Type your e-mail exactly.')
  if (!del.password) return (del.error = 'Enter your password.')
  del.busy = true
  try {
    session.account = await unwrap(api.DELETE('/me', { body: { confirm: del.confirm.trim(), password: del.password } }))
    deleteOpen.value = false
    queryClient.invalidateQueries()
    show('Your account is deleted. You can restore it until it is removed for good.')
  } catch (e) {
    del.error = (e as { code?: string }).code === 'wrong_password' ? 'That password is not right.' : errorMessage(e)
    del.password = ''
  } finally {
    del.busy = false
  }
}

// sign out one device (a lost laptop, a shared computer); the other sessions stay
const ending = ref<string | null>(null)
async function endSession(id: string) {
  ending.value = id
  try {
    await unwrap(api.DELETE('/me/sessions/{session_id}', { params: { path: { session_id: id } } }))
    queryClient.setQueryData<typeof sessions.value>(['me', 'sessions'], (old) => old?.filter((s) => s.id !== id))
    queryClient.invalidateQueries({ queryKey: ['me', 'audit'] })
    show('That session is signed out')
  } catch (e) {
    show(errorMessage(e), 'error')
  } finally {
    ending.value = null
  }
}

const { data: events, isPending: eventsPending } = useQuery({
  queryKey: ['me', 'audit'],
  queryFn: async () => (await unwrap(api.GET('/me/audit', { params: { query: { limit: 50 } } }))).events ?? [],
})

// --- name
const editingName = ref(false)
const nameForm = useForm(nameSchema, { name: '' })
function startRename() {
  nameForm.values.name = session.account?.name ?? ''
  nameForm.clearErrors()
  editingName.value = true
}
async function saveName() {
  const ok = await nameForm.submit(async (d) => {
    session.account = await unwrap(api.PATCH('/me', { body: { name: d.name } }))
  })
  if (ok) {
    editingName.value = false
    show('Name saved')
  }
}

// --- password
const passwordOpen = ref(false)
const pwForm = useForm(
  passwordChangeSchema,
  { current: '', next: '', repeat: '' },
  {
    fields: { current_password: 'current', new_password: 'next' },
    codes: { wrong_password: { field: 'current', message: 'That is not your current password.' } },
  },
)
function openPassword() {
  Object.assign(pwForm.values, { current: '', next: '', repeat: '' })
  pwForm.clearErrors()
  passwordOpen.value = true
}
async function changePassword() {
  const ok = await pwForm.submit(async (d) => {
    await unwrap(api.PUT('/me/password', { body: { current_password: d.current, new_password: d.next } }))
  })
  if (ok) {
    passwordOpen.value = false
    show('Password changed. Every other session was signed out.')
    queryClient.invalidateQueries({ queryKey: ['me'] })
  } else {
    pwForm.values.current = ''
  }
}
</script>

<template>
  <div>
    <PageHeader title="Account" subtitle="Your profile, your password, and where you are signed in." />

    <div v-if="session.account" class="space-y-6">
      <section class="ws-section flex flex-wrap items-center gap-5 p-6">
        <AppAvatar :name="session.account.name" class="size-16 text-xl" />
        <div class="min-w-0">
          <h2 class="text-2xl">{{ session.account.name }}</h2>
          <p class="soft">{{ session.account.email }}</p>
          <p class="soft mt-1 text-sm">Member since {{ shortDate(session.account.created_at) }}</p>
        </div>
      </section>

      <SettingsSection title="Profile">
        <SettingsRow label="Name" hint="Shown in the dashboard and in e-mails to you.">
          <FormField
            v-if="editingName"
            v-model="nameForm.values.name"
            name="account-name"
            label="Your name"
            autocomplete="name"
            :maxlength="100"
            :error="nameForm.errors.name || nameForm.formError.value"
          />
          <span v-else>{{ session.account.name }}</span>
          <template #action>
            <template v-if="editingName">
              <button type="button" class="mp-btn mp-btn--ghost" @click="editingName = false">Cancel</button>
              <button type="button" class="mp-btn mp-btn--primary" :disabled="nameForm.busy.value" @click="saveName">
                {{ nameForm.busy.value ? 'Saving…' : 'Save' }}
              </button>
            </template>
            <button v-else type="button" class="mp-btn mp-btn--ghost" @click="startRename">Edit</button>
          </template>
        </SettingsRow>
        <SettingsRow label="E-mail" hint="Your sign in. It cannot be changed here.">
          <span class="flex flex-wrap items-center gap-2">
            {{ session.account.email }}
            <span class="ws-chip" :class="session.account.email_verified ? 'ws-chip--on' : 'ws-chip--off'">
              {{ session.account.email_verified ? 'Confirmed' : 'Not confirmed' }}
            </span>
          </span>
        </SettingsRow>
      </SettingsSection>

      <SettingsSection title="Security">
        <SettingsRow label="Password" hint="Changing it signs you out everywhere else.">
          <span class="soft">••••••••••</span>
          <template #action
            ><button type="button" class="mp-btn mp-btn--ghost" @click="openPassword">Change</button></template
          >
        </SettingsRow>
      </SettingsSection>

      <SettingsSection
        title="Where you are signed in"
        description="A session ends after 12 hours without use, and after 30 days in any case."
      >
        <div v-if="sessionsPending" class="ws-row soft text-sm">Loading…</div>
        <div v-for="s in sessions" :key="s.id" class="ws-row">
          <div class="ws-row__label flex items-center gap-3">
            <Laptop :size="20" class="text-mp-soft" aria-hidden="true" />
            <span>
              {{ describeUserAgent(s.user_agent ?? '') }}
              <span v-if="s.current" class="ws-chip ws-chip--on ml-1 align-middle">This device</span>
              <span v-if="s.scope === 'admin'" class="ws-chip ml-1 align-middle">Admin</span>
            </span>
          </div>
          <div class="soft min-w-0 text-sm">
            {{ s.ip || 'unknown address' }} · active {{ relativeTime(s.last_seen_at ?? '') }} · signed in
            {{ shortDate(s.created_at ?? '') }}
          </div>
          <div v-if="!s.current" class="flex md:justify-end">
            <button type="button" class="mp-btn mp-btn--ghost" :disabled="ending === s.id" @click="endSession(s.id!)">
              {{ ending === s.id ? 'Signing out…' : 'Sign out' }}
            </button>
          </div>
        </div>
      </SettingsSection>

      <SettingsSection title="Recent activity" description="Security events of your account, newest first.">
        <div v-if="eventsPending" class="ws-row soft text-sm">Loading…</div>
        <div v-else-if="!events?.length" class="ws-row soft text-sm">Nothing yet.</div>
        <div v-for="(e, i) in events" :key="i" class="ws-row">
          <div
            class="ws-row__label flex items-center gap-2"
            :class="{ 'text-mp-danger': auditIsWarning(e.action ?? '') }"
          >
            <ShieldAlert v-if="auditIsWarning(e.action ?? '')" :size="16" aria-hidden="true" />
            {{ auditLabel(e.action ?? '') }}
          </div>
          <div class="soft min-w-0 text-sm">
            <span v-if="e.target" class="ws-mono">{{ e.target }} · </span>{{ e.ip || 'unknown address' }}
          </div>
          <div class="soft text-sm md:text-right" :title="dateTime(e.at ?? '')">{{ relativeTime(e.at ?? '') }}</div>
        </div>
      </SettingsSection>

      <SettingsSection
        v-if="!session.account.delete_after"
        title="Delete your account"
        description="Your account and all its projects (users, conversations, messages and files) are removed for good after 3 days. Your projects stop at once; until then you can sign in and restore everything."
        danger
      >
        <SettingsRow label="Delete account" hint="We send you an e-mail with the date.">
          <span class="soft text-sm">{{ session.account.email }}</span>
          <template #action>
            <button type="button" class="mp-btn mp-btn--danger" @click="openDelete">Delete my account</button>
          </template>
        </SettingsRow>
      </SettingsSection>
    </div>

    <AppDialog
      v-model:open="passwordOpen"
      title="Change your password"
      description="Every other session is signed out; this one stays."
    >
      <form class="space-y-4" novalidate @submit.prevent="changePassword">
        <FormAlert v-if="pwForm.formError.value">{{ pwForm.formError.value }}</FormAlert>
        <FormField
          v-model="pwForm.values.current"
          name="current-password"
          label="Current password"
          type="password"
          autocomplete="current-password"
          :error="pwForm.errors.current"
        />
        <FormField
          v-model="pwForm.values.next"
          name="new-password"
          label="New password"
          type="password"
          autocomplete="new-password"
          hint="At least 10 characters."
          :error="pwForm.errors.next"
        />
        <FormField
          v-model="pwForm.values.repeat"
          name="repeat-password"
          label="New password again"
          type="password"
          autocomplete="new-password"
          :error="pwForm.errors.repeat"
        />
        <div class="flex justify-end gap-2">
          <button
            type="button"
            class="mp-btn mp-btn--ghost"
            :disabled="pwForm.busy.value"
            @click="passwordOpen = false"
          >
            Cancel
          </button>
          <button class="mp-btn mp-btn--primary" :disabled="pwForm.busy.value">
            {{ pwForm.busy.value ? 'Changing…' : 'Change password' }}
          </button>
        </div>
      </form>
    </AppDialog>
    <AppDialog
      v-model:open="deleteOpen"
      title="Delete your account?"
      description="All your projects stop now. After 3 days your account and everything in your projects are removed for good. Until then you can sign in and restore it."
    >
      <form class="space-y-4" novalidate @submit.prevent="deleteAccount">
        <FormField
          v-model="del.confirm"
          name="delete-confirm"
          :label="`Type ${session.account?.email} to confirm`"
          autocomplete="off"
          :error="del.confirmError"
        />
        <FormField
          v-model="del.password"
          name="delete-password"
          label="Your password"
          type="password"
          autocomplete="current-password"
          :error="del.error"
        />
        <div class="flex justify-end gap-2">
          <button type="button" class="mp-btn mp-btn--ghost" :disabled="del.busy" @click="deleteOpen = false">
            Cancel
          </button>
          <button class="mp-btn mp-btn--danger" :disabled="del.busy">
            {{ del.busy ? 'Deleting…' : 'Delete my account' }}
          </button>
        </div>
      </form>
    </AppDialog>
  </div>
</template>
