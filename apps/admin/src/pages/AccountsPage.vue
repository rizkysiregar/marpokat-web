<script setup lang="ts">
import { computed, ref } from 'vue'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar, type QTableColumn } from 'quasar'
import { errorMessage, unwrap, type Account } from '@marpokat/console-client'
import { api } from '@/api'
import { useSessionStore } from '@/stores/session'

const $q = useQuasar()
const queryClient = useQueryClient()
const session = useSessionStore()

// the API pages accounts with a cursor; the cursors of the pages seen so far make "previous" possible
const cursors = ref<(string | undefined)[]>([undefined])
const page = ref(0)
const PAGE_SIZE = 50

const { data, isPending, error } = useQuery({
  queryKey: computed(() => ['admin', 'accounts', cursors.value[page.value] ?? '']),
  queryFn: () =>
    unwrap(api.GET('/admin/accounts', { params: { query: { limit: PAGE_SIZE, cursor: cursors.value[page.value] } } })),
  placeholderData: keepPreviousData,
})
const rows = computed(() => data.value?.accounts ?? [])
const next = computed(() => data.value?.next_cursor ?? undefined)

function goNext() {
  if (!next.value) return
  cursors.value[page.value + 1] = next.value
  page.value++
}

const columns: QTableColumn<Account>[] = [
  { name: 'account', label: 'Account', field: 'email', align: 'left' },
  {
    name: 'verified',
    label: 'E-mail confirmed',
    field: 'email_verified',
    align: 'left',
    format: (v: boolean) => (v ? 'Yes' : 'No'),
  },
  {
    name: 'created',
    label: 'Joined',
    field: 'created_at',
    align: 'left',
    format: (v: string) => new Date(v).toLocaleDateString(),
  },
  { name: 'status', label: 'Status', field: 'disabled', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]

const toggle = useMutation({
  mutationFn: (a: Account) =>
    unwrap(
      api.POST('/admin/accounts/{account_id}/disable', {
        params: { path: { account_id: a.id } },
        body: { disabled: !a.disabled },
      }),
    ),
  onSuccess: (a) => {
    queryClient.invalidateQueries({ queryKey: ['admin'] })
    $q.notify({ type: 'positive', message: `${a.email} is ${a.disabled ? 'disabled' : 'enabled'}.` })
  },
  onError: (e) => $q.notify({ type: 'negative', message: errorMessage(e) }),
})

function confirmToggle(a: Account) {
  $q.dialog({
    title: a.disabled ? 'Enable this account?' : 'Disable this account?',
    message: a.disabled
      ? `${a.email} can sign in again.`
      : `${a.email} is signed out everywhere now and cannot sign in.`,
    cancel: true,
    ok: {
      label: a.disabled ? 'Enable' : 'Disable',
      color: a.disabled ? 'primary' : 'negative',
      unelevated: true,
      noCaps: true,
    },
  }).onOk(() => toggle.mutate(a))
}
</script>

<template>
  <q-page padding class="mp-page">
    <h1 class="text-h4 q-mt-md">Accounts</h1>
    <q-banner v-if="error" rounded class="bg-negative text-white q-mb-md">{{ errorMessage(error) }}</q-banner>
    <q-table
      flat
      :rows="rows"
      :columns="columns"
      row-key="id"
      :loading="isPending"
      :rows-per-page-options="[0]"
      hide-bottom
    >
      <template #body-cell-account="props">
        <q-td :props="props">
          <div class="text-weight-bold">
            {{ props.row.name }}
            <q-badge v-if="props.row.is_platform_admin" color="secondary" label="admin" class="q-ml-xs" />
          </div>
          <div class="mp-soft text-caption">{{ props.row.email }}</div>
        </q-td>
      </template>
      <template #body-cell-status="props">
        <q-td :props="props">
          <q-badge v-if="props.row.disabled" color="negative" label="Disabled" />
          <q-badge v-else color="positive" label="Active" />
        </q-td>
      </template>
      <template #body-cell-actions="props">
        <q-td :props="props">
          <q-btn
            v-if="props.row.id !== session.account?.id"
            flat
            no-caps
            rounded
            :color="props.row.disabled ? 'primary' : 'negative'"
            :label="props.row.disabled ? 'Enable' : 'Disable'"
            :loading="toggle.isPending.value && toggle.variables.value?.id === props.row.id"
            @click="confirmToggle(props.row)"
          />
        </q-td>
      </template>
    </q-table>
    <div class="row justify-end q-gutter-sm q-mt-md">
      <q-btn flat no-caps rounded icon="chevron_left" label="Previous" :disable="page === 0" @click="page--" />
      <q-btn flat no-caps rounded icon-right="chevron_right" label="Next" :disable="!next" @click="goNext" />
    </div>
  </q-page>
</template>
