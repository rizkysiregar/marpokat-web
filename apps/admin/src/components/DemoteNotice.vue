<!--
  Administrators cannot act on other administrators (a leaked admin session must not take them down). To act on
  one, an operator first takes their admin rights away with the CLI; this shows the command, ready to copy.
-->
<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useQuasar } from 'quasar'
import { demoteCommand } from '@marpokat/console-client/format'
import { loadConfig } from '@/config'
import SectionCard from './SectionCard.vue'

const props = defineProps<{ email: string; what: string }>()
const $q = useQuasar()
const namespace = ref('')
onMounted(async () => (namespace.value = (await loadConfig()).kubernetesNamespace))
const command = computed(() => demoteCommand(props.email, namespace.value))

async function copy() {
  try {
    await navigator.clipboard.writeText(command.value)
    $q.notify({ type: 'positive', message: 'Command copied.' })
  } catch {
    $q.notify({ type: 'negative', message: 'Your browser did not allow copying. Select the command and copy it.' })
  }
}
</script>

<template>
  <SectionCard
    title="Owned by a platform administrator"
    :subtitle="`Admins cannot suspend or delete ${what} of another admin.`"
  >
    <div class="q-px-lg q-pb-lg">
      <p class="mp-soft q-mb-sm">
        To act on it, first take the admin rights of <strong>{{ email }}</strong> away from a machine with access to the
        cluster, then come back to this page:
      </p>
      <div class="row items-center no-wrap q-gutter-sm">
        <code class="mp-command col">{{ command }}</code>
        <q-btn flat rounded no-caps icon="content_copy" label="Copy" @click="copy" />
      </div>
    </div>
  </SectionCard>
</template>
