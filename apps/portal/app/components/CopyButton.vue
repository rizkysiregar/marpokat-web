<script setup lang="ts">
import { Check, Copy } from 'lucide-vue-next'

const props = defineProps<{ value: string; label?: string }>()
const copied = ref(false)
const { show } = useSnackbar()

async function copy() {
  try {
    await navigator.clipboard.writeText(props.value)
    copied.value = true
    show(`${props.label ?? 'Value'} copied`)
    setTimeout(() => (copied.value = false), 2000)
  } catch {
    show('Your browser did not allow copying. Select the text and copy it yourself.', 'error')
  }
}
</script>

<template>
  <button type="button" class="mp-btn mp-btn--ghost" :aria-label="`Copy ${label ?? 'value'}`" @click="copy">
    <Check v-if="copied" :size="16" aria-hidden="true" />
    <Copy v-else :size="16" aria-hidden="true" />
    <span>{{ copied ? 'Copied' : 'Copy' }}</span>
  </button>
</template>
