<template>
  <div>
    <label :for="id" class="mb-1.5 block text-sm font-medium text-gray-700">{{ label }}</label>
    <input
      :id="id"
      ref="field"
      v-model="model"
      required
      v-bind="$attrs"
      class="block w-full rounded-xl border-gray-300 px-4 py-3 text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-gkk focus:ring-gkk sm:text-sm"
    />
  </div>
</template>

<script setup>
import { onMounted, useTemplateRef } from 'vue'

defineOptions({ inheritAttrs: false })

const props = defineProps({
  id: { type: String, required: true },
  label: { type: String, required: true },
  // The browser only follows the autofocus attribute when a page is loaded, not when going to it within the app.
  focused: { type: Boolean, default: false },
})

const model = defineModel({ type: String, required: true })
const field = useTemplateRef('field')

onMounted(() => props.focused && field.value.focus())
</script>
