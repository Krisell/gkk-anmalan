<template>
  <div v-if="tool.executing || (tool.progress && !tool.result)" class="mb-4">
    <div v-if="tool.progress" class="mb-2">
      <div class="flex justify-between text-sm text-gray-600 mb-1">
        <span>{{ tool.progress.message }}</span>
        <span>{{ tool.progress.current }} / {{ tool.progress.total }}</span>
      </div>
      <div class="w-full bg-gray-200 rounded-full h-2.5">
        <div
          class="bg-blue-600 h-2.5 rounded-full transition-all duration-300"
          :style="{ width: (tool.progress.current / tool.progress.total) * 100 + '%' }"
        ></div>
      </div>
    </div>
    <div v-else class="flex items-center gap-2 text-sm text-gray-500">
      <i class="fa fa-spinner fa-spin"></i> Startar...
    </div>
    <div
      v-if="tool.streamLog && tool.streamLog.length > 0"
      class="mt-3 max-h-40 overflow-y-auto bg-gray-50 rounded-sm p-2"
    >
      <div
        v-for="(entry, i) in tool.streamLog"
        :key="i"
        class="text-xs py-0.5"
        :class="entry.status === 'error' ? 'text-red-600' : 'text-gray-600'"
      >
        {{ entry.message }}
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({ tool: { type: Object, required: true } })
</script>
