<!-- Terms and Privacy: Markdown in content/legal, drafts until reviewed (see the comment at the top of each file). -->
<script setup lang="ts">
const props = defineProps<{ name: 'terms' | 'privacy' }>()
const { data: page } = await useAsyncData(`legal:${props.name}`, () =>
  queryCollection('legal').path(`/legal/${props.name}`).first(),
)
if (!page.value) throw createError({ statusCode: 404, fatal: true })
useSeoMeta({ title: page.value.title, description: page.value.description })
</script>

<template>
  <article v-if="page" class="mx-auto max-w-3xl">
    <header class="mb-8">
      <span class="kicker">Last updated {{ page.updated }}</span>
      <h1 class="mt-3 text-4xl">{{ page.title }}</h1>
      <p class="soft mt-3 text-lg">{{ page.lead }}</p>
    </header>
    <ContentRenderer :value="page" class="prose prose-mp max-w-none" />
  </article>
</template>
