<script setup lang="ts">
import MpLogo from '@marpokat/theme/MpLogo.vue'

const NARRATIV_URL = 'https://narrativ.rizkysiregar.my.id'

const facts = [
  { title: 'Web and Android', body: 'The web SDK and the Kotlin library carry every direct message.' },
  { title: 'Push notifications', body: 'New messages reach people even when the app is closed.' },
  { title: 'Unread counts, offline cache', body: 'Each account keeps its own cache, so threads open instantly.' },
  { title: 'Its own accounts', body: 'Narrativ’s backend signs the tokens; Marpokat never sees a password.' },
]
</script>

<template>
  <!-- social proof: a real app that runs its chat on Marpokat. The right side is drawn in Narrativ's own colours,
       which stay the same in light and dark, as the app itself does. -->
  <section
    class="mt-14 grid overflow-hidden rounded-mp-lg border border-mp-line bg-mp-surface md:grid-cols-[1.05fr_.95fr]"
    aria-labelledby="showcase-title"
  >
    <div class="flex flex-col p-6 sm:p-10">
      <span class="kicker flex items-center gap-2">
        <span class="relative flex size-2" aria-hidden="true">
          <span class="absolute inline-flex size-full rounded-full bg-mp-success opacity-60 motion-safe:animate-ping" />
          <span class="relative inline-flex size-2 rounded-full bg-mp-success" />
        </span>
        In production
      </span>

      <div class="mt-5 flex items-center gap-3" aria-hidden="true">
        <svg class="size-10 shrink-0" viewBox="16 16 76 76">
          <rect x="16" y="16" width="76" height="76" rx="18" fill="#0d0b14" />
          <polygon
            points="54,24 28,39 28,69 54,84"
            fill="#C4AEF2"
            stroke="#C4AEF2"
            stroke-width="4"
            stroke-linejoin="round"
          />
          <polygon
            points="54,24 80,39 80,69 54,84"
            fill="#9F80DC"
            stroke="#9F80DC"
            stroke-width="4"
            stroke-linejoin="round"
          />
          <path
            d="M43 66V42L65 66V42"
            fill="none"
            stroke="#150F26"
            stroke-width="7.5"
            stroke-linecap="round"
            stroke-linejoin="round"
          />
        </svg>
        <span class="font-display text-lg font-extrabold tracking-[0.14em]">NARRATIV</span>
        <span class="soft text-lg">×</span>
        <MpLogo class="size-10 shrink-0" decorative />
      </div>

      <h2 id="showcase-title" class="mt-5 text-3xl leading-tight sm:text-4xl">Narrativ talks through Marpokat.</h2>
      <p class="soft mt-3 max-w-lg">
        Narrativ is a social app for sharing stories and following the people you like. Every direct message between its
        users, on the web and on Android, travels through Marpokat.
      </p>

      <ul class="mt-7 grid gap-x-6 gap-y-4 sm:grid-cols-2">
        <li v-for="fact in facts" :key="fact.title" class="flex gap-3">
          <svg
            class="mt-0.5 size-5 shrink-0 text-mp-primary"
            viewBox="0 0 20 20"
            fill="none"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <circle cx="10" cy="10" r="8.5" stroke-width="1.6" opacity=".35" />
            <path d="m6.5 10.2 2.3 2.3 4.7-4.9" />
          </svg>
          <span>
            <span class="block text-sm font-bold">{{ fact.title }}</span>
            <span class="soft block text-sm">{{ fact.body }}</span>
          </span>
        </li>
      </ul>

      <div class="mt-8 flex flex-wrap items-center gap-3 md:mt-auto md:pt-8">
        <a :href="NARRATIV_URL" target="_blank" rel="noopener" class="mp-btn mp-btn--ghost">
          Visit Narrativ
          <svg
            class="size-4"
            viewBox="0 0 16 16"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            aria-hidden="true"
          >
            <path d="M5 11 11 5M6 5h5v5" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </a>
        <span class="soft text-sm">Your app could be next.</span>
      </div>
    </div>

    <!-- a picture of a Narrativ message thread -->
    <div
      class="relative flex items-center justify-center overflow-hidden bg-[#0d0b14] px-6 pt-10 pb-16 sm:px-10"
      aria-hidden="true"
    >
      <div class="showcase-glow pointer-events-none absolute inset-0" />

      <div
        class="relative w-full max-w-[300px] rounded-[28px] border border-white/10 bg-[#15121f] p-3 shadow-[0_30px_60px_-20px_rgb(0_0_0/0.7)] motion-safe:transition-transform motion-safe:duration-500 md:rotate-2 md:hover:rotate-0"
      >
        <div class="flex items-center gap-2.5 border-b border-white/10 px-2 pt-1 pb-3">
          <span
            class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-[#C4AEF2] to-[#9F80DC] text-xs font-bold text-[#150F26]"
            >DA</span
          >
          <span class="min-w-0 flex-1">
            <span class="block truncate text-sm font-bold text-white">Dimas Aditya</span>
            <span class="flex items-center gap-1 text-[11px] text-[#C4AEF2]">
              <span class="size-1.5 rounded-full bg-emerald-400" />
              Online
            </span>
          </span>
        </div>

        <div class="flex flex-col gap-2 px-1 py-3 text-[13px] leading-snug">
          <div
            class="mr-6 flex items-center gap-2 self-start rounded-2xl rounded-bl-md border border-white/10 bg-white/5 p-1.5 pr-3 text-white/90"
          >
            <span class="h-12 w-9 shrink-0 rounded-lg bg-gradient-to-b from-[#f6b37f] via-[#d26f8f] to-[#4b2a6b]" />
            <span>
              <span class="block text-[10px] tracking-wide text-[#C4AEF2] uppercase">Replied to your story</span>
              That Bromo sunrise 😍
            </span>
          </div>
          <div class="ml-10 self-end rounded-2xl rounded-br-md bg-[#9F80DC] px-3 py-2 text-[#150F26]">
            Thank you! Posting the rest tonight.
          </div>
          <div class="mr-10 self-start rounded-2xl rounded-bl-md bg-white/10 px-3 py-2 text-white/90">
            Save me the one with the jeep 🙏
          </div>
          <div class="flex items-center gap-1 self-end text-[10px] text-white/45">
            Read
            <svg
              class="size-3.5 text-[#C4AEF2]"
              viewBox="0 0 16 16"
              fill="none"
              stroke="currentColor"
              stroke-width="1.8"
            >
              <path d="m1.5 8.5 3 3 6-7M7.5 11.5l.5.5 6-7.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </div>
        </div>

        <div class="flex items-center gap-2 rounded-full border border-white/10 bg-white/5 py-1.5 pr-1.5 pl-4">
          <span class="flex-1 text-xs text-white/40">Message…</span>
          <span class="grid size-7 place-items-center rounded-full bg-[#C4AEF2] text-[#150F26]">
            <svg class="size-3.5" viewBox="0 0 16 16" fill="currentColor">
              <path d="M2 8.5 14 2l-4 12-2.2-4.6L2 8.5Z" />
            </svg>
          </span>
        </div>
      </div>

      <span
        class="absolute bottom-4 left-1/2 flex -translate-x-1/2 items-center gap-1.5 rounded-full border border-white/10 bg-black/40 px-3 py-1 text-[11px] whitespace-nowrap text-white/75 backdrop-blur"
      >
        <MpLogo class="size-3.5" decorative />
        Chat powered by Marpokat
      </span>
    </div>
  </section>
</template>

<style scoped>
/* a class, not a style="" attribute: the CSP has no 'unsafe-inline' and docker/csp.mjs refuses style attributes */
.showcase-glow {
  background:
    radial-gradient(360px 240px at 85% 10%, rgb(159 128 220 / 0.38), transparent 70%),
    radial-gradient(300px 220px at 10% 95%, rgb(196 174 242 / 0.2), transparent 70%);
}
</style>
