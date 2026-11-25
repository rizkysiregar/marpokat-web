<!--
  Cloudflare Turnstile (the robot check of sign up and password reset, marpokat PLAN D72). The widget gives a token,
  the form sends it, and the server checks it with the secret key. Without a site key in /config.json nothing is shown
  and the token stays empty (the server then has no check either, or refuses: it decides).
-->
<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'

declare global {
  interface Window {
    turnstile?: {
      render: (el: HTMLElement, opts: Record<string, unknown>) => string
      reset: (id: string) => void
      remove: (id: string) => void
    }
  }
}

const token = defineModel<string>({ required: true })
const props = defineProps<{ siteKey: string; error?: string }>()
const box = ref<HTMLElement>()
let widgetId: string | undefined

const SCRIPT = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'
let loading: Promise<void> | undefined
function loadScript(): Promise<void> {
  if (window.turnstile) return Promise.resolve()
  loading ??= new Promise((resolve, reject) => {
    const s = document.createElement('script')
    s.src = SCRIPT
    s.async = true
    s.onload = () => resolve()
    s.onerror = () => reject(new Error('turnstile did not load'))
    document.head.appendChild(s)
  })
  return loading
}

async function render() {
  if (!props.siteKey) return
  await loadScript()
  // the box is inside v-if="siteKey": when the site key arrives after the page mounted (config.json is fetched then),
  // it only exists once Vue has patched the DOM
  await nextTick()
  if (!window.turnstile || !box.value || widgetId) return
  widgetId = window.turnstile.render(box.value, {
    sitekey: props.siteKey,
    theme: 'auto',
    callback: (t: string) => (token.value = t),
    'expired-callback': () => (token.value = ''),
    'error-callback': () => (token.value = ''),
  })
}

/** A token is good for one check: after the form was sent (and refused), get a fresh one. */
function reset() {
  token.value = ''
  if (widgetId && window.turnstile) window.turnstile.reset(widgetId)
}
defineExpose({ reset })

onMounted(() => render().catch(() => {}))
watch(
  () => props.siteKey,
  () => {
    // a new site key needs a new widget: the old one's tokens would be refused
    if (widgetId && window.turnstile) window.turnstile.remove(widgetId)
    widgetId = undefined
    token.value = ''
    render().catch(() => {})
  },
  { flush: 'post' },
)
onBeforeUnmount(() => {
  if (widgetId && window.turnstile) window.turnstile.remove(widgetId)
})
</script>

<template>
  <div v-if="siteKey">
    <div ref="box" />
    <p v-if="error" class="error" role="alert">{{ error }}</p>
  </div>
</template>
