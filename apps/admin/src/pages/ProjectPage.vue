<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar } from 'quasar'
import { errorMessage, unwrap } from '@marpokat/console-client'
import { count, dateTime, shortDate } from '@marpokat/console-client/format'
import { api } from '@/api'
import PageTitle from '@/components/PageTitle.vue'
import SectionCard from '@/components/SectionCard.vue'
import StatCard from '@/components/StatCard.vue'
import StatusChip from '@/components/StatusChip.vue'

const route = useRoute()
const id = computed(() => String(route.params.id))
const $q = useQuasar()
const queryClient = useQueryClient()

const { data, isPending, error } = useQuery({
  queryKey: computed(() => ['admin', 'project', id.value]),
  queryFn: () => unwrap(api.GET('/admin/projects/{project_id}', { params: { path: { project_id: id.value } } })),
})
const p = computed(() => data.value?.project)

const toggle = useMutation({
  mutationFn: (disabled: boolean) =>
    unwrap(
      api.POST('/admin/projects/{project_id}/disable', {
        params: { path: { project_id: id.value } },
        body: { disabled },
      }),
    ),
  onSuccess: (r) => {
    queryClient.invalidateQueries({ queryKey: ['admin'] })
    $q.notify({ type: 'positive', message: `${r.name} is ${r.disabled ? 'off' : 'on'}.` })
  },
  onError: (e) => $q.notify({ type: 'negative', message: errorMessage(e) }),
})
function confirmToggle() {
  const x = p.value
  if (!x) return
  $q.dialog({
    title: x.disabled ? 'Switch this project on?' : 'Switch this project off?',
    message: x.disabled
      ? `Apps of ${x.name} can connect again within 30 seconds.`
      : `Apps of ${x.name} stop working within 30 seconds. Nothing is deleted.`,
    cancel: { flat: true, noCaps: true, label: 'Cancel' },
    ok: {
      label: x.disabled ? 'Switch on' : 'Switch off',
      color: x.disabled ? 'primary' : 'negative',
      unelevated: true,
      noCaps: true,
      rounded: true,
    },
  }).onOk(() => toggle.mutate(!x.disabled))
}
</script>

<template>
  <q-page padding class="mp-page">
    <q-banner v-if="error" rounded class="bg-negative text-white q-my-md">{{ errorMessage(error) }}</q-banner>
    <div v-if="isPending" class="q-mt-lg">
      <q-skeleton type="rect" height="120px" class="q-mb-md" /><q-skeleton type="rect" height="240px" />
    </div>

    <template v-else-if="p && data">
      <PageTitle
        :title="p.name"
        :subtitle="`${p.slug} · created ${shortDate(p.created_at)}`"
        back="/projects"
        back-label="Projects"
      >
        <template #badge><StatusChip :disabled="p.disabled" :delete-after="p.delete_after" /></template>
        <template v-if="!p.delete_after" #actions>
          <q-btn
            unelevated
            rounded
            no-caps
            :color="p.disabled ? 'primary' : 'negative'"
            :icon="p.disabled ? 'power_settings_new' : 'power_off'"
            :label="p.disabled ? 'Switch on' : 'Switch off'"
            :loading="toggle.isPending.value"
            @click="confirmToggle"
          />
        </template>
      </PageTitle>

      <q-banner v-if="p.delete_after" rounded class="bg-negative text-white q-mb-md">
        Its owner deleted this project. It is removed for good, with all its data, on {{ dateTime(p.delete_after) }},
        unless they restore it first.
      </q-banner>

      <div class="row q-col-gutter-md q-mb-md">
        <div class="col-4"><StatCard icon="person" label="Chat users" :value="count(data.usage?.users)" /></div>
        <div class="col-4"><StatCard icon="forum" label="Conversations" :value="count(data.usage?.channels)" /></div>
        <div class="col-4"><StatCard icon="chat" label="Messages" :value="count(data.usage?.messages)" /></div>
      </div>

      <div class="row q-col-gutter-md">
        <div class="col-12 col-md-6">
          <SectionCard title="Details">
            <div class="mp-list-row">
              <div class="col-4 text-weight-bold">Owner</div>
              <div class="col">
                <router-link v-if="data.owner_id && p.owner_email" :to="`/accounts/${data.owner_id}`">{{
                  p.owner_email
                }}</router-link>
                <span v-else class="mp-soft">Made with the CLI, no owner</span>
              </div>
            </div>
            <div class="mp-list-row">
              <div class="col-4 text-weight-bold">API key</div>
              <div class="col mp-mono">{{ p.api_key }}</div>
            </div>
            <div class="mp-list-row">
              <div class="col-4 text-weight-bold">Project id</div>
              <div class="col mp-mono">{{ p.id }}</div>
            </div>
            <div class="mp-list-row">
              <div class="col-4 text-weight-bold">Apps may</div>
              <div class="col">
                {{
                  [
                    p.client_can_create_dm ? 'start direct messages' : '',
                    p.client_can_create_group ? 'create groups' : '',
                  ]
                    .filter(Boolean)
                    .join(', ') || 'not start conversations (backend only)'
                }}
              </div>
            </div>
          </SectionCard>
        </div>
        <div class="col-12 col-md-6">
          <SectionCard title="Push notifications">
            <div class="mp-list-row">
              <q-icon
                :name="data.push?.configured ? 'notifications_active' : 'notifications_off'"
                size="22px"
                :class="data.push?.configured ? 'text-positive' : 'mp-soft'"
              />
              <div v-if="data.push?.configured" class="col mp-min0">
                <div class="text-weight-bold">{{ data.push.firebase_project_id }}</div>
                <div class="mp-soft mp-mono">{{ data.push.client_email }}</div>
              </div>
              <div v-else class="col mp-soft">Not set up: nobody in this project gets a push.</div>
            </div>
          </SectionCard>
        </div>
      </div>
    </template>
  </q-page>
</template>
