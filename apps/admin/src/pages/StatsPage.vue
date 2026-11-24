<script setup lang="ts">
import { useQuery } from '@tanstack/vue-query'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { api } from '@/api'

const { data, isPending, error } = useQuery({
  queryKey: ['admin', 'stats'],
  queryFn: () => unwrap(api.GET('/admin/stats')),
})

const tiles = [
  { key: 'accounts', label: 'Accounts' },
  { key: 'projects', label: 'Projects' },
  { key: 'active_projects', label: 'Active projects' },
  { key: 'users', label: 'Chat users' },
  { key: 'channels', label: 'Conversations' },
  { key: 'messages', label: 'Messages' },
] as const
const number = new Intl.NumberFormat('en')
</script>

<template>
  <q-page padding class="mp-page">
    <h1 class="text-h4 q-mt-md">Platform overview</h1>
    <q-banner v-if="error" rounded class="bg-negative text-white">{{ errorMessage(error) }}</q-banner>
    <div class="row q-col-gutter-md">
      <div v-for="t in tiles" :key="t.key" class="col-6 col-sm-4 col-lg-2">
        <q-card class="q-pa-md text-center">
          <q-skeleton v-if="isPending" type="text" height="2rem" />
          <div v-else class="mp-stat">{{ number.format(data?.[t.key] ?? 0) }}</div>
          <div class="mp-kicker q-mt-sm">{{ t.label }}</div>
        </q-card>
      </div>
    </div>
  </q-page>
</template>
