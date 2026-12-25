<template>
  <div :role="kind === 'error' ? 'alert' : 'status'" class="flex gap-3 rounded-xl p-4 text-sm ring-1" :class="look.box">
    <i class="fa mt-0.5" :class="look.icon"></i>
    <div class="min-w-0 break-words"><slot /></div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const LOOKS = {
  error: { box: 'bg-red-50 text-red-700 ring-red-200', icon: 'fa-exclamation-circle' },
  success: { box: 'bg-green-50 text-green-800 ring-green-200', icon: 'fa-check-circle' },
  info: { box: 'bg-gkk/5 text-gray-600 ring-gkk/10', icon: 'fa-info-circle text-gkk' },
}

const props = defineProps({ kind: { type: String, default: 'info' } })
const look = computed(() => LOOKS[props.kind])
</script>
