<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRouter } from 'vue-router'
import { useQuery } from '@tanstack/vue-query'
import type { QTableColumn } from 'quasar'
import { errorMessage, unwrap, type AdminProject } from '@marpokat/console-client'
import { environmentOptions, shortDate } from '@marpokat/console-client/format'
import { api } from '@/api'
import PageTitle from '@/components/PageTitle.vue'
import EnvChip from '@/components/EnvChip.vue'
import StatusChip from '@/components/StatusChip.vue'

const router = useRouter()
const filter = ref('')
const status = ref<'all' | 'active' | 'off' | 'suspended' | 'deleting'>('all')
const label = ref<string>('any')
const labelOptions = [
  { label: 'Any label', value: 'any' },
  ...environmentOptions.map((o) => ({ label: o.label, value: o.value })),
]

const { data, isPending, error } = useQuery({
  queryKey: ['admin', 'projects'],
  queryFn: async () => (await unwrap(api.GET('/admin/projects'))).projects ?? [],
})
const rows = computed(() =>
  (data.value ?? [])
    .filter((p) => label.value === 'any' || (p.environment ?? '') === label.value)
    .filter((p) =>
      status.value === 'all'
        ? true
        : status.value === 'deleting'
          ? !!p.delete_after
          : status.value === 'suspended'
            ? !!p.suspended && !p.delete_after
            : status.value === 'off'
              ? p.disabled && !p.delete_after && !p.suspended
              : !p.disabled && !p.suspended,
    ),
)
const counts = computed(() => {
  const all = data.value ?? []
  return {
    all: all.length,
    active: all.filter((p) => !p.disabled && !p.suspended).length,
    off: all.filter((p) => p.disabled && !p.delete_after && !p.suspended).length,
    suspended: all.filter((p) => !!p.suspended && !p.delete_after).length,
    deleting: all.filter((p) => !!p.delete_after).length,
  }
})

const columns: QTableColumn<AdminProject>[] = [
  { name: 'name', label: 'Project', field: (p) => `${p.name} ${p.slug}`, align: 'left', sortable: true },
  { name: 'label', label: 'Label', field: (p) => p.environment ?? '', align: 'left', sortable: true },
  { name: 'owner', label: 'Owner', field: (p) => p.owner_email ?? '', align: 'left', sortable: true },
  { name: 'push', label: 'Push', field: 'push_configured', align: 'left' },
  { name: 'created', label: 'Created', field: 'created_at', align: 'left', sortable: true },
  { name: 'status', label: 'Status', field: 'disabled', align: 'left' },
]
</script>

<template>
  <q-page padding class="mp-page">
    <PageTitle title="Projects" subtitle="Every project of every account, and the ones made with the CLI." />
    <q-banner v-if="error" rounded class="bg-negative text-white q-mb-md">{{ errorMessage(error) }}</q-banner>
    <q-card flat class="mp-section">
      <div class="mp-section__head row items-center q-gutter-md">
        <q-input
          v-model="filter"
          dense
          outlined
          clearable
          debounce="200"
          placeholder="Search name, slug or owner"
          class="mp-search"
        >
          <template #prepend><q-icon name="search" /></template>
        </q-input>
        <q-select
          v-model="label"
          :options="labelOptions"
          emit-value
          map-options
          dense
          outlined
          options-dense
          class="mp-filter"
        />
        <q-btn-toggle
          v-model="status"
          unelevated
          rounded
          no-caps
          toggle-color="primary"
          :options="[
            { label: `All ${counts.all}`, value: 'all' },
            { label: `Active ${counts.active}`, value: 'active' },
            { label: `Off ${counts.off}`, value: 'off' },
            { label: `Suspended ${counts.suspended}`, value: 'suspended' },
            { label: `Deleting ${counts.deleting}`, value: 'deleting' },
          ]"
        />
      </div>
      <q-table
        flat
        :rows="rows"
        :columns="columns"
        row-key="id"
        :loading="isPending"
        :filter="filter"
        :pagination="{ rowsPerPage: 25, sortBy: 'created', descending: true }"
        no-data-label="No project matches."
      >
        <template #body="props">
          <q-tr :props="props" class="mp-row-link" @click="router.push(`/projects/${props.row.id}`)">
            <q-td key="name" :props="props">
              <div class="text-weight-bold">{{ props.row.name }}</div>
              <div class="mp-soft text-caption mp-mono">{{ props.row.slug }}</div>
            </q-td>
            <q-td key="label" :props="props"><EnvChip :env="props.row.environment" /></q-td>
            <q-td key="owner" :props="props">{{ props.row.owner_email ?? 'CLI (no owner)' }}</q-td>
            <q-td key="push" :props="props">
              <q-icon
                :name="props.row.push_configured ? 'notifications_active' : 'notifications_off'"
                :class="props.row.push_configured ? 'text-positive' : 'mp-soft'"
                size="18px"
              />
            </q-td>
            <q-td key="created" :props="props">{{ shortDate(props.row.created_at) }}</q-td>
            <q-td key="status" :props="props"
              ><StatusChip :disabled="props.row.disabled" :delete-after="props.row.delete_after"
            /></q-td>
          </q-tr>
        </template>
      </q-table>
    </q-card>
  </q-page>
</template>
