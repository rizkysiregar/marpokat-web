<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useInfiniteQuery } from '@tanstack/vue-query'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { auditActions, auditIsWarning, auditLabel, dateTime, relativeTime } from '@marpokat/console-client/format'
import { api } from '@/api'
import PageTitle from '@/components/PageTitle.vue'

const route = useRoute()
const router = useRouter()
const action = computed(() => (typeof route.query.action === 'string' ? route.query.action : ''))
const accountId = computed(() => (typeof route.query.account_id === 'string' ? route.query.account_id : ''))

const options = computed(() => [
  { label: 'Every action', value: '' },
  ...auditActions.map((a) => ({ label: auditLabel(a), value: a })),
])
function setAction(v: string | null) {
  router.replace({ query: { ...route.query, action: v || undefined } })
}

const q = useInfiniteQuery({
  queryKey: computed(() => ['admin', 'audit', action.value, accountId.value]),
  initialPageParam: '' as string,
  queryFn: ({ pageParam }) =>
    unwrap(
      api.GET('/admin/audit', {
        params: {
          query: {
            action: action.value || undefined,
            account_id: accountId.value || undefined,
            cursor: pageParam || undefined,
            limit: 50,
          },
        },
      }),
    ),
  getNextPageParam: (last) => last.next_cursor ?? undefined,
})
const events = computed(() => q.data.value?.pages.flatMap((p) => p.events ?? []) ?? [])
</script>

<template>
  <q-page padding class="mp-page">
    <PageTitle title="Audit log" subtitle="Security events of every account, newest first." />
    <q-banner v-if="q.error.value" rounded class="bg-negative text-white q-mb-md">{{
      errorMessage(q.error.value)
    }}</q-banner>
    <q-card flat class="mp-section">
      <div class="mp-section__head row items-center q-gutter-md">
        <q-select
          :model-value="action"
          :options="options"
          emit-value
          map-options
          dense
          outlined
          options-dense
          label="Action"
          class="mp-search"
          @update:model-value="setAction"
        />
        <q-chip
          v-if="accountId"
          removable
          color="accent"
          text-color="dark"
          @remove="router.replace({ query: { ...route.query, account_id: undefined } })"
        >
          One account only
        </q-chip>
      </div>
      <div v-if="q.isPending.value" class="q-pa-lg">
        <q-skeleton v-for="n in 6" :key="n" type="text" class="q-mb-sm" />
      </div>
      <div v-else-if="!events.length" class="mp-list-row mp-soft">No event matches.</div>
      <div v-for="e in events" :key="e.id" class="mp-list-row">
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
            <router-link v-if="e.account_id" :to="`/accounts/${e.account_id}`">{{ e.account_email }}</router-link>
            <span v-if="e.target" class="mp-mono"> · {{ e.target }}</span>
            · {{ e.ip || 'unknown address' }}
          </div>
        </div>
        <div class="mp-soft text-caption" :title="dateTime(e.at ?? '')">{{ relativeTime(e.at ?? '') }}</div>
      </div>
      <div v-if="q.hasNextPage.value" class="row justify-center q-pa-md">
        <q-btn
          flat
          rounded
          no-caps
          color="primary"
          label="Load more"
          :loading="q.isFetchingNextPage.value"
          @click="q.fetchNextPage()"
        />
      </div>
    </q-card>
  </q-page>
</template>
