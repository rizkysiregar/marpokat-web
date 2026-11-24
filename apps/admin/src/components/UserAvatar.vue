<script setup lang="ts">
import { computed } from 'vue'
import { avatarTone, initials } from '@marpokat/theme'

const props = withDefaults(defineProps<{ name: string; size?: 'sm' | 'md' | 'lg' }>(), { size: 'md' })
const tone = computed(() => avatarTone(props.name))
</script>

<template>
  <span class="mp-avatar" :class="`mp-avatar--${size}`" :data-tone="tone" role="img" :aria-label="name">{{
    initials(name)
  }}</span>
</template>
