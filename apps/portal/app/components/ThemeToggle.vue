<!-- Light / dark. The first click makes the choice explicit (and remembered); until then the system decides. -->
<script setup lang="ts">
import { getThemeMode, toggleThemeMode, type ThemeMode } from '@marpokat/theme'

defineProps<{ onskin?: boolean }>()
const mode = ref<ThemeMode>('light')
onMounted(() => (mode.value = getThemeMode()))
</script>

<template>
  <button
    type="button"
    class="mp-btn"
    :class="onskin ? 'mp-btn--onskin' : 'mp-btn--ghost'"
    :aria-pressed="mode === 'dark'"
    @click="mode = toggleThemeMode()"
  >
    <svg
      v-if="mode === 'light'"
      width="18"
      height="18"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      stroke-width="2"
      stroke-linecap="round"
      stroke-linejoin="round"
      aria-hidden="true"
    >
      <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z" />
    </svg>
    <svg
      v-else
      width="18"
      height="18"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      stroke-width="2"
      stroke-linecap="round"
      stroke-linejoin="round"
      aria-hidden="true"
    >
      <circle cx="12" cy="12" r="4" />
      <path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
    </svg>
    <span class="hidden sm:inline">{{ mode === 'dark' ? 'Light mode' : 'Dark mode' }}</span>
  </button>
</template>
