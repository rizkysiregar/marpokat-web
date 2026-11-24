<!--
  One project, and the platform admin's control over it (marpokat PLAN D79): suspend / unsuspend (the owner cannot
  lift it), delete after the grace period or now (all its data goes within a minute), restore. A project of another
  platform administrator shows the CLI command to demote them instead.
-->
<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import { useQuasar } from 'quasar'
import { ConsoleError, errorMessage, unwrap } from '@marpokat/console-client'
import { count, dateTime, relativeTime, shortDate } from '@marpokat/console-client/format'
import { api } from '@/api'
import DemoteNotice from '@/components/DemoteNotice.vue'
import EnvChip from '@/components/EnvChip.vue'
import PageTitle from '@/components/PageTitle.vue'
import SectionCard from '@/components/SectionCard.vue'
import StatCard from '@/components/StatCard.vue'
import StatusChip from '@/components/StatusChip.vue'

const route = useRoute()
const id = computed(() => String(route.params.id))
const $q = useQuasar()
const queryClient = useQueryClient()
const path = computed(() => ({ path: { project_id: id.value } }))

const { data, isPending, error } = useQuery({
  queryKey: computed(() => ['admin', 'project', id.value]),
  queryFn: () => unwrap(api.GET('/admin/projects/{project_id}', { params: path.value })),
})
const p = computed(() => data.value?.project)
const removingNow = computed(
  () => !!p.value?.delete_after && new Date(p.value.delete_after).getTime() <= Date.now() + 5000,
)

function done(message: string) {
  queryClient.invalidateQueries({ queryKey: ['admin'] })
  $q.notify({ type: 'positive', message })
}
const fail = (e: unknown) => $q.notify({ type: 'negative', message: errorMessage(e) })

