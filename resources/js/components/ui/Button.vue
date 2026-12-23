<template>
  <button
    class="filled-button inline-flex items-center px-4 py-2 border leading-5 font-medium rounded-md focus:outline-hidden focus-visible:ring-2 focus-visible:ring-gkk/50 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60 transition duration-150 ease-in-out"
    :class="classes"
  >
    <slot></slot>
  </button>
</template>

<script setup>
import { computed } from 'vue'

const { type = 'primary' } = defineProps({
  type: String,
})

const classes = computed(() => {
  if (type === 'secondary') {
    return 'bg-white text-gkk border-gkk hover:bg-gkk/5 text-sm active:bg-gkk/10'
  }

  if (type === 'danger') {
    return 'bg-[#c7453d] text-white border-transparent hover:bg-[#ab3730] text-sm active:bg-[#c7453d]'
  }

  if (type === 'warning') {
    return 'bg-[#f8c68a] text-amber-950 border-transparent hover:bg-[#f3b566] text-sm active:bg-[#f8c68a]'
  }

  return 'bg-gkk hover:bg-gkk-light text-white border-transparent text-sm active:bg-gkk'
})
</script>
