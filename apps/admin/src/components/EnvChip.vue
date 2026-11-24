<script setup lang="ts">
import { environmentName } from '@marpokat/console-client/format'

defineProps<{ env?: string | null }>()
</script>

<template>
  <span v-if="env" class="mp-chip mp-chip--plain" :class="`mp-env--${env}`">{{ environmentName(env) }}</span>
</template>
