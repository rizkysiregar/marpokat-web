<!-- The logo: a halved avocado whose stone is a chat bubble. It follows light and dark through --mp-logo-*. -->
<script setup lang="ts">
withDefaults(defineProps<{ decorative?: boolean }>(), { decorative: false })
</script>

<template>
  <svg
    viewBox="0 0 64 64"
    :role="decorative ? 'presentation' : 'img'"
    :aria-label="decorative ? undefined : 'Marpokat'"
    :aria-hidden="decorative ? 'true' : undefined"
  >
    <path
      class="mp-logo-skin"
      d="M32 3C24 3 20 12 19 20 18 26 8 31 8 43c0 11 10 18 24 18s24-7 24-18c0-12-10-17-11-23C44 12 40 3 32 3z"
    />
    <path
      class="mp-logo-flesh"
      d="M32 9c-5.500 0-8 6-8.500 13S14 33 14 43c0 8 7.500 13 18 13s18-5 18-13c0-10-9-14-9.500-21S37.500 9 32 9z"
    />
    <circle class="mp-logo-pit" cx="32" cy="41" r="10" />
    <path class="mp-logo-pit" d="M25.500 47.500 22.500 54l8-4z" />
    <path
      d="M26.500 38a6.500 6.500 0 0 1 5.500-4"
      fill="none"
      stroke="#fff"
      stroke-opacity=".45"
      stroke-width="2"
      stroke-linecap="round"
    />
  </svg>
</template>
