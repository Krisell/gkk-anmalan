<template>
  <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
    <section
      v-for="month in shownMonths"
      :key="month.key"
      class="flex flex-col rounded-2xl bg-white p-4 shadow-sm ring-1 transition-shadow hover:shadow-md"
      :class="month.isCurrent ? 'ring-2 ring-gkk' : 'ring-gray-900/5'"
      :aria-label="month.name"
    >
      <div class="mb-3 flex items-baseline justify-between px-1">
        <h2 class="text-lg font-bold tracking-tight text-gkk first-letter:uppercase">{{ month.name }}</h2>
        <span v-if="month.occurrences.length" class="rounded-full bg-gkk/5 px-2 py-0.5 text-xs font-medium text-gkk">
          {{ month.occurrences.length }}
        </span>
      </div>

      <div class="grid grid-cols-[1.5rem_repeat(7,1fr)] text-center text-xs" aria-hidden="true">
        <span class="pb-1.5 text-[10px] text-gray-300">v.</span>
        <span
          v-for="(weekday, index) in 'MTOTFLS'"
          :key="index"
          class="pb-1.5 text-[11px] font-semibold"
          :class="index > 4 ? 'text-gkk-lightest' : 'text-gray-400'"
          >{{ weekday }}</span
        >
        <template v-for="week in month.weeks" :key="week.number">
          <span class="flex h-7 items-center justify-center text-[10px] text-gray-300">{{ week.number }}</span>
          <span v-for="(day, index) in week.days" :key="index" class="relative flex h-10 flex-col items-center">
            <template v-if="day">
              <span
                v-if="day.fill"
                class="absolute inset-x-0 top-0 h-7 transition-opacity"
                :class="[
                  { 'rounded-l-full': day.fill.starts, 'rounded-r-full': day.fill.ends },
                  isDimmed(day.fill.key) && 'opacity-20',
                ]"
                :style="{ backgroundColor: day.fill.color }"
              ></span>
              <span
                class="relative flex h-7 w-7 items-center justify-center rounded-full"
                :class="[
                  day.fill?.solid ? 'font-bold text-white' : index > 4 ? 'text-gray-400' : 'text-gray-700',
                  { 'font-bold ring-2 ring-[#c7453d]': day.date === today },
                ]"
                >{{ day.number }}</span
              >
              <span
                v-for="bar in day.bars"
                :key="bar.key"
                class="absolute inset-x-0 h-[3px] transition-opacity"
                :class="[
                  { 'left-1 rounded-l-full': bar.starts, 'right-1 rounded-r-full': bar.ends },
                  isDimmed(bar.key) && 'opacity-20',
                ]"
                :style="{ top: `${28 + bar.row * 4}px`, backgroundColor: bar.color }"
              ></span>
            </template>
          </span>
        </template>
      </div>

      <div v-if="month.occurrences.length" class="mt-2 border-t border-gray-100 pt-2">
        <OccurrenceRow
          v-for="occurrence in month.occurrences"
          :key="occurrence.key"
          :occurrence="occurrence"
          :year="month.year"
          @select="$emit('select', $event)"
          @toggle="$emit('toggle', $event)"
          @mouseenter="pointedAt = occurrence.key"
          @mouseleave="pointedAt = null"
          @focusin="pointedAt = occurrence.key"
          @focusout="pointedAt = null"
        />
      </div>
    </section>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import OccurrenceRow from './OccurrenceRow.vue'
import { getISOWeek, getSwedishMonthName, toDateString } from '@/utils/date.js'
import { categoryOf, dateString, daysInMonth, isInMonth } from '@/utils/yearPlan.js'

const props = defineProps({
  occurrences: { type: Array, required: true },
  /** Such as '2026-12', in order */
  months: { type: Array, required: true },
})

defineEmits(['select', 'toggle'])

/** The number of thin bars that fit below a day. */
const BAR_ROWS = 3
/** Something longer than this gets a light color, so that it doesn't take over the month. */
const SOLID_DAYS = 7

const today = toDateString(new Date())
const pointedAt = ref(null)
const isDimmed = (key) => pointedAt.value !== null && pointedAt.value !== key

const length = ({ starts_on, ends_on }) => (new Date(ends_on) - new Date(starts_on)) / 86400000 + 1
const includes = ({ starts_on, ends_on }, date) => starts_on <= date && ends_on >= date

/** How an occurrence looks on one of its days, joined with the days next to it. */
function piece(occurrence, date, weekday, isLastDay) {
  return {
    key: occurrence.key,
    starts: occurrence.starts_on === date || weekday === 0 || date.endsWith('-01'),
    ends: occurrence.ends_on === date || weekday === 6 || isLastDay,
  }
}

const shownMonths = computed(() =>
  props.months.map((key) => {
    const [year, number] = key.split('-').map(Number)
    const index = number - 1
    const count = daysInMonth(year, number)
    const blanks = (new Date(year, index, 1).getDay() + 6) % 7
    const occurrences = props.occurrences.filter((occurrence) => isInMonth(occurrence, year, number))
    // Exact dates fill the days, the shortest on top. The approximate ones are thin bars below the days.
    const exact = occurrences.filter(({ approximate }) => !approximate).sort((a, b) => length(a) - length(b))
    const bars = occurrences.filter(({ approximate }) => approximate).slice(0, BAR_ROWS)

    const cells = Array.from({ length: Math.ceil((blanks + count) / 7) * 7 }, (_, cell) => {
      const day = cell - blanks + 1
      if (day < 1 || day > count) return null

      const date = dateString(year, number, day)
      const filling = exact.find((occurrence) => includes(occurrence, date))
      const solid = filling && length(filling) <= SOLID_DAYS

      return {
        number: day,
        date,
        fill: filling && {
          ...piece(filling, date, cell % 7, day === count),
          solid,
          color: categoryOf(filling.item).color + (solid ? '' : '2e'),
        },
        bars: bars
          .map((occurrence, row) => ({ occurrence, row }))
          .filter(({ occurrence }) => includes(occurrence, date))
          .map(({ occurrence, row }) => ({
            ...piece(occurrence, date, cell % 7, day === count),
            row,
            color: `${categoryOf(occurrence.item).color}80`,
          })),
      }
    })

    return {
      key,
      year,
      name: `${getSwedishMonthName(index)} ${year}`,
      isCurrent: today.startsWith(key),
      occurrences,
      weeks: Array.from({ length: cells.length / 7 }, (_, week) => ({
        number: getISOWeek(new Date(year, index, 1 - blanks + week * 7)),
        days: cells.slice(week * 7, week * 7 + 7),
      })),
    }
  }),
)
</script>
