<script setup lang="ts">
import { computed, ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar, type QTableColumn } from 'quasar'
import { errorMessage, unwrap, type AdminProject } from '@marpokat/console-client'
import { api } from '@/api'

const $q = useQuasar()
const queryClient = useQueryClient()
const filter = ref('')

const { data, isPending, error } = useQuery({
  queryKey: ['admin', 'projects'],
  queryFn: async () => (await unwrap(api.GET('/admin/projects'))).projects ?? [],
})

const columns: QTableColumn<AdminProject>[] = [
  { name: 'name', label: 'Project', field: 'name', align: 'left', sortable: true },
  { name: 'owner', label: 'Owner', field: (p) => p.owner_email ?? '—', align: 'left', sortable: true },
  {
    name: 'created',
    label: 'Created',
    field: 'created_at',
    align: 'left',
    sortable: true,
    format: (v: string) => new Date(v).toLocaleDateString(),
  },
  { name: 'status', label: 'Status', field: 'disabled', align: 'left' },
  { name: 'actions', label: '', field: 'id', align: 'right' },
]
const rows = computed(() => data.value ?? [])

const toggle = useMutation({
  mutationFn: (p: AdminProject) =>
    unwrap(
      api.POST('/admin/projects/{project_id}/disable', {
        params: { path: { project_id: p.id } },
        body: { disabled: !p.disabled },
      }),
    ),
  onSuccess: (p) => {
    queryClient.invalidateQueries({ queryKey: ['admin'] })
    $q.notify({ type: 'positive', message: `${p.name} is ${p.disabled ? 'off' : 'on'}.` })
  },
  onError: (e) => $q.notify({ type: 'negative', message: errorMessage(e) }),
})

function confirmToggle(p: AdminProject) {
  $q.dialog({
    title: p.disabled ? 'Switch this project on?' : 'Switch this project off?',
    message: p.disabled ? `Apps of ${p.name} can connect again.` : `Apps of ${p.name} stop working within 30 seconds.`,
    cancel: true,
    ok: {
      label: p.disabled ? 'Switch on' : 'Switch off',
      color: p.disabled ? 'primary' : 'negative',
      unelevated: true,
      noCaps: true,
    },
  }).onOk(() => toggle.mutate(p))
}
</script>

<template>
  <q-page padding class="mp-page">
    <h1 class="text-h4 q-mt-md">Projects</h1>
    <q-banner v-if="error" rounded class="bg-negative text-white q-mb-md">{{ errorMessage(error) }}</q-banner>
    <q-table
      flat
      :rows="rows"
      :columns="columns"
      row-key="id"
      :loading="isPending"
      :filter="filter"
      :pagination="{ rowsPerPage: 25, sortBy: 'created', descending: true }"
    >
      <template #top-right>
        <q-input v-model="filter" dense outlined debounce="200" placeholder="Search" clearable>
          <template #prepend><q-icon name="search" /></template>
        </q-input>
      </template>
      <template #body-cell-name="props">
        <q-td :props="props">
          <div class="text-weight-bold">{{ props.row.name }}</div>
          <div class="mp-soft text-caption">{{ props.row.slug }}</div>
        </q-td>
      </template>
      <template #body-cell-status="props">
        <q-td :props="props">
          <q-badge v-if="props.row.disabled" color="negative" label="Off" />
          <q-badge v-else color="positive" label="Active" />
        </q-td>
      </template>
      <template #body-cell-actions="props">
        <q-td :props="props">
          <q-btn
            flat
            no-caps
            rounded
            :color="props.row.disabled ? 'primary' : 'negative'"
            :label="props.row.disabled ? 'Switch on' : 'Switch off'"
            :loading="toggle.isPending.value && toggle.variables.value?.id === props.row.id"
            @click="confirmToggle(props.row)"
          />
        </q-td>
      </template>
    </q-table>
  </q-page>
</template>
