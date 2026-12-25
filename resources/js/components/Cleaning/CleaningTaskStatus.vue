<template>
  <details v-if="period.tasks.length" class="text-xs text-gray-500">
    <summary class="cursor-pointer" :class="{ 'text-green-700': done === period.tasks.length }">
      {{ done === period.tasks.length ? 'Allt är gjort' : `${done} av ${period.tasks.length} gjort` }}
    </summary>
    <ul class="mt-1 space-y-0.5">
      <li v-for="task in period.tasks" :key="task.key">
        <i
          :class="['fa fa-fw', task.done ? 'fa-check text-green-700' : 'fa-minus text-gray-300']"
          aria-hidden="true"
        ></i>
        {{ task.name }}
        <template v-if="task.done">({{ doneBy(task) }})</template>
      </li>
    </ul>
  </details>
</template>

<script setup>
import { computed } from 'vue'
import { doneBy } from '../../utils/cleaning.js'

const props = defineProps({ period: { type: Object, required: true } })

const done = computed(() => props.period.tasks.filter((task) => task.done).length)
</script>
