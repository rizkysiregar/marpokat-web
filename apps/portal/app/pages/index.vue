<script setup lang="ts">
import MpLogo from '@marpokat/theme/MpLogo.vue'

useSeoMeta({
  title: 'Chat as a service for your app',
  description:
    'Chat as a service: direct messages, groups, media and reactions for your app, with SDKs for web and Android.',
})
</script>

<template>
  <div>
    <section
      class="hero-glow -mx-4 grid items-center gap-10 rounded-mp-lg px-4 py-10 sm:mx-0 sm:px-10 md:grid-cols-[1.1fr_.9fr] md:py-14"
    >
      <div>
        <span class="mp-badge mp-badge--soft">Chat as a service</span>
        <h1 class="mt-4 text-4xl leading-[1.05] sm:text-5xl">Add chat to your app in an afternoon.</h1>
        <p class="soft mt-5 max-w-xl text-lg">
          Direct messages, groups, photos and videos, reactions and push notifications, for your web and Android apps.
          Your app keeps its own users: Marpokat only carries the conversations.
        </p>
        <div class="mt-8 flex flex-wrap gap-3">
          <NuxtLink to="/register" class="mp-btn mp-btn--primary">Create a free account</NuxtLink>
          <NuxtLink to="/docs" class="mp-btn mp-btn--ghost">Read the docs</NuxtLink>
        </div>
      </div>

      <!-- a picture of what it carries: a small conversation, in the colours of the theme -->
      <figure class="card card--raised flex flex-col gap-3" aria-label="Example of a conversation">
        <figcaption class="flex items-center gap-3 border-b border-mp-line pb-3">
          <span class="mp-avatar" data-tone="1" aria-hidden="true">SW</span>
          <span
            ><span class="block font-display text-lg leading-none font-bold">Sari Wulandari</span
            ><span class="soft text-xs">Online</span></span
          >
        </figcaption>
        <div class="flex items-end gap-2">
          <span class="mp-avatar" data-tone="1" aria-hidden="true">SW</span>
          <div class="mp-bubble max-w-[85%]">Release 2.4 is on staging. Could you try it before lunch?</div>
        </div>
        <div class="flex justify-end"><div class="mp-bubble mp-bubble--out max-w-[85%]">On it, checking now.</div></div>
        <div class="flex items-end gap-2">
          <span class="mp-avatar" data-tone="3" aria-hidden="true">IN</span>
          <div class="mp-bubble max-w-[85%]">Thread notifications arrive instantly now 🥑</div>
        </div>
        <div class="flex items-end gap-2" aria-hidden="true">
          <span class="mp-avatar" data-tone="5">RK</span><span class="typing-dots"><i></i><i></i><i></i></span>
        </div>
      </figure>
    </section>

    <ShowcaseNarrativ />

    <section class="mt-14 grid gap-4 sm:grid-cols-3" aria-label="Features">
      <div class="card">
        <span class="kicker">Realtime</span>
        <h2 class="mt-3 text-xl">Fast, and nothing lost</h2>
        <p class="soft mt-2 text-sm">
          Messages arrive over WebSocket. A phone that was offline catches up exactly once when it is back: nothing is
          lost, nothing is doubled.
        </p>
      </div>
      <div class="card">
        <span class="kicker">Media</span>
        <h2 class="mt-3 text-xl">Photos, videos, reactions</h2>
        <p class="soft mt-2 text-sm">
          Uploads go straight to storage, thumbnails are made for you, and every conversation supports reactions,
          replies, edits and deletes.
        </p>
      </div>
      <div class="card">
        <span class="kicker">SDKs</span>
        <h2 class="mt-3 text-xl">Web and Android</h2>
        <p class="soft mt-2 text-sm">
          React hooks and a Kotlin library handle reconnecting, syncing, offline sending and a local cache. You build
          the screens.
        </p>
      </div>
    </section>

    <section class="mt-14">
      <h2 class="text-2xl">How it fits together</h2>
      <ol class="mt-5 grid gap-4 sm:grid-cols-3">
        <li class="card">
          <span class="mp-badge">1</span>
          <h3 class="mt-3 text-lg">Create a project</h3>
          <p class="soft mt-1 text-sm">You get an API key for your apps and a secret for your backend.</p>
        </li>
        <li class="card">
          <span class="mp-badge">2</span>
          <h3 class="mt-3 text-lg">Your backend signs tokens</h3>
          <p class="soft mt-1 text-sm">
            After your own login, it signs a short token for that user. Marpokat trusts nothing else.
          </p>
        </li>
        <li class="card">
          <span class="mp-badge">3</span>
          <h3 class="mt-3 text-lg">Your app connects</h3>
          <p class="soft mt-1 text-sm">
            The SDK connects with the key and the token, and your chat screens have their data.
          </p>
        </li>
      </ol>
    </section>

    <section
      class="mt-14 flex flex-col items-center gap-4 rounded-mp-lg bg-mp-skin px-6 py-12 text-center text-mp-on-skin"
    >
      <MpLogo class="size-14" decorative />
      <h2 class="text-3xl text-mp-on-skin">Ready when your app is.</h2>
      <p class="max-w-md text-mp-on-skin/80">
        Make an account, create a project, and have your first message going through before the coffee is cold.
      </p>
      <NuxtLink to="/register" class="mp-btn mp-btn--soft">Get your API key</NuxtLink>
    </section>
  </div>
</template>
