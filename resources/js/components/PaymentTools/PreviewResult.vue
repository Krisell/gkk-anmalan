<template>
  <div
    v-if="tool.previewData && !tool.result && !tool.executing"
    class="bg-blue-50 border border-blue-200 rounded-md p-4 mb-4"
  >
    <p class="text-sm text-blue-800">{{ tool.previewData.message }}</p>
    <ul v-if="tool.previewData.warnings?.length" class="mt-3 max-h-40 overflow-y-auto text-xs text-amber-800">
      <li v-for="(entry, i) in tool.previewData.warnings" :key="i" class="py-0.5">
        <i class="fa fa-exclamation-triangle mr-1"></i> {{ entry.message }}
      </li>
    </ul>
    <button
      v-if="tool.previewData.count > 0"
      @click="$emit('execute')"
      class="mt-3 px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-400 text-white text-sm font-medium rounded-md transition-colors duration-200"
    >
      Kör
    </button>
  </div>
  <div
    v-if="tool.result && !tool.executing && tool.result.failures?.length"
    class="bg-amber-50 border border-amber-200 rounded-md p-4 mb-4"
  >
    <p class="text-sm text-amber-800"><i class="fa fa-exclamation-triangle mr-1"></i> {{ tool.result.message }}</p>
    <ul class="mt-3 max-h-40 overflow-y-auto text-xs text-amber-800">
      <li v-for="(entry, i) in tool.result.failures" :key="i" class="py-0.5">{{ entry.message }}</li>
    </ul>
  </div>
  <div v-else-if="tool.result && !tool.executing" class="bg-green-50 border border-green-200 rounded-md p-4 mb-4">
    <p class="text-sm text-green-800"><i class="fa fa-check mr-1"></i> {{ tool.result.message }}</p>
  </div>
  <div v-if="tool.error" class="bg-red-50 border border-red-200 rounded-md p-4 mb-4">
    <p class="text-sm text-red-800"><i class="fa fa-exclamation-triangle mr-1"></i> {{ tool.error }}</p>
  </div>
</template>

<script setup>
defineProps({ tool: { type: Object, required: true } })
defineEmits(['execute'])
</script>
