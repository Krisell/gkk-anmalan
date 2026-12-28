<template>
  <div class="grid grid-cols-2 gap-2 text-left">
    <label class="block">
      <span class="mb-1 block text-xs text-gray-600">Datum</span>
      <input v-model="from" type="date" required :class="inputClass" />
    </label>
    <label class="block">
      <span class="mb-1 block text-xs text-gray-600">Till och med (om flera dagar)</span>
      <input v-model="to" type="date" :min="from" :class="inputClass" />
    </label>
  </div>
</template>

<script setup>
const from = defineModel('from', { type: String })
const to = defineModel('to', { type: String })

const inputClass =
  'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm focus:border-gkk focus:outline-hidden focus:ring-1 focus:ring-gkk'
</script>
