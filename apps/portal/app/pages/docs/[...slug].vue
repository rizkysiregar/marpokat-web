<script setup lang="ts">
const route = useRoute()
const path = computed(() =>
  route.path.replace(/\/$/, '') === '/docs' ? '/docs/getting-started' : route.path.replace(/\/$/, ''),
)

const { data: page } = await useAsyncData(`docs:${path.value}`, () => queryCollection('docs').path(path.value).first())
const { data: nav } = await useAsyncData('docs:nav', () =>
  queryCollection('docs').select('path', 'title', 'stem').order('stem', 'ASC').all(),
)

if (!page.value)
  throw createError({ statusCode: 404, statusMessage: 'This page of the docs does not exist', fatal: true })

useSeoMeta({ title: () => page.value?.title ?? 'Docs', description: () => page.value?.description })
</script>

<template>
  <div class="grid gap-10 md:grid-cols-[12rem_1fr]">
    <nav aria-label="Docs" class="md:sticky md:top-6 md:self-start">
      <span class="kicker">Docs</span>
      <ul class="mt-3 space-y-1">
        <li v-for="item in nav" :key="item.path">
          <NuxtLink :to="item.path" class="nav-link block" :aria-current="item.path === path ? 'page' : undefined">{{
            item.title
          }}</NuxtLink>
        </li>
      </ul>
    </nav>
    <article v-if="page" class="min-w-0">
      <header class="mb-8">
        <span v-if="page.kicker" class="kicker">{{ page.kicker }}</span>
        <h1 class="mt-3 text-4xl">{{ page.title }}</h1>
        <p v-if="page.description" class="soft mt-3 text-lg">{{ page.description }}</p>
      </header>
      <ContentRenderer :value="page" class="prose prose-mp max-w-none" />
    </article>
  </div>
</template>
