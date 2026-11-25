<!--
  One project. What can change and what cannot (marpokat spec/console.yaml):
  - name, and whether apps may open conversations themselves: change freely
  - slug and API key: fixed (apps in people's phones already carry the key)
  - API secret: never shown again, only replaced (rotation, with the password)
  - push credentials: set, replace or remove (with the password); only their Firebase project and e-mail are shown
  - on / off: with the password
  - delete: with the password and the project's name typed out. It is switched off at once and removed for good, with
    all its data, after a grace period (3 days); until then it can be restored, and it stays off until switched on
-->
<script setup lang="ts">
import {
  BellRing,
  KeyRound,
  MessageSquareText,
  MessagesSquare,
  PowerOff,
  Power,
  RefreshCw,
  RotateCcw,
  Trash2,
  Users,
} from 'lucide-vue-next'
import { errorMessage, unwrap, type ProjectDetail, type PushStatus } from '@marpokat/console-client'
import { useQuery, useQueryClient } from '@tanstack/vue-query'

definePageMeta({ layout: 'dashboard', middleware: 'auth' })

const route = useRoute()
const id = computed(() => String(route.params.id))
const api = useApi()
const queryClient = useQueryClient()
const { show } = useSnackbar()
const { config, load } = useSiteConfig()
onMounted(() => load())

const {
  data: project,
  isPending,
  error,
} = useQuery({
  queryKey: computed(() => ['project', id.value]),
  queryFn: () => unwrap(api.GET('/projects/{project_id}', { params: { path: { project_id: id.value } } })),
})
const { data: push } = useQuery({
  queryKey: computed(() => ['project', id.value, 'push']),
  queryFn: () => unwrap(api.GET('/projects/{project_id}/push', { params: { path: { project_id: id.value } } })),
})
useSeoMeta({ title: () => project.value?.name ?? 'Project' })

const path = computed(() => ({ path: { project_id: id.value } }))

/** After a change: the answer is the new state of the project; keep the usage numbers we had. */
function remember(p: Partial<ProjectDetail>) {
  queryClient.setQueryData<ProjectDetail>(['project', id.value], (old) =>
    old ? { ...old, ...p } : (p as ProjectDetail),
  )
  queryClient.invalidateQueries({ queryKey: ['projects'] })
}

// --- name
const editingName = ref(false)
const nameForm = useForm(projectSchema, { name: '' })
function startRename() {
  nameForm.values.name = project.value?.name ?? ''
  nameForm.clearErrors()
  editingName.value = true
}
async function saveName() {
  const ok = await nameForm.submit(async (d) => {
    remember(await unwrap(api.PATCH('/projects/{project_id}', { params: path.value, body: { name: d.name } })))
  })
  if (ok) {
    editingName.value = false
    show('Name saved')
  }
}

// --- label: saved as soon as it is chosen (marpokat PLAN D78)
const savingLabel = ref(false)
async function setEnvironment(value: string) {
  savingLabel.value = true
  try {
    remember(
      await unwrap(api.PATCH('/projects/{project_id}', { params: path.value, body: { environment: value as never } })),
    )
    show(value ? `Labelled ${environmentName(value)}` : 'Label removed')
  } catch (e) {
    show(errorMessage(e), 'error')
  } finally {
    savingLabel.value = false
  }
}

// --- what apps may do: saved as soon as a switch is flipped
const savingPermission = ref<string | null>(null)
/** What the warning says apps can start, from the switches that are on. */
const openedTo = computed(() => {
  const p = project.value
  if (p?.client_can_create_dm && p.client_can_create_group) return 'direct messages and groups'
  return p?.client_can_create_dm ? 'direct messages' : 'groups'
})
async function setPermission(field: 'client_can_create_dm' | 'client_can_create_group', value: boolean) {
  savingPermission.value = field
  try {
    remember(await unwrap(api.PATCH('/projects/{project_id}', { params: path.value, body: { [field]: value } })))
    show('Saved. Apps see the change within 30 seconds.')
  } catch (e) {
    show(errorMessage(e), 'error')
  } finally {
    savingPermission.value = null
  }
}

// --- secret
const rotateOpen = ref(false)
const newSecret = ref('')
async function rotate(password: string) {
  const r = await unwrap(api.POST('/projects/{project_id}/rotate-secret', { params: path.value, body: { password } }))
  newSecret.value = r.api_secret ?? ''
}

// --- push
const pushOpen = ref(false)
const pushForm = reactive({ serviceAccount: '', password: '', error: '', fieldError: '', busy: false })
function openPush() {
  Object.assign(pushForm, { serviceAccount: '', password: '', error: '', fieldError: '', busy: false })
  pushOpen.value = true
}
async function readFile(e: Event) {
  const file = (e.target as HTMLInputElement).files?.[0]
  if (file) pushForm.serviceAccount = await file.text()
}
async function savePush() {
  pushForm.error = pushForm.fieldError = ''
  if (!pushForm.serviceAccount.trim())
    return (pushForm.fieldError = 'Paste the service account key, or choose its file.')
  if (!pushForm.password) return (pushForm.error = 'Enter your password.')
  pushForm.busy = true
  try {
    const st = await unwrap(
      api.PUT('/projects/{project_id}/push', {
        params: path.value,
        body: { service_account: pushForm.serviceAccount, password: pushForm.password },
      }),
    )
    queryClient.setQueryData<PushStatus>(['project', id.value, 'push'], st)
    remember({ push_configured: true })
    pushOpen.value = false
    show('Push credentials saved')
  } catch (e) {
    const err = e as { code?: string; fields?: Record<string, string> }
    if (err.fields?.service_account) pushForm.fieldError = err.fields.service_account
    else pushForm.error = err.code === 'wrong_password' ? 'That password is not right.' : errorMessage(e)
    pushForm.password = ''
  } finally {
    pushForm.busy = false
  }
}
const removePushOpen = ref(false)
async function removePush(password: string) {
  await unwrap(api.DELETE('/projects/{project_id}/push', { params: path.value, body: { password } }))
  queryClient.setQueryData<PushStatus>(['project', id.value, 'push'], { configured: false })
  remember({ push_configured: false })
  show('Push credentials removed')
}

// --- delete and restore (marpokat PLAN D75)
const deleteOpen = ref(false)
const deleteForm = reactive({ name: '', password: '', error: '', nameError: '', busy: false })
function openDelete() {
  Object.assign(deleteForm, { name: '', password: '', error: '', nameError: '', busy: false })
  deleteOpen.value = true
}
async function deleteProject() {
  deleteForm.error = deleteForm.nameError = ''
  if (deleteForm.name.trim() !== project.value?.name)
    return (deleteForm.nameError = 'Type the name of the project exactly.')
  if (!deleteForm.password) return (deleteForm.error = 'Enter your password.')
  deleteForm.busy = true
  try {
    remember(
      await unwrap(
        api.DELETE('/projects/{project_id}', { params: path.value, body: { password: deleteForm.password } }),
      ),
    )
    deleteOpen.value = false
    show('Project deleted. You can restore it until it is removed for good.')
  } catch (e) {
    deleteForm.error =
      (e as { code?: string }).code === 'wrong_password' ? 'That password is not right.' : errorMessage(e)
    deleteForm.password = ''
  } finally {
    deleteForm.busy = false
  }
}
const restoring = ref(false)
async function restore() {
  restoring.value = true
  try {
    remember(await unwrap(api.POST('/projects/{project_id}/restore', { params: path.value })))
    show('Project restored. It is still switched off: switch it on when you are ready.')
  } catch (e) {
    show(errorMessage(e), 'error')
  } finally {
    restoring.value = false
  }
}

// --- on / off
const powerOpen = ref(false)
async function setDisabled(password: string) {
  const disabled = !project.value?.disabled
  remember(
    await unwrap(api.POST('/projects/{project_id}/disable', { params: path.value, body: { disabled, password } })),
  )
  show(disabled ? 'Project switched off' : 'Project switched on')
}
</script>

<template>
  <div>
    <div v-if="isPending" class="space-y-4" aria-busy="true">
      <div class="h-10 w-64 animate-pulse rounded-mp-md bg-mp-surface-2" />
      <div class="grid gap-3 sm:grid-cols-3"><div v-for="n in 3" :key="n" class="ws-stat h-24 animate-pulse" /></div>
    </div>
    <template v-else-if="error">
      <PageHeader title="Project" back="/app" back-label="Projects" />
      <FormAlert>{{ errorMessage(error) }}</FormAlert>
    </template>

    <template v-else-if="project">
      <PageHeader
        :title="project.name"
        :subtitle="`${project.slug} · created ${shortDate(project.created_at)}`"
        back="/app"
        back-label="Projects"
      >
        <template #badge>
          <EnvironmentChip :env="project.environment" />
          <ProjectStatus
            :disabled="project.disabled"
            :delete-after="project.delete_after"
            :suspended="project.suspended"
          />
        </template>
      </PageHeader>

      <div
        v-if="project.delete_after"
        role="alert"
        class="alert alert--error mb-6 flex-wrap items-center justify-between"
      >
        <span class="min-w-0 flex-1">
          This project is deleted. It is removed for good, with its users, conversations, messages and files, on
          <strong>{{ dateTime(project.delete_after) }}</strong> ({{ relativeTime(project.delete_after) }}). Until then
          you can restore it.
        </span>
        <button type="button" class="mp-btn mp-btn--primary" :disabled="restoring" @click="restore">
          <RotateCcw :size="16" aria-hidden="true" /> {{ restoring ? 'Restoring…' : 'Restore' }}
        </button>
      </div>
      <div v-else-if="project.suspended" role="alert" class="alert alert--error mb-6">
        <span>
          <strong>Suspended by Marpokat.</strong> Its apps and backend cannot use it until the suspension is lifted.
          Nothing was deleted. Reason: {{ project.suspended_reason || 'not given' }}. If you think this is a mistake,
          reply to the e-mail we sent you.
        </span>
      </div>
      <FormAlert v-else-if="project.disabled" tone="warn" class="mb-6">
        This project is switched off: its apps cannot connect and its backend cannot call the API. Switch it on at the
        bottom of this page.
      </FormAlert>

      <section class="mb-8 grid grid-cols-3 gap-2 sm:gap-3" aria-label="Usage">
        <div class="ws-stat">
          <span class="soft flex items-center gap-2 text-sm font-semibold"
            ><Users :size="16" aria-hidden="true" /> Chat users</span
          >
          <span class="ws-stat__value">{{ count(project.usage?.users) }}</span>
        </div>
        <div class="ws-stat">
          <span class="soft flex items-center gap-2 text-sm font-semibold"
            ><MessagesSquare :size="16" aria-hidden="true" /> Conversations</span
          >
          <span class="ws-stat__value">{{ count(project.usage?.channels) }}</span>
        </div>
        <div class="ws-stat">
          <span class="soft flex items-center gap-2 text-sm font-semibold"
            ><MessageSquareText :size="16" aria-hidden="true" /> Messages</span
          >
          <span class="ws-stat__value">{{ count(project.usage?.messages) }}</span>
        </div>
      </section>

      <div class="space-y-6">
        <SettingsSection title="Keys" description="What your apps and your backend use to reach Marpokat.">
          <SettingsRow v-if="config?.chatApiUrl" label="Chat API" hint="The address in your apps and backend.">
            <span class="ws-mono">{{ config.chatApiUrl }}</span>
            <template #action><CopyButton :value="config.chatApiUrl" label="Chat API address" /></template>
          </SettingsRow>
          <SettingsRow label="API key" hint="Public: goes into your apps. It never changes.">
            <span class="ws-mono">{{ project.api_key }}</span>
            <template #action><CopyButton :value="project.api_key" label="API key" /></template>
          </SettingsRow>
          <SettingsRow label="API secret" hint="Private: only on your backend. Shown once when made.">
            <span class="ws-mono soft">mps_••••••••••••••••</span>
            <template #action>
              <button type="button" class="mp-btn mp-btn--ghost" @click="rotateOpen = true">
                <RefreshCw :size="16" aria-hidden="true" /> Rotate
              </button>
            </template>
          </SettingsRow>
          <SettingsRow label="Project id" hint="The slug, in logs and support requests. It never changes.">
            <span class="ws-mono">{{ project.slug }}</span>
          </SettingsRow>
        </SettingsSection>

        <SettingsSection title="General">
          <SettingsRow
            label="Label"
            hint="Development, staging or production: so you can tell your projects apart. Nothing else changes."
          >
            <div class="max-w-xs">
              <EnvironmentSelect
                id="project-environment"
                :model-value="project.environment ?? ''"
                :disabled="savingLabel"
                @update:model-value="setEnvironment"
              />
            </div>
          </SettingsRow>
          <SettingsRow label="Name" hint="Only you see it.">
            <form v-if="editingName" class="flex flex-wrap items-start gap-2" novalidate @submit.prevent="saveName">
              <div class="min-w-0 flex-1">
                <FormField
                  v-model="nameForm.values.name"
                  name="project-name"
                  label="Project name"
                  :maxlength="100"
                  :error="nameForm.errors.name"
                />
              </div>
            </form>
            <span v-else>{{ project.name }}</span>
            <p v-if="nameForm.formError.value" class="error">{{ nameForm.formError.value }}</p>
            <template #action>
              <template v-if="editingName">
                <button type="button" class="mp-btn mp-btn--ghost" @click="editingName = false">Cancel</button>
                <button type="button" class="mp-btn mp-btn--primary" :disabled="nameForm.busy.value" @click="saveName">
                  {{ nameForm.busy.value ? 'Saving…' : 'Save' }}
                </button>
              </template>
              <button v-else type="button" class="mp-btn mp-btn--ghost" @click="startRename">Edit</button>
            </template>
          </SettingsRow>
        </SettingsSection>

        <SettingsSection
          title="What apps may do"
          description="Who may start a new conversation: only your backend, or also the apps of your users."
        >
          <div class="grid gap-3 px-6 pb-4">
            <InfoBox title="How this works">
              <dl class="grid gap-2.5">
                <div>
                  <dt class="text-[13px] font-semibold">Off: only through your backend (default, recommended)</dt>
                  <dd class="mt-0.5 text-mp-soft">
                    Your backend creates conversations with the server API (<code>POST /v1/server/channels/dm</code> and
                    <code>POST /v1/server/channels</code>), signed with the API secret. It can check your own rules
                    first, such as blocks, followers or privacy settings. Apps only open conversations your backend gave
                    them.
                  </dd>
                </div>
                <div>
                  <dt class="text-[13px] font-semibold">On: apps may also start them</dt>
                  <dd class="mt-0.5 text-mp-soft">
                    An app creates the conversation itself with its user token (<code>POST /v1/channels</code>), with
                    <strong>any user</strong> of the project. Your backend is not asked, so it cannot stop it.
                  </dd>
                </div>
                <div>
                  <dt class="text-[13px] font-semibold">Either way</dt>
                  <dd class="mt-0.5 text-mp-soft">
                    Conversations that already exist keep working, and so do sending, reading and reactions: these
                    switches only decide who may <em>create</em> a new one. Users still have to exist first (your
                    backend creates them), and apps never hold the API secret.
                  </dd>
                </div>
              </dl>
              <p class="mt-2.5 border-t border-dashed border-mp-line pt-2.5 text-mp-soft">
                Turn a switch on only if every user may talk to every other, as in a team chat or a demo. An app that
                lets people block each other should keep it off.
                <NuxtLink to="/docs/getting-started">How tokens work</NuxtLink>
              </p>
            </InfoBox>
            <FormAlert v-if="project.client_can_create_dm || project.client_can_create_group" tone="warn">
              Apps can start {{ openedTo }} with anyone in this project. Rules of your backend, such as blocks, are not
              checked for them.
            </FormAlert>
          </div>
          <SettingsRow
            label="Direct messages"
            hint="On: an app may open a one-to-one conversation with any user. Off: only your backend opens them."
          >
            <span class="soft text-sm">{{
              project.client_can_create_dm ? 'Allowed' : 'Only through your backend'
            }}</span>
            <template #action>
              <ToggleSwitch
                :model-value="project.client_can_create_dm ?? false"
                label="Apps may start direct messages"
                :disabled="savingPermission !== null"
                @update:model-value="setPermission('client_can_create_dm', $event)"
              />
            </template>
          </SettingsRow>
          <SettingsRow
            label="Groups"
            hint="On: an app may create a group and choose its members. Off: only your backend creates groups."
          >
            <span class="soft text-sm">{{
              project.client_can_create_group ? 'Allowed' : 'Only through your backend'
            }}</span>
            <template #action>
              <ToggleSwitch
                :model-value="project.client_can_create_group ?? false"
                label="Apps may create groups"
                :disabled="savingPermission !== null"
                @update:model-value="setPermission('client_can_create_group', $event)"
              />
            </template>
          </SettingsRow>
        </SettingsSection>

        <SettingsSection
          title="Push notifications"
          description="Marpokat wakes your app through Firebase Cloud Messaging, with your own Firebase project."
        >
          <SettingsRow
            label="Firebase"
            :hint="push?.configured ? 'The key is stored encrypted and never shown.' : 'Not set: nobody gets a push.'"
          >
            <span v-if="push?.configured" class="flex flex-col gap-0.5 text-sm">
              <span class="flex items-center gap-2 font-semibold"
                ><BellRing :size="16" aria-hidden="true" /> {{ push.firebase_project_id }}</span
              >
              <span class="ws-mono soft">{{ push.client_email }}</span>
            </span>
            <span v-else class="soft text-sm">Off</span>
            <template #action>
              <button type="button" class="mp-btn mp-btn--ghost" @click="openPush">
                <KeyRound :size="16" aria-hidden="true" /> {{ push?.configured ? 'Replace' : 'Set up' }}
              </button>
              <button v-if="push?.configured" type="button" class="mp-btn mp-btn--ghost" @click="removePushOpen = true">
                Remove
              </button>
            </template>
          </SettingsRow>
        </SettingsSection>

        <SettingsSection
          v-if="!project.delete_after"
          title="Danger zone"
          description="Switching off stops the project and keeps everything. Deleting removes it for good after 3 days."
          danger
        >
          <SettingsRow
            label="Status"
            :hint="
              project.suspended
                ? 'Suspended by Marpokat: only we can lift it.'
                : project.disabled
                  ? 'Off: apps and backend cannot use it.'
                  : 'Active.'
            "
          >
            <ProjectStatus :disabled="project.disabled" :suspended="project.suspended" />
            <template v-if="!project.suspended || !project.disabled" #action>
              <button
                type="button"
                class="mp-btn"
                :class="project.disabled ? 'mp-btn--primary' : 'mp-btn--ghost'"
                @click="powerOpen = true"
              >
                <Power v-if="project.disabled" :size="16" aria-hidden="true" />
                <PowerOff v-else :size="16" aria-hidden="true" />
                {{ project.disabled ? 'Switch on' : 'Switch off' }}
              </button>
            </template>
          </SettingsRow>
          <SettingsRow
            label="Delete the project"
            hint="Switched off now, removed with all its data after 3 days. You can restore it until then."
          >
            <span class="soft text-sm">Users, conversations, messages and files go too.</span>
            <template #action>
              <button type="button" class="mp-btn mp-btn--danger" @click="openDelete">
                <Trash2 :size="16" aria-hidden="true" /> Delete
              </button>
            </template>
          </SettingsRow>
        </SettingsSection>
      </div>

      <!-- rotate: ask the password, then show the new secret once -->
      <PasswordConfirmDialog
        v-model:open="rotateOpen"
        title="Rotate the API secret?"
        description="A new secret is made and the current one stops working within 30 seconds. Your backend needs the new one before then."
        confirm-label="Rotate"
        danger
        :action="rotate"
      />
      <AppDialog :open="!!newSecret" title="Your new API secret" @update:open="(o) => !o && (newSecret = '')">
        <FormAlert tone="warn">Copy it now. It is shown <strong>only this once</strong>.</FormAlert>
        <div class="mt-4 flex items-center gap-2">
          <code class="inline-code ws-mono min-w-0 flex-1 py-2">{{ newSecret }}</code>
          <CopyButton :value="newSecret" label="API secret" />
        </div>
        <div class="mt-6 flex justify-end">
          <button type="button" class="mp-btn mp-btn--primary" @click="newSecret = ''">I saved it</button>
        </div>
      </AppDialog>

      <AppDialog
        v-model:open="pushOpen"
        :title="push?.configured ? 'Replace push credentials' : 'Set up push notifications'"
        description="In the Firebase console: Project settings, Service accounts, Generate new private key. Paste the JSON file here."
      >
        <form class="space-y-4" novalidate @submit.prevent="savePush">
          <div>
            <label for="service-account" class="label">Service account key (JSON)</label>
            <textarea
              id="service-account"
              v-model="pushForm.serviceAccount"
              class="mp-input ws-mono"
              rows="6"
              spellcheck="false"
              placeholder='{ "type": "service_account", ... }'
              :aria-invalid="pushForm.fieldError ? 'true' : undefined"
            />
            <input type="file" accept="application/json,.json" class="hint" @change="readFile" />
            <p v-if="pushForm.fieldError" class="error">{{ pushForm.fieldError }}</p>
          </div>
          <FormField
            v-model="pushForm.password"
            name="push-password"
            label="Your password"
            type="password"
            autocomplete="current-password"
            :error="pushForm.error"
          />
          <div class="flex justify-end gap-2">
            <button type="button" class="mp-btn mp-btn--ghost" :disabled="pushForm.busy" @click="pushOpen = false">
              Cancel
            </button>
            <button class="mp-btn mp-btn--primary" :disabled="pushForm.busy">
              {{ pushForm.busy ? 'Saving…' : 'Save' }}
            </button>
          </div>
        </form>
      </AppDialog>

      <AppDialog
        v-model:open="deleteOpen"
        :title="`Delete ${project.name}?`"
        description="It is switched off now. After 3 days it is removed for good with its users, conversations, messages and files; until then you can restore it."
      >
        <form class="space-y-4" novalidate @submit.prevent="deleteProject">
          <FormField
            v-model="deleteForm.name"
            name="delete-name"
            :label="`Type ${project.name} to confirm`"
            autocomplete="off"
            :error="deleteForm.nameError"
          />
          <FormField
            v-model="deleteForm.password"
            name="delete-password"
            label="Your password"
            type="password"
            autocomplete="current-password"
            :error="deleteForm.error"
          />
          <div class="flex justify-end gap-2">
            <button type="button" class="mp-btn mp-btn--ghost" :disabled="deleteForm.busy" @click="deleteOpen = false">
              Cancel
            </button>
            <button class="mp-btn mp-btn--danger" :disabled="deleteForm.busy">
              {{ deleteForm.busy ? 'Deleting…' : 'Delete project' }}
            </button>
          </div>
        </form>
      </AppDialog>

      <PasswordConfirmDialog
        v-model:open="removePushOpen"
        title="Remove the push credentials?"
        description="Nobody in this project gets push notifications any more until you set them up again."
        confirm-label="Remove"
        danger
        :action="removePush"
      />
      <PasswordConfirmDialog
        v-model:open="powerOpen"
        :title="project.disabled ? 'Switch the project on?' : 'Switch the project off?'"
        :description="
          project.disabled
            ? 'Its apps and backend can use Marpokat again within 30 seconds.'
            : 'Its apps and backend stop working within 30 seconds. Nothing is deleted.'
        "
        :confirm-label="project.disabled ? 'Switch on' : 'Switch off'"
        :danger="!project.disabled"
        :action="setDisabled"
      />
    </template>
  </div>
</template>
