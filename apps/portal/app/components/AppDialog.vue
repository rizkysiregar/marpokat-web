<!--
  A modal dialog on the native <dialog> element: focus is kept inside, Escape closes it, the page behind is inert.
  v-model:open opens and closes it.
-->
<script setup lang="ts">
const open = defineModel<boolean>('open', { required: true })
defineProps<{ title: string; description?: string }>()
const el = ref<HTMLDialogElement>()

watch(
  open,
  (o) => {
    if (!el.value) return
    if (o && !el.value.open) el.value.showModal()
    if (!o && el.value.open) el.value.close()
  },
  { flush: 'post' },
)
onMounted(() => {
  if (open.value) el.value?.showModal()
})
</script>

<template>
  <dialog ref="el" class="ws-dialog" :aria-label="title" @close="open = false">
    <div class="p-6">
      <h2 class="text-xl">{{ title }}</h2>
      <p v-if="description" class="soft mt-2 text-sm">{{ description }}</p>
      <div class="mt-5"><slot /></div>
    </div>
  </dialog>
</template>
