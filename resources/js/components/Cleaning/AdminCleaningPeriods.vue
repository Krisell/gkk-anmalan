<template>
  <ul class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
    <li
      v-for="period in periods"
      :key="period.id"
      :data-testid="`period-${period.id}`"
      class="flex flex-wrap items-center gap-x-6 gap-y-2 border-b border-gray-200 px-4 py-3 last:border-b-0"
    >
      <div class="w-44 shrink-0">
        <div class="text-sm font-medium text-gray-900">Vecka {{ period.weeks }}</div>
        <div class="text-xs text-gray-500">{{ period.dates }}</div>
      </div>
      <div class="flex min-w-0 flex-1 basis-72 flex-wrap items-center gap-2">
        <span
          v-for="cleaner in period.cleaners"
          :key="cleaner.id"
          v-tooltip="tooltip(cleaner)"
          class="inline-flex items-center gap-1.5 rounded-full bg-gkk/10 py-1 pl-3 pr-2 text-sm text-gkk"
        >
          <i v-if="cleaner.picked" class="fa fa-hand-pointer-o text-xs" aria-label="Valde själv"></i>
          {{ cleaner.name }}
          <button
            type="button"
            class="cursor-pointer text-gkk/60 hover:text-gkk"
            :aria-label="`Ta bort ${cleaner.name} från vecka ${period.weeks}`"
            @click="$emit('remove', period, cleaner)"
          >
            <i class="fa fa-times" aria-hidden="true"></i>
          </button>
        </span>
        <span v-if="!picking && period.cleaners.length < 3" class="text-xs font-medium text-amber-700"
          >Få i gruppen</span
        >
        <select
          class="rounded-lg border border-gray-300 py-1 pl-2 pr-9 text-sm text-gray-600 focus:border-gkk focus:outline-hidden focus:ring-1 focus:ring-gkk"
          :aria-label="`Lägg till i vecka ${period.weeks}`"
          @change="add(period, $event.target)"
        >
          <option value="">Lägg till …</option>
          <option v-for="member in available(period)" :key="member.id" :value="member.id">{{ member.name }}</option>
        </select>
        <CleaningTaskStatus class="basis-full" :period="period" />
      </div>
    </li>
  </ul>
</template>

<script setup>
import CleaningTaskStatus from './CleaningTaskStatus.vue'

const props = defineProps({
  picking: Boolean,
  periods: { type: Array, required: true },
  members: { type: Array, required: true },
})
const emit = defineEmits(['add', 'remove'])

function tooltip({ id, picked }) {
  const date = props.members.find((member) => member.id === id)?.last_visited_on
  const lastVisit = date ? `Senast på Insidan ${date}` : 'Har aldrig varit på Insidan'
  return picked ? `Valde perioden själv. ${lastVisit}` : lastVisit
}

function available(period) {
  return props.members.filter(
    (member) => !member.exempt && !period.cleaners.some((cleaner) => cleaner.id === member.id),
  )
}

function add(period, select) {
  emit('add', period, Number(select.value))
  select.value = ''
}
</script>
