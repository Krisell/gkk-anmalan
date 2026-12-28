<template>
  <div class="flex items-start gap-1 rounded-lg pr-1 transition-colors hover:bg-gkk/5">
    <button
      type="button"
      class="flex min-w-0 flex-1 items-stretch gap-3 px-2 py-2 text-left"
      :class="{ 'opacity-60': occurrence.done }"
      @click="$emit('select', occurrence)"
    >
      <span class="w-1 shrink-0 rounded-full" :style="barStyle" aria-hidden="true"></span>
      <span class="min-w-0">
        <span
          class="block text-sm leading-snug font-semibold text-gray-900"
          :class="{ 'line-through': occurrence.done }"
          >{{ occurrence.item.title }}</span
        >
        <span class="block text-xs text-gray-500">
          {{ occurrence.approximate ? 'Ungefär: ' : '' }}{{ describeWhen(occurrence, year) }}
        </span>
        <DeadlineLabel :occurrence="occurrence" />
      </span>
    </button>
    <DoneButton class="mt-2" :occurrence="occurrence" @toggle="$emit('toggle', occurrence)" />
  </div>
</template>

<script setup>
import { computed } from 'vue'
import DeadlineLabel from './DeadlineLabel.vue'
import DoneButton from './DoneButton.vue'
import { categoryOf, describeWhen } from '@/utils/yearPlan.js'

const props = defineProps({
  occurrence: { type: Object, required: true },
  year: { type: Number, required: true },
})

defineEmits(['select', 'toggle'])

/** Dashed for an approximate time, as in the wheel. */
const barStyle = computed(() => {
  const { color } = categoryOf(props.occurrence.item)
  return {
    background: props.occurrence.approximate ? `repeating-linear-gradient(${color} 0 4px, transparent 4px 7px)` : color,
  }
})
</script>
