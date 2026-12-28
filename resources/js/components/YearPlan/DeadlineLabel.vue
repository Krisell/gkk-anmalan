<template>
  <span v-if="isOverdue(occurrence, today)" class="block text-xs font-semibold text-[#c7453d]">
    <i class="fa fa-exclamation-circle mr-1" aria-hidden="true"></i>Tiden har gått ut
  </span>
  <span v-else-if="occurrence.item.remind_days_before && !occurrence.done" class="block text-xs font-medium text-gkk">
    <i class="fa fa-bell-o mr-1" aria-hidden="true"></i>Viktig deadline
  </span>
</template>

<script setup>
import { toDateString } from '@/utils/date.js'
import { isOverdue } from '@/utils/yearPlan.js'

defineProps({ occurrence: { type: Object, required: true } })

const today = toDateString(new Date())
</script>
