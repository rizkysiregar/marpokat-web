<!-- Active / off / suspended / being deleted, the same everywhere. -->
<script setup lang="ts">
import { computed } from 'vue'
import { shortDate } from '@marpokat/console-client/format'

const props = defineProps<{ disabled?: boolean; deleteAfter?: string | null; suspended?: boolean; offLabel?: string }>()
const state = computed(() =>
  props.deleteAfter
    ? { cls: 'mp-chip--off', text: `Deleting ${shortDate(props.deleteAfter)}` }
    : props.suspended
      ? { cls: 'mp-chip--off', text: 'Suspended' }
      : props.disabled
        ? { cls: 'mp-chip--off', text: props.offLabel ?? 'Off' }
        : { cls: 'mp-chip--on', text: 'Active' },
)
</script>

<template>
  <span class="mp-chip" :class="state.cls">{{ state.text }}</span>
</template>
