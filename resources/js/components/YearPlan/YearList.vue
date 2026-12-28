<template>
  <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xs">
    <p v-if="shownMonths.length === 0" class="px-6 py-6 text-center text-sm text-gray-500">Inget planerat.</p>
    <section v-for="month in shownMonths" :key="month.key" class="border-b border-gray-200 last:border-b-0">
      <h2 class="bg-gray-50 px-4 py-2 text-sm font-semibold text-gkk first-letter:uppercase sm:px-6">
        {{ month.name }}
      </h2>
      <div
        v-for="occurrence in month.occurrences"
        :key="occurrence.key"
        class="flex items-start gap-3 border-t border-gray-100 px-4 hover:bg-gkk/5 sm:px-6"
      >
        <DoneButton class="mt-2.5" :occurrence="occurrence" @toggle="$emit('toggle', occurrence)" />
        <button
          type="button"
          class="grid min-w-0 flex-1 gap-x-4 gap-y-1 py-3 text-left sm:grid-cols-[13rem_1fr_auto]"
          :class="{ 'opacity-60': occurrence.done }"
          @click="$emit('select', occurrence)"
        >
          <span class="text-sm text-gray-600">
            {{ describeWhen(occurrence, month.year) }}
            <span v-if="occurrence.approximate" class="block text-xs text-gray-400">Ungefär</span>
          </span>
          <span class="min-w-0">
            <span class="block text-sm font-medium text-gray-900" :class="{ 'line-through': occurrence.done }">{{
              occurrence.item.title
            }}</span>
            <DeadlineLabel :occurrence="occurrence" />
            <span v-if="occurrence.item.description" class="line-clamp-2 text-xs whitespace-pre-line text-gray-500">{{
              occurrence.item.description
            }}</span>
          </span>
          <span class="flex items-center gap-2 self-start text-xs text-gray-600">
            <span
              class="h-2.5 w-2.5 rounded-full"
              :style="{ backgroundColor: categoryOf(occurrence.item).color }"
              aria-hidden="true"
            ></span>
            {{ categoryOf(occurrence.item).name }}
          </span>
        </button>
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import DeadlineLabel from './DeadlineLabel.vue'
import DoneButton from './DoneButton.vue'
import { getSwedishMonthName } from '@/utils/date.js'
import { categoryOf, describeWhen } from '@/utils/yearPlan.js'

const props = defineProps({
  occurrences: { type: Array, required: true },
  /** Such as '2026-12', in order */
  months: { type: Array, required: true },
})

defineEmits(['select', 'toggle'])

/** Each occurrence is listed once, in the month it starts, or in the first one if it started before that. */
const shownMonths = computed(() =>
  props.months
    .map((key, index) => {
      const [year, number] = key.split('-').map(Number)
      return {
        key,
        year,
        name: `${getSwedishMonthName(number - 1)} ${year}`,
        occurrences: props.occurrences.filter(({ starts_on }) => {
          const month = starts_on.slice(0, 7)
          return month === key || (index === 0 && month < key)
        }),
      }
    })
    .filter(({ occurrences }) => occurrences.length),
)
</script>
