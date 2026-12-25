<template>
  <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-4 overflow-hidden">
    <div class="px-6 py-4 hover:bg-gray-50 transition-colors cursor-pointer" @click="open = !open">
      <div class="flex justify-between items-center">
        <div>
          <h3 class="text-lg font-medium text-gray-900">{{ title }}</h3>
          <p class="text-sm text-gray-500 mt-1">{{ description }}</p>
        </div>
        <i class="fa text-gray-400" :class="open ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
      </div>
    </div>
    <div v-show="open" class="px-6 py-4 border-t border-gray-200">
      <slot></slot>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

defineProps({
  title: { type: String, required: true },
  description: { type: String, required: true },
})

const open = ref(false)
</script>
