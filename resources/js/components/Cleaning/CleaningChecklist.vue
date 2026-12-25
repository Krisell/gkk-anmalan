<template>
  <section class="rounded-xl border border-gkk/30 bg-white p-5 shadow-xs ring-1 ring-gkk/20">
    <h2 class="font-semibold text-gray-900">Er städning, vecka {{ period.weeks }}</h2>
    <p class="mt-1 text-sm text-gray-600">Kryssa i det ni har gjort. Alla i gruppen ser och kan ändra listan.</p>
    <ul class="mt-3 space-y-2">
      <li v-for="task in tasks" :key="task.key">
        <label class="flex cursor-pointer items-start gap-3 text-sm text-gray-900">
          <input
            type="checkbox"
            class="mt-0.5 rounded text-gkk focus:ring-gkk"
            :checked="task.done !== null"
            :disabled="busy"
            @change="save(task, $event.target)"
          />
          <span>
            {{ task.name }}
            <span v-if="task.done" class="block text-xs text-gray-500">{{ doneBy(task) }}</span>
          </span>
        </label>
      </li>
    </ul>
    <p class="mt-4 text-sm text-gray-600">{{ supplies }}</p>
  </section>
</template>

<script setup>
import { getCurrentInstance, ref } from 'vue'
import axios from 'axios'
import { doneBy } from '../../utils/cleaning.js'

const props = defineProps({
  period: { type: Object, required: true },
  supplies: { type: String, required: true },
})

const toast = getCurrentInstance().appContext.config.globalProperties.$toast

const tasks = ref(props.period.tasks)
const busy = ref(false)

async function save(task, checkbox) {
  busy.value = true
  try {
    const url = `/cleaning/periods/${props.period.id}/tasks/${task.key}`
    tasks.value = (await axios({ method: checkbox.checked ? 'post' : 'delete', url })).data
  } catch {
    checkbox.checked = task.done !== null
    toast.error('Kunde inte spara. Ladda om sidan och försök igen.')
  } finally {
    busy.value = false
  }
}
</script>