// --- suspend / unsuspend
function suspend() {
  $q.dialog({
    title: `Suspend ${p.value?.name}?`,
    message:
      'Its apps and backend stop at once; nothing is deleted. The owner gets this reason by e-mail and on the project page, and cannot switch it on until you lift the suspension.',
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
const suspendM = useMutation({
  mutationFn: (reason: string) =>
    unwrap(api.POST('/admin/projects/{project_id}/suspend', { params: path.value, body: { reason } })),
  onSuccess: (r) => done(`${r.name} is suspended. The owner was told.`),
  onError: fail,
})
const unsuspendM = useMutation({
  mutationFn: () => unwrap(api.POST('/admin/projects/{project_id}/unsuspend', { params: path.value })),
  onSuccess: (r) => done(`The suspension of ${r.name} is lifted.`),
  onError: fail,
})
function unsuspend() {
  $q.dialog({
    title: 'Lift the suspension?',
    message: 'If its owner had switched it off, it stays off. The owner gets an e-mail.',
    cancel: { flat: true, noCaps: true, label: 'Cancel' },
    ok: { label: 'Lift', color: 'primary', unelevated: true, noCaps: true, rounded: true },
  }).onOk(() => unsuspendM.mutate())
}

// --- delete
const deleting = ref(false)
const del = reactive({ confirm: '', password: '', now: false, busy: false, error: '', confirmError: '' })
function openDelete() {
  Object.assign(del, { confirm: '', password: '', now: false, busy: false, error: '', confirmError: '' })
  deleting.value = true
}
async function submitDelete() {
  del.error = del.confirmError = ''
  if (del.confirm.trim() !== p.value?.slug) return (del.confirmError = 'Type the slug exactly.')
  if (!del.password) return (del.error = 'Enter your password.')
  del.busy = true
  try {
    const r = await unwrap(
      api.POST('/admin/projects/{project_id}/delete', {
        params: path.value,
        body: { confirm: del.confirm.trim(), password: del.password, now: del.now },
      }),
    )
    deleting.value = false
    done(
      del.now
        ? `${r.name} is being removed with all its data.`
        : `${r.name} is deleted; it can be restored until ${shortDate(r.delete_after ?? '')}.`,
    )
  } catch (e) {
    del.error =
      e instanceof ConsoleError && e.code === 'wrong_password' ? 'That is not your password.' : errorMessage(e)
    del.password = ''
  } finally {
    del.busy = false
  }
}
const restoreM = useMutation({
  mutationFn: () => unwrap(api.POST('/admin/projects/{project_id}/restore', { params: path.value })),
  onSuccess: (r) => done(`${r.name} is restored (still switched off).`),
  onError: fail,
})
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
        <template #badge>
          <EnvChip :env="p.environment" />
          <StatusChip :disabled="p.disabled" :delete-after="p.delete_after" :suspended="p.suspended" />
        </template>
      </PageTitle>

      <q-banner v-if="p.delete_after" rounded class="bg-negative text-white q-mb-md">
        <template v-if="removingNow">Being removed with all its data now.</template>
        <template v-else
          >Deleted. It is removed for good with all its data on {{ dateTime(p.delete_after) }} ({{
            relativeTime(p.delete_after)
          }}).</template
        >
      </q-banner>
      <q-banner v-else-if="p.suspended" rounded class="bg-negative text-white q-mb-md">
        Suspended. Reason given to the owner: {{ p.suspended_reason || 'none' }}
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
              <div class="col-4 text-weight-bold">Owner's switch</div>
              <div class="col">{{ p.disabled ? 'Off' : 'On' }}</div>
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
            <div class="mp-list-row">
              <q-icon
                :name="data.push?.configured ? 'notifications_active' : 'notifications_off'"
                size="20px"
                :class="data.push?.configured ? 'text-positive' : 'mp-soft'"
              />
              <div v-if="data.push?.configured" class="col mp-min0">
                <div class="text-weight-bold">{{ data.push.firebase_project_id }}</div>
                <div class="mp-soft mp-mono">{{ data.push.client_email }}</div>
              </div>
              <div v-else class="col mp-soft">Push not set up</div>
            </div>
          </SectionCard>
        </div>

        <div class="col-12 col-md-6">
          <DemoteNotice v-if="data.owner_is_admin && p.owner_email" :email="p.owner_email" what="the projects" />
          <SectionCard v-else title="Control" subtitle="Every action is in the audit log; the owner gets an e-mail.">
            <div class="mp-list-row">
              <div class="col mp-min0">
                <div class="text-weight-bold">{{ p.suspended ? 'Suspended' : 'Suspend' }}</div>
                <div class="mp-soft text-caption">Stops it at once, keeps its data. Only an admin can lift it.</div>
              </div>
              <q-btn
                v-if="p.suspended"
                outline
                rounded
                no-caps
                color="primary"
                label="Lift suspension"
                :loading="unsuspendM.isPending.value"
                @click="unsuspend"
              />
              <q-btn
                v-else-if="!p.delete_after"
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
                  After the grace period, or now: users, conversations, messages and files.
                </div>
              </div>
              <q-btn
                v-if="p.delete_after && !removingNow"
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
                v-else-if="!p.delete_after"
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
        </div>
      </div>

      <q-dialog v-model="deleting">
        <q-card class="q-pa-md mp-dialog">
          <q-card-section>
            <div class="text-h6">Delete {{ p.name }}?</div>
            <p class="mp-soft q-mt-sm q-mb-none">It is switched off at once. The owner gets an e-mail.</p>
          </q-card-section>
          <q-form class="q-gutter-md q-px-md" @submit.prevent="submitDelete">
            <q-option-group
              v-model="del.now"
              :options="[
                { label: 'After the grace period (3 days, can be restored)', value: false },
                { label: 'Now: all its data goes within a minute, cannot be undone', value: true },
              ]"
              color="negative"
            />
            <q-input
              v-model="del.confirm"
              outlined
              dense
              :label="`Type ${p.slug} to confirm`"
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
    </template>
  </q-page>
</template>
