<script setup lang="ts">
import { computed, ref } from 'vue'
import { keepPreviousData, useQuery } from '@tanstack/vue-query'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { count } from '@marpokat/console-client/format'
import { api } from '@/api'
import PageTitle from '@/components/PageTitle.vue'
import SectionCard from '@/components/SectionCard.vue'
import StatCard from '@/components/StatCard.vue'
import TrendChart from '@/components/TrendChart.vue'

const days = ref<7 | 30 | 90>(30)
const totals = useQuery({ queryKey: ['admin', 'stats'], queryFn: () => unwrap(api.GET('/admin/stats')) })
const series = useQuery({
  queryKey: computed(() => ['admin', 'series', days.value]),
  queryFn: () => unwrap(api.GET('/admin/stats/series', { params: { query: { days: days.value } } })),
  placeholderData: keepPreviousData,
})

const rows = computed(() => series.data.value?.days ?? [])
const labels = computed(() =>
  rows.value.map((d) =>
    new Date(`${d.day}T00:00:00Z`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', timeZone: 'UTC' }),
  ),
)
const sum = (k: 'accounts' | 'projects' | 'messages') => rows.value.reduce((n, d) => n + (d[k] ?? 0), 0)
const peakActive = computed(() => Math.max(0, ...rows.value.map((d) => d.active_users ?? 0)))
const top = computed(() => series.data.value?.top_projects ?? [])
const topMax = computed(() => Math.max(1, ...top.value.map((p) => p.messages ?? 0)))
const error = computed(() => totals.error.value ?? series.error.value)
</script>

<template>
  <q-page padding class="mp-page">
    <PageTitle title="Overview" subtitle="The whole platform at a glance. Days are in UTC.">
      <template #actions>
        <q-btn-toggle
          v-model="days"
          class="mp-period"
          unelevated
          rounded
          no-caps
          toggle-color="primary"
          :options="[
            { label: '7 days', value: 7 },
            { label: '30 days', value: 30 },
            { label: '90 days', value: 90 },
          ]"
        />
      </template>
    </PageTitle>

    <q-banner v-if="error" rounded class="bg-negative text-white q-mb-md">{{ errorMessage(error) }}</q-banner>

    <div class="row q-col-gutter-md q-mb-md">
      <div class="col-6 col-md-3">
        <StatCard
          icon="group"
          label="Accounts"
          :value="count(totals.data.value?.accounts)"
          :hint="`+${count(sum('accounts'))} in ${days} days`"
          :loading="totals.isPending.value"
        />
      </div>
      <div class="col-6 col-md-3">
        <StatCard
          icon="apps"
          label="Projects"
          :value="count(totals.data.value?.projects)"
          :hint="`${count(totals.data.value?.active_projects)} active · +${count(sum('projects'))} in ${days} days`"
          :loading="totals.isPending.value"
        />
      </div>
      <div class="col-6 col-md-3">
        <StatCard
          icon="forum"
          label="Messages"
          :value="count(totals.data.value?.messages)"
          :hint="`${count(sum('messages'))} in ${days} days`"
          :loading="totals.isPending.value"
        />
      </div>
      <div class="col-6 col-md-3">
        <StatCard
          icon="person"
          label="Chat users"
          :value="count(totals.data.value?.users)"
          :hint="`up to ${count(peakActive)} sending a day`"
          :loading="totals.isPending.value"
        />
      </div>
    </div>

    <div class="row q-col-gutter-md">
      <div class="col-12 col-md-8">
        <SectionCard title="Messages per day" subtitle="Messages sent by people (system messages not counted).">
          <TrendChart
            :labels="labels"
            :series="[{ label: 'Messages', values: rows.map((d) => d.messages ?? 0) }]"
            label="Messages per day"
          />
        </SectionCard>
      </div>
      <div class="col-12 col-md-4">
        <SectionCard title="Busiest projects" :subtitle="`By messages in ${days} days.`">
          <div v-if="!top.length" class="mp-list-row mp-soft">No messages in this period.</div>
          <router-link v-for="p in top" :key="p.id" :to="`/projects/${p.id}`" class="mp-list-row">
            <div class="col">
              <div class="row justify-between no-wrap">
                <span class="text-weight-bold ellipsis">{{ p.name }}</span>
                <span class="text-weight-bold">{{ count(p.messages) }}</span>
              </div>
              <q-linear-progress
                :value="(p.messages ?? 0) / topMax"
                rounded
                size="6px"
                color="primary"
                class="mp-progress q-mt-xs"
              />
            </div>
          </router-link>
        </SectionCard>
      </div>
      <div class="col-12 col-md-6">
        <SectionCard
          title="People sending messages"
          subtitle="Different chat users who sent at least one message that day."
        >
          <TrendChart
            :labels="labels"
            :series="[{ label: 'Active users', values: rows.map((d) => d.active_users ?? 0), tone: 'pit' }]"
            label="Active users per day"
          />
        </SectionCard>
      </div>
      <div class="col-12 col-md-6">
        <SectionCard title="Growth" subtitle="New accounts and new projects per day.">
          <TrendChart
            kind="bar"
            :labels="labels"
            :series="[
              { label: 'New accounts', values: rows.map((d) => d.accounts ?? 0) },
              { label: 'New projects', values: rows.map((d) => d.projects ?? 0), tone: 'pit' },
            ]"
            label="New accounts and projects per day"
          />
        </SectionCard>
      </div>
    </div>
  </q-page>
</template>
