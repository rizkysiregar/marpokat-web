<script setup lang="ts">
import { environmentOptions } from '@marpokat/console-client/format'

const model = defineModel<string>({ required: true })
defineProps<{ id: string; disabled?: boolean }>()
</script>

<template>
  <select :id="id" v-model="model" class="mp-input" :disabled="disabled">
    <option v-for="o in environmentOptions" :key="o.value" :value="o.value">{{ o.label }}</option>
  </select>
</template>
