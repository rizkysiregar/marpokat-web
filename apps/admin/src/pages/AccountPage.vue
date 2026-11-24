<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar } from 'quasar'
import { errorMessage, unwrap } from '@marpokat/console-client'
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

const toggle = useMutation({
  mutationFn: (disabled: boolean) =>
    unwrap(
      api.POST('/admin/accounts/{account_id}/disable', {
        params: { path: { account_id: id.value } },
        body: { disabled },
      }),
    ),
  onSuccess: (a) => {
    queryClient.invalidateQueries({ queryKey: ['admin'] })
    $q.notify({ type: 'positive', message: `${a.email} is ${a.disabled ? 'disabled' : 'enabled'}.` })
  },
  onError: (e) => $q.notify({ type: 'negative', message: errorMessage(e) }),
})
const signOut = useMutation({
  mutationFn: () =>
    unwrap(api.POST('/admin/accounts/{account_id}/sign-out', { params: { path: { account_id: id.value } } })),
  onSuccess: () => {
    queryClient.invalidateQueries({ queryKey: ['admin', 'account', id.value] })
    $q.notify({ type: 'positive', message: 'Signed out everywhere.' })
  },
  onError: (e) => $q.notify({ type: 'negative', message: errorMessage(e) }),
})

function confirmToggle() {
  const a = account.value
  if (!a) return
  $q.dialog({
    title: a.disabled ? 'Enable this account?' : 'Disable this account?',
    message: a.disabled
      ? `${a.email} can sign in again.`
      : `${a.email} is signed out everywhere now and cannot sign in. Its projects keep working.`,
    cancel: { flat: true, noCaps: true, label: 'Cancel' },
    ok: {
      label: a.disabled ? 'Enable' : 'Disable',
      color: a.disabled ? 'primary' : 'negative',
      unelevated: true,
      noCaps: true,
      rounded: true,
    },
  }).onOk(() => toggle.mutate(!a.disabled))
}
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
          <StatusChip :disabled="account.disabled" off-label="Disabled" />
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
          <q-btn
            unelevated
            rounded
            no-caps
            :color="account.disabled ? 'primary' : 'negative'"
            :icon="account.disabled ? 'check_circle' : 'block'"
            :label="account.disabled ? 'Enable' : 'Disable'"
            :loading="toggle.isPending.value"
            @click="confirmToggle"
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
  </q-page>
</template>
