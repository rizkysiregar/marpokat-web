<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import type { QTableColumn } from 'quasar'
import { errorMessage, unwrap, type Account } from '@marpokat/console-client'
import { shortDate } from '@marpokat/console-client/format'
import { api } from '@/api'
import PageTitle from '@/components/PageTitle.vue'
import StatusChip from '@/components/StatusChip.vue'
import UserAvatar from '@/components/UserAvatar.vue'

const route = useRoute()
const router = useRouter()
const search = ref(typeof route.query.q === 'string' ? route.query.q : '')
const q = computed(() => (typeof route.query.q === 'string' ? route.query.q : ''))
watch(q, (v) => (search.value = v))

// the API pages accounts with a cursor; the cursors seen so far make "previous" possible
const cursors = ref<(string | undefined)[]>([undefined])
const page = ref(0)
watch(q, () => {
  cursors.value = [undefined]
  page.value = 0
})
const PAGE_SIZE = 50

const { data, isPending, isFetching, error } = useQuery({
  queryKey: computed(() => ['admin', 'accounts', q.value, cursors.value[page.value] ?? '']),
  queryFn: () =>
    unwrap(
      api.GET('/admin/accounts', {
        params: { query: { q: q.value || undefined, limit: PAGE_SIZE, cursor: cursors.value[page.value] } },
      }),
    ),
  placeholderData: keepPreviousData,
})
const rows = computed(() => data.value?.accounts ?? [])
const next = computed(() => data.value?.next_cursor ?? undefined)
function goNext() {
  if (!next.value) return
  cursors.value[page.value + 1] = next.value
  page.value++
}
let timer: ReturnType<typeof setTimeout> | undefined
function onSearch(v: string | number | null) {
  clearTimeout(timer)
  timer = setTimeout(() => router.replace({ query: v ? { q: String(v) } : {} }), 300)
}

const columns: QTableColumn<Account>[] = [
  { name: 'account', label: 'Account', field: 'email', align: 'left' },
  { name: 'verified', label: 'E-mail', field: 'email_verified', align: 'left' },
  { name: 'created', label: 'Joined', field: 'created_at', align: 'left', format: (v: string) => shortDate(v) },
  { name: 'status', label: 'Status', field: 'disabled', align: 'left' },
]
</script>

<template>
  <q-page padding class="mp-page">
    <PageTitle title="Accounts" subtitle="Everyone who signed up on the portal." />
    <q-banner v-if="error" rounded class="bg-negative text-white q-mb-md">{{ errorMessage(error) }}</q-banner>
    <q-card flat class="mp-section">
      <div class="mp-section__head">
        <q-input
          v-model="search"
          dense
          outlined
          clearable
          placeholder="Search by e-mail or name"
          class="mp-search"
          @update:model-value="onSearch"
        >
          <template #prepend><q-icon name="search" /></template>
        </q-input>
      </div>
      <q-table
        flat
        :rows="rows"
        :columns="columns"
        row-key="id"
        :loading="isPending || isFetching"
        :rows-per-page-options="[0]"
        hide-bottom
        no-data-label="No account matches."
      >
        <template #body="props">
          <q-tr :props="props" class="mp-row-link" @click="router.push(`/accounts/${props.row.id}`)">
            <q-td key="account" :props="props">
              <div class="row items-center no-wrap q-gutter-x-md">
                <UserAvatar :name="props.row.name" size="sm" />
                <div class="mp-min0">
                  <div class="text-weight-bold">
                    {{ props.row.name }}
                    <span v-if="props.row.is_platform_admin" class="mp-chip mp-chip--plain q-ml-xs">admin</span>
                  </div>
                  <div class="mp-soft text-caption ellipsis">{{ props.row.email }}</div>
                </div>
              </div>
            </q-td>
            <q-td key="verified" :props="props">
              <span class="mp-chip" :class="props.row.email_verified ? 'mp-chip--on' : ''">{{
                props.row.email_verified ? 'Confirmed' : 'Not confirmed'
              }}</span>
            </q-td>
            <q-td key="created" :props="props">{{ shortDate(props.row.created_at) }}</q-td>
            <q-td key="status" :props="props"
              ><StatusChip
                :disabled="props.row.disabled"
                :delete-after="props.row.delete_after"
                :suspended="props.row.suspended"
            /></q-td>
          </q-tr>
        </template>
      </q-table>
    </q-card>
    <div class="row justify-end q-gutter-sm q-mt-md">
      <q-btn flat no-caps rounded icon="chevron_left" label="Previous" :disable="page === 0" @click="page--" />
      <q-btn flat no-caps rounded icon-right="chevron_right" label="Next" :disable="!next" @click="goNext" />
    </div>
  </q-page>
</template>
