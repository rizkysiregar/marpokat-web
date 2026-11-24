<script setup lang="ts">
const model = defineModel<string>({ required: true })
const props = withDefaults(
  defineProps<{
    name: string
    label: string
    type?: string
    hint?: string
    error?: string
    autocomplete?: string
    maxlength?: number
    required?: boolean
  }>(),
  { type: 'text', required: true },
)
const id = computed(() => `field-${props.name}`)
const described = computed(
  () =>
    [props.error ? `${id.value}-error` : '', props.hint ? `${id.value}-hint` : ''].filter(Boolean).join(' ') ||
    undefined,
)
</script>

<template>
  <div>
    <label :for="id" class="label">{{ label }}</label>
    <input
      :id="id"
      v-model="model"
      :name="name"
      :type="type"
      class="mp-input"
      :required="required"
      :autocomplete="autocomplete"
      :maxlength="maxlength"
      :aria-invalid="error ? 'true' : undefined"
      :aria-describedby="described"
    />
    <p v-if="hint" :id="`${id}-hint`" class="hint">{{ hint }}</p>
    <p v-if="error" :id="`${id}-error`" class="error">{{ error }}</p>
  </div>
</template>
