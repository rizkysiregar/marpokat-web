<!-- The avatar of the theme: a drop with the initials, in one of five tones chosen from the name. -->
<script setup lang="ts">
import { avatarTone, initials } from '@marpokat/theme'

const props = defineProps<{ name: string; tone?: 1 | 2 | 3 | 4 | 5 }>()
const label = computed(() => initials(props.name))
const dataTone = computed(() => props.tone ?? avatarTone(props.name))
</script>

<template>
  <span class="mp-avatar" :data-tone="dataTone" role="img" :aria-label="name">{{ label }}</span>
</template>
