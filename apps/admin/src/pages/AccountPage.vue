<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar } from 'quasar'
import { ConsoleError, errorMessage, unwrap } from '@marpokat/console-client'
import {
  auditIsWarning,
  auditLabel,
  dateTime,
  describeUserAgent,
  relativeTime,
  shortDate,
} from '@marpokat/console-client/format'
import { api } from '@/api'
import PageTitle from '@/components/PageTitle.vue'
import SectionCard from '@/components/SectionCard.vue'
import DemoteNotice from '@/components/DemoteNotice.vue'
import EnvChip from '@/components/EnvChip.vue'
import StatusChip from '@/components/StatusChip.vue'
import UserAvatar from '@/components/UserAvatar.vue'
import { useSessionStore } from '@/stores/session'

const route = useRoute()
const id = computed(() => String(route.params.id))
const $q = useQuasar()
const queryClient = useQueryClient()
const session = useSessionStore()

const { data, isPending, error } = useQuery({
  queryKey: computed(() => ['admin', 'account', id.value]),
  queryFn: () => unwrap(api.GET('/admin/accounts/{account_id}', { params: { path: { account_id: id.value } } })),
})
const account = computed(() => data.value?.account)
const isSelf = computed(() => account.value?.id === session.account?.id)
// another administrator is out of reach of the admin actions: demote them first with the CLI
const isOtherAdmin = computed(() => !!account.value?.is_platform_admin && !isSelf.value)

// control over the account (marpokat PLAN D80): suspend with a reason (its projects stop too), delete now or after the
// grace period, restore. Every action is audited and the owner gets an e-mail.
const removingNow = computed(
  () => !!account.value?.delete_after && new Date(account.value.delete_after).getTime() <= Date.now() + 5000,
)
function done(message: string) {
  queryClient.invalidateQueries({ queryKey: ['admin'] })
  $q.notify({ type: 'positive', message })
}
const fail = (e: unknown) => $q.notify({ type: 'negative', message: errorMessage(e) })
const path = computed(() => ({ path: { account_id: id.value } }))
const suspendM = useMutation({
  mutationFn: (reason: string) =>
    unwrap(api.POST('/admin/accounts/{account_id}/suspend', { params: path.value, body: { reason } })),
  onSuccess: (a) => done(`${a.email} is suspended with its projects. They were told.`),
  onError: fail,
})
const unsuspendM = useMutation({
  mutationFn: () => unwrap(api.POST('/admin/accounts/{account_id}/unsuspend', { params: path.value })),
  onSuccess: (a) => done(`The suspension of ${a.email} is lifted.`),
  onError: fail,
})
const restoreM = useMutation({
  mutationFn: () => unwrap(api.POST('/admin/accounts/{account_id}/restore', { params: path.value })),
  onSuccess: (a) => done(`${a.email} is restored.`),
  onError: fail,
})
function suspend() {
  $q.dialog({
    title: `Suspend ${account.value?.email}?`,
    message:
      'They cannot sign in, every session ends, and every project of the account stops. Nothing is deleted. They get this reason by e-mail.',
    prompt: {
      model: '',
      type: 'textarea',
      label: 'Reason (the owner reads it)',
      isValid: (v: string) => v.trim().length > 0 && v.length <= 500,
      counter: true,
      maxlength: 500,
    },
    cancel: { flat: true, noCaps: true, label: 'Cancel' },
    ok: { label: 'Suspend', color: 'negative', unelevated: true, noCaps: true, rounded: true },
  }).onOk((reason: string) => suspendM.mutate(reason))
}
function unsuspend() {
  $q.dialog({
    title: 'Lift the suspension?',
    message: 'They can sign in again and their projects run again, except one you suspended on its own.',
    cancel: { flat: true, noCaps: true, label: 'Cancel' },
    ok: { label: 'Lift', color: 'primary', unelevated: true, noCaps: true, rounded: true },
  }).onOk(() => unsuspendM.mutate())
}
const deleting = ref(false)
const del = reactive({ confirm: '', password: '', now: false, busy: false, error: '', confirmError: '' })
function openDelete() {
  Object.assign(del, { confirm: '', password: '', now: false, busy: false, error: '', confirmError: '' })
  deleting.value = true
}
async function submitDelete() {
  del.error = del.confirmError = ''
  if (del.confirm.trim().toLowerCase() !== account.value?.email.toLowerCase())
    return (del.confirmError = 'Type the e-mail exactly.')
  if (!del.password) return (del.error = 'Enter your password.')
  del.busy = true
  try {
    const a = await unwrap(
      api.POST('/admin/accounts/{account_id}/delete', {
        params: path.value,
        body: { confirm: del.confirm.trim(), password: del.password, now: del.now },
      }),
    )
    deleting.value = false
    done(
      del.now
        ? `${a.email} is being removed with all its projects.`
        : `${a.email} is deleted; restorable until ${shortDate(a.delete_after ?? '')}.`,
    )
  } catch (e) {
    del.error =
      e instanceof ConsoleError && e.code === 'wrong_password' ? 'That is not your password.' : errorMessage(e)
    del.password = ''
  } finally {
    del.busy = false
  }
}
const signOut = useMutation({
  mutationFn: () =>
    unwrap(api.POST('/admin/accounts/{account_id}/sign-out', { params: { path: { account_id: id.value } } })),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['admin', 'account', id.value] })
    $q.notify({ type: 'positive', message: 'Signed out everywhere.' })
  },
  onError: (e) => $q.notify({ type: 'negative', message: errorMessage(e) }),
})

