<template>
  <button
    v-if="canBeDone(occurrence)"
    type="button"
    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 text-xs transition-colors"
    :class="
      occurrence.done
        ? 'border-green-600 bg-green-600 text-white hover:border-green-700 hover:bg-green-700'
        : 'border-gray-300 bg-white text-transparent hover:border-green-600 hover:text-green-600'
    "
    :aria-label="`Klart: ${occurrence.item.title}`"
    :aria-pressed="Boolean(occurrence.done)"
    @click="$emit('toggle')"
  >
    <i class="fa fa-check" aria-hidden="true"></i>
  </button>
  <!-- Keeps the text in line with the others. -->
  <span v-else class="w-6 shrink-0" aria-hidden="true"></span>
</template>

<script setup>
import { canBeDone } from '@/utils/yearPlan.js'

defineProps({ occurrence: { type: Object, required: true } })
defineEmits(['toggle'])
</script>