function confirmSignOut() {
  $q.dialog({
    title: 'Sign out everywhere?',
    message: `Every session of ${account.value?.email} ends now. The account stays enabled: they can sign in again.`,
    cancel: { flat: true, noCaps: true, label: 'Cancel' },
    ok: { label: 'Sign out', color: 'primary', unelevated: true, noCaps: true, rounded: true },
  }).onOk(() => signOut.mutate())
}
</script>

<template>
  <q-page padding class="mp-page">
    <q-banner v-if="error" rounded class="bg-negative text-white q-my-md">{{ errorMessage(error) }}</q-banner>
    <div v-if="isPending" class="q-mt-lg">
      <q-skeleton type="rect" height="120px" class="q-mb-md" /><q-skeleton type="rect" height="240px" />
    </div>

    <template v-else-if="account && data">
      <PageTitle :title="account.name" back="/accounts" back-label="Accounts">
        <template #badge>
          <StatusChip
            :disabled="account.disabled"
            :delete-after="account.delete_after"
            :suspended="account.suspended"
          />
          <span v-if="account.is_platform_admin" class="mp-chip mp-chip--plain">admin</span>
        </template>
        <template v-if="!isSelf && !isOtherAdmin" #actions>
          <q-btn
            outline
            rounded
            no-caps
            icon="logout"
            label="Sign out everywhere"
            :loading="signOut.isPending.value"
            @click="confirmSignOut"
          />
        </template>
      </PageTitle>

      <q-card flat class="q-pa-lg q-mb-md">
        <div class="row items-center no-wrap mp-gap-lg">
          <UserAvatar :name="account.name" size="lg" />
          <div class="col mp-min0">
            <div class="text-h6">{{ account.email }}</div>
            <div class="mp-soft">
              Joined {{ shortDate(account.created_at) }} ·
              <span :class="account.email_verified ? '' : 'text-negative'">{{
                account.email_verified ? 'e-mail confirmed' : 'e-mail not confirmed'
              }}</span>
            </div>
            <div class="mp-soft mp-mono q-mt-xs">{{ account.id }}</div>
          </div>
        </div>
      </q-card>
      <q-banner v-if="account.delete_after" rounded class="bg-negative text-white q-mb-md">
        <template v-if="removingNow">Being removed with all its projects now.</template>
        <template v-else
          >Deleted. Removed for good with all its projects on {{ dateTime(account.delete_after) }} ({{
            relativeTime(account.delete_after)
          }}).</template
        >
      </q-banner>
      <q-banner v-else-if="account.suspended" rounded class="bg-negative text-white q-mb-md">
        Suspended, with its projects. Reason given: {{ account.suspended_reason || 'none' }}
      </q-banner>
      <SectionCard
        v-if="!isSelf && !isOtherAdmin"
        title="Control"
        subtitle="Every action is in the audit log; the owner gets an e-mail."
        class="q-mb-md"
      >
        <div class="mp-list-row">
          <div class="col mp-min0">
            <div class="text-weight-bold">{{ account.suspended ? 'Suspended' : 'Suspend' }}</div>
            <div class="mp-soft text-caption">
              No sign in, sessions ended, every project of the account stopped. Nothing deleted.
            </div>
          </div>
          <q-btn
            v-if="account.suspended"
            outline
            rounded
            no-caps
            color="primary"
            label="Lift suspension"
            :loading="unsuspendM.isPending.value"
            @click="unsuspend"
          />
          <q-btn
            v-else-if="!account.delete_after"
            outline
            rounded
            no-caps
            color="negative"
            icon="block"
            label="Suspend"
            :loading="suspendM.isPending.value"
            @click="suspend"
          />
        </div>
        <div class="mp-list-row">
          <div class="col mp-min0">
            <div class="text-weight-bold">Delete</div>
            <div class="mp-soft text-caption">
              The account and everything in its projects: after the grace period, or now.
            </div>
          </div>
          <q-btn
            v-if="account.delete_after && !removingNow"
            outline
            rounded
            no-caps
            color="primary"
            icon="restore"
            label="Restore"
            :loading="restoreM.isPending.value"
            @click="restoreM.mutate()"
          />
          <q-btn
            v-else-if="!account.delete_after"
            unelevated
            rounded
            no-caps
            color="negative"
            icon="delete"
            label="Delete"
            @click="openDelete"
          />
        </div>
      </SectionCard>

      <DemoteNotice v-if="isOtherAdmin" :email="account.email" what="the account" class="q-mb-md" />

      <div class="row q-col-gutter-md">
        <div class="col-12 col-lg-6">
          <SectionCard title="Projects" :subtitle="`${data.projects?.length ?? 0} owned`">
            <div v-if="!data.projects?.length" class="mp-list-row mp-soft">No projects.</div>
            <router-link v-for="p in data.projects" :key="p.id" :to="`/projects/${p.id}`" class="mp-list-row">
              <div class="col mp-min0">
                <div class="text-weight-bold ellipsis">{{ p.name }}</div>
                <div class="mp-soft text-caption">{{ p.slug }} · created {{ shortDate(p.created_at) }}</div>
              </div>
              <EnvChip :env="p.environment" />
              <StatusChip :disabled="p.disabled" :delete-after="p.delete_after" :suspended="p.suspended" />
              <q-icon name="chevron_right" class="mp-soft" />
            </router-link>
          </SectionCard>
        </div>
        <div class="col-12 col-lg-6">
          <SectionCard title="Signed in" subtitle="Sessions that are still valid.">
            <div v-if="!data.sessions?.length" class="mp-list-row mp-soft">Not signed in anywhere.</div>
            <div v-for="s in data.sessions" :key="s.id" class="mp-list-row">
              <q-icon name="laptop" size="20px" class="mp-soft" />
              <div class="col mp-min0">
                <div class="text-weight-bold">
                  {{ describeUserAgent(s.user_agent ?? '') }}
                  <span v-if="s.scope === 'admin'" class="mp-chip mp-chip--plain q-ml-xs">admin</span>
                </div>
                <div class="mp-soft text-caption">
                  {{ s.ip || 'unknown address' }} · active {{ relativeTime(s.last_seen_at ?? '') }}
                </div>
              </div>
            </div>
          </SectionCard>
        </div>
        <div class="col-12">
          <SectionCard title="Recent activity" subtitle="Security events of this account, newest first.">
            <template #actions>
              <q-btn
                flat
                rounded
                no-caps
                color="primary"
                label="Open in the audit log"
                :to="{ path: '/audit', query: { account_id: account.id } }"
              />
            </template>
            <div v-if="!data.events?.length" class="mp-list-row mp-soft">Nothing yet.</div>
            <div v-for="e in data.events" :key="e.id" class="mp-list-row">
              <q-icon
                :name="auditIsWarning(e.action ?? '') ? 'warning' : 'history'"
                size="18px"
                :class="auditIsWarning(e.action ?? '') ? 'text-negative' : 'mp-soft'"
              />
              <div class="col mp-min0">
                <div class="text-weight-medium" :class="{ 'text-negative': auditIsWarning(e.action ?? '') }">
                  {{ auditLabel(e.action ?? '') }}
                </div>
                <div class="mp-soft text-caption">
                  <span v-if="e.target" class="mp-mono">{{ e.target }} · </span>{{ e.ip || 'unknown address' }}
                </div>
              </div>
              <div class="mp-soft text-caption" :title="dateTime(e.at ?? '')">{{ relativeTime(e.at ?? '') }}</div>
            </div>
          </SectionCard>
        </div>
      </div>
    </template>
    <q-dialog v-model="deleting">
      <q-card class="q-pa-md mp-dialog">
        <q-card-section>
          <div class="text-h6">Delete {{ account?.email }}?</div>
          <p class="mp-soft q-mt-sm q-mb-none">
            Its sessions end and its projects stop at once. The owner gets an e-mail.
          </p>
        </q-card-section>
        <q-form class="q-gutter-md q-px-md" @submit.prevent="submitDelete">
          <q-option-group
            v-model="del.now"
            :options="[
              { label: 'After the grace period (3 days, can be restored)', value: false },
              { label: 'Now: the account and all its projects go within a minute, cannot be undone', value: true },
            ]"
            color="negative"
          />
          <q-input
            v-model="del.confirm"
            outlined
            dense
            :label="`Type ${account?.email} to confirm`"
            autocomplete="off"
            :error="!!del.confirmError"
            :error-message="del.confirmError"
          />
          <q-input
            v-model="del.password"
            outlined
            dense
            type="password"
            label="Your password"
            autocomplete="current-password"
            :error="!!del.error"
            :error-message="del.error"
          />
          <div class="row justify-end q-gutter-sm q-pb-sm">
            <q-btn flat rounded no-caps label="Cancel" :disable="del.busy" @click="deleting = false" />
            <q-btn
              type="submit"
              unelevated
              rounded
              no-caps
              color="negative"
              :label="del.now ? 'Delete now' : 'Delete'"
              :loading="del.busy"
            />
          </div>
        </q-form>
      </q-card>
    </q-dialog>
  </q-page>
</template>
