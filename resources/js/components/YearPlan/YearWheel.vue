<template>
  <svg viewBox="-300 -300 600 600" class="wheel h-auto w-full select-none" role="group" :aria-label="`Årshjul ${year}`">
    <defs>
      <linearGradient :id="`${id}-selected`" x1="0" y1="0" x2="1" y2="1">
        <stop offset="0" stop-color="#45557e" />
        <stop offset="1" stop-color="#26345c" />
      </linearGradient>
      <filter :id="`${id}-shadow`" x="-30%" y="-30%" width="160%" height="160%">
        <feDropShadow dx="0" dy="2" stdDeviation="5" flood-color="#314270" flood-opacity="0.18" />
      </filter>
    </defs>

    <circle
      v-for="track in tracks"
      :key="track.radius"
      :r="track.radius"
      fill="none"
      stroke="#314270"
      :stroke-width="track.width"
      stroke-opacity="0.045"
    />

    <g
      v-for="month in months"
      :key="month.number"
      class="month cursor-pointer focus:outline-hidden"
      :class="{ selected: month.number === selectedMonth }"
      role="button"
      tabindex="0"
      :aria-label="`Visa ${month.name}`"
      :aria-pressed="month.number === selectedMonth"
      @click="$emit('update:selectedMonth', month.number)"
      @keydown.enter.space.prevent="$emit('update:selectedMonth', month.number)"
    >
      <path class="sector" :d="month.sector" fill="#314270" />
      <line v-bind="month.divider" stroke="#cbd2e1" stroke-width="1" stroke-dasharray="1 5" stroke-linecap="round" />
      <path
        class="header"
        :d="month.header"
        :fill="month.number === selectedMonth ? `url(#${id}-selected)` : '#e6eaf2'"
      />
      <path :id="`${id}-month-${month.number}`" :d="month.textLine" fill="none" />
      <text
        font-size="11.5"
        font-weight="700"
        letter-spacing="1.2"
        :fill="month.number === selectedMonth ? '#fff' : '#45557e'"
      >
        <textPath :href="`#${id}-month-${month.number}`" startOffset="50%" text-anchor="middle">
          {{ month.name.toUpperCase() }}
        </textPath>
      </text>
    </g>

    <g v-if="todayAngle !== null" class="pointer-events-none">
      <line v-bind="todayLine" stroke="#c7453d" stroke-width="1.5" stroke-linecap="round" />
      <circle :cx="todayLine.x2" :cy="todayLine.y2" r="4.5" fill="#c7453d" stroke="#fff" stroke-width="2" />
    </g>

    <g :key="year" class="items">
      <g
        v-for="arc in arcs"
        :key="arc.key"
        class="item cursor-pointer focus:outline-hidden"
        :class="{ done: arc.occurrence.done, dimmed: pointedAt && pointedAt.key !== arc.key }"
        role="button"
        tabindex="0"
        :aria-label="arc.label"
        @click="$emit('select', arc.occurrence)"
        @keydown.enter.space.prevent="$emit('select', arc.occurrence)"
        @mouseenter="pointedAt = arc.occurrence"
        @mouseleave="pointedAt = null"
        @focus="pointedAt = arc.occurrence"
        @blur="pointedAt = null"
      >
        <circle v-if="arc.dot" v-bind="arc.dot" :fill="arc.color" stroke="#fff" stroke-width="2" />
        <template v-else>
          <path :d="arc.shape" fill="#fff" />
          <path
            :d="arc.shape"
            :fill="arc.color"
            :fill-opacity="arc.occurrence.approximate ? 0.16 : 1"
            :stroke="arc.color"
            :stroke-opacity="arc.occurrence.approximate ? 0.75 : 0"
            stroke-width="1.25"
            stroke-dasharray="3 3"
          />
        </template>
        <template v-if="arc.text">
          <path :id="`${id}-arc-${arc.key}`" :d="arc.textLine" fill="none" />
          <text
            :font-size="fontSize"
            font-weight="600"
            :fill="arc.inside && !arc.occurrence.approximate ? '#fff' : arc.color"
          >
            <textPath :href="`#${id}-arc-${arc.key}`" :startOffset="arc.offset" :text-anchor="arc.anchor">
              {{ arc.text }}
            </textPath>
          </text>
        </template>
      </g>
    </g>

    <circle :r="hub" fill="#fff" :filter="`url(#${id}-shadow)`" />
    <foreignObject :x="-hub" :y="-hub" :width="hub * 2" :height="hub * 2" class="pointer-events-none">
      <div class="flex h-full flex-col items-center justify-center text-center" :style="{ padding: `${hub * 0.18}px` }">
        <template v-if="pointedAt">
          <span class="mb-1.5 h-1.5 w-8 rounded-full" :style="{ backgroundColor: categoryOf(pointedAt.item).color }" />
          <span class="line-clamp-3 text-[15px] leading-tight font-bold text-gkk">{{ pointedAt.item.title }}</span>
          <span class="mt-1 text-[11px] leading-tight text-gray-500">{{ describeWhen(pointedAt, year) }}</span>
          <span v-if="pointedAt.done" class="mt-0.5 text-[11px] font-semibold text-green-700">Klart</span>
        </template>
        <template v-else>
          <span class="text-[40px] leading-none font-extrabold tracking-tight text-gkk">{{ year }}</span>
          <span class="mt-1.5 text-[11px] text-gray-500">
            {{ occurrences.length }} {{ occurrences.length === 1 ? 'händelse' : 'händelser' }}
          </span>
        </template>
      </div>
    </foreignObject>
  </svg>
</template>

<script setup>
import { computed, ref, useId } from 'vue'
import { getSwedishMonthName, toDateString } from '@/utils/date.js'
import { categoryOf, dateString, dayOfYear, daysInMonth, describeWhen, lanesFor } from '@/utils/yearPlan.js'

const props = defineProps({
  occurrences: { type: Array, required: true },
  year: { type: Number, required: true },
  selectedMonth: { type: Number, required: true },
})

defineEmits(['select', 'update:selectedMonth'])

const OUTER = 296
const HEADER = 268
/** Where the lanes begin and how far in they can go. */
const RIM = HEADER - 8
const SMALLEST_HUB = 74
/** A single day is drawn as a dot, which is about this many days wide. */
const MIN_DAYS = 7
const DOT_DAYS = 3
/** With more lanes than this they get too thin to read, so then the names of short items are left out. */
const MOST_LANES = 10
const FEWEST_LANES = 6
const WIDEST_LANE = 27
const LETTER = 0.57

const id = useId()
const pointedAt = ref(null)

const days = computed(() => dayOfYear(`${props.year}-12-31`) + 1)
/** In radians, with January 1st at the top and the year going clockwise. */
const angle = (day) => (day / days.value) * 2 * Math.PI - Math.PI / 2
const point = (radius, radians) =>
  `${(radius * Math.cos(radians)).toFixed(2)} ${(radius * Math.sin(radians)).toFixed(2)}`

/** A piece of a ring with rounded corners. */
function ringPiece(inner, outer, from, to, rounding) {
  const corner = Math.min(rounding, (outer - inner) / 2, (inner * (to - from)) / 2)
  const [a, b] = [corner / outer, corner / inner]
  const large = to - from > Math.PI ? 1 : 0
  return [
    `M${point(outer, from + a)}`,
    `A${outer} ${outer} 0 ${large} 1 ${point(outer, to - a)}`,
    `Q${point(outer, to)} ${point(outer - corner, to)}`,
    `L${point(inner + corner, to)}`,
    `Q${point(inner, to)} ${point(inner, to - b)}`,
    `A${inner} ${inner} 0 ${large} 0 ${point(inner, from + b)}`,
    `Q${point(inner, from)} ${point(inner + corner, from)}`,
    `L${point(outer - corner, from)}`,
    `Q${point(outer, from)} ${point(outer, from + a)}Z`,
  ].join('')
}

/** Whether text there has to go counterclockwise to not be upside down. */
const isInLowerHalf = (from, to) => Math.sin((from + to) / 2) > 0

/** A line for text to follow. */
function textLine(radius, size, from, to) {
  const large = to - from > Math.PI ? 1 : 0
  const baseline = isInLowerHalf(from, to) ? radius + size * 0.35 : radius - size * 0.35
  return isInLowerHalf(from, to)
    ? `M${point(baseline, to)}A${baseline} ${baseline} 0 ${large} 0 ${point(baseline, from)}`
    : `M${point(baseline, from)}A${baseline} ${baseline} 0 ${large} 1 ${point(baseline, to)}`
}

function lineFrom(inner, outer, radians) {
  const [x, y] = [Math.cos(radians), Math.sin(radians)]
  return { x1: inner * x, y1: inner * y, x2: outer * x, y2: outer * y }
}

const nameOf = ({ item, done }) => (done ? `✓ ${item.title}` : item.title)

const lanes = computed(() => {
  // With more lanes they get narrower and are further out than this, so then there is more room than needed.
  const labelDays = ({ item, done }, lane) => {
    const radius = Math.max(SMALLEST_HUB + WIDEST_LANE / 2, RIM - (lane + 0.5) * WIDEST_LANE)
    return ((nameOf({ item, done }).length * 11 * LETTER + 18) / (2 * Math.PI * radius)) * days.value
  }
  const named = lanesFor(props.occurrences, props.year, MIN_DAYS, labelDays)
  return named.length <= MOST_LANES ? named : lanesFor(props.occurrences, props.year, MIN_DAYS)
})
const laneCount = computed(() => Math.max(FEWEST_LANES, lanes.value.length))
const laneWidth = computed(() => Math.min(WIDEST_LANE, (RIM - SMALLEST_HUB - 8) / laneCount.value))
const fontSize = computed(() => Math.min(11, laneWidth.value * 0.55))
const hub = computed(() => RIM - laneWidth.value * laneCount.value - 8)

const middleOf = (lane) => RIM - (lane + 0.5) * laneWidth.value

/** Some are there before anything is planned, so that the wheel is never just empty. */
const tracks = computed(() =>
  Array.from({ length: laneCount.value }, (_, lane) => ({ radius: middleOf(lane), width: laneWidth.value - 3 })),
)

const months = computed(() =>
  Array.from({ length: 12 }, (_, index) => {
    const number = index + 1
    const first = dayOfYear(dateString(props.year, number, 1))
    const [from, to] = [angle(first), angle(first + daysInMonth(props.year, number))]
    return {
      number,
      name: getSwedishMonthName(index),
      sector: ringPiece(hub.value, HEADER, from, to, 0),
      header: ringPiece(HEADER, OUTER, from + 0.006, to - 0.006, 7),
      divider: lineFrom(hub.value, HEADER - 4, from),
      textLine: textLine((HEADER + OUTER) / 2, 11.5, from, to),
    }
  }),
)

const arcs = computed(() =>
  lanes.value.flatMap((placed, lane) => {
    const middle = middleOf(lane)
    const half = (laneWidth.value - 5) / 2

    return placed.map(({ occurrence, from, to, side }) => {
      const [start, end] = [angle(from) + 0.004, angle(to) - 0.004]
      const isDot = !occurrence.approximate && lengthInDays(occurrence) <= DOT_DAYS

      return {
        key: occurrence.key,
        occurrence,
        label: `${occurrence.item.title}, ${describeWhen(occurrence, props.year)}${occurrence.done ? ', klart' : ''}`,
        color: categoryOf(occurrence.item).color,
        dot: isDot ? dotAt(middle, (start + end) / 2, Math.min(half, 8.5)) : null,
        shape: ringPiece(middle - half, middle + half, start, end, 8),
        ...labelFor(occurrence, side, middle, start, end, isDot),
      }
    })
  }),
)

const lengthInDays = ({ starts_on, ends_on }) => (new Date(ends_on) - new Date(starts_on)) / 86400000 + 1

function dotAt(radius, radians, r) {
  return { cx: radius * Math.cos(radians), cy: radius * Math.sin(radians), r }
}

function labelFor(occurrence, side, radius, start, end, isDot) {
  const title = nameOf(occurrence)

  if (side === 'inside') {
    return {
      inside: true,
      text: isDot ? '' : fitText(title, (end - start) * radius - 10),
      textLine: textLine(radius, fontSize.value, start, end),
      offset: '50%',
      anchor: 'middle',
    }
  }

  // Beside it, starting from the end of the line that is next to the item.
  const gap = 5 / radius
  const length = (title.length * fontSize.value * LETTER + 24) / radius
  const [from, to] = side === 'after' ? [end + gap, end + gap + length] : [start - gap - length, start - gap]
  const nextToStart = (side === 'after') !== isInLowerHalf(from, to)
  return {
    inside: false,
    text: title,
    textLine: textLine(radius, fontSize.value, from, to),
    offset: nextToStart ? '0' : '100%',
    anchor: nextToStart ? 'start' : 'end',
  }
}

/** As much of the title as there is room for, or nothing if that would be too little to understand. */
function fitText(title, length) {
  const room = Math.floor(length / (fontSize.value * LETTER))
  if (title.length <= room) return title
  return room >= 6 ? `${title.slice(0, room - 1).trimEnd()}…` : ''
}

const todayAngle = computed(() => {
  const today = toDateString(new Date())
  return today.startsWith(`${props.year}-`) ? angle(dayOfYear(today) + 0.5) : null
})
const todayLine = computed(() => lineFrom(hub.value, HEADER, todayAngle.value))
</script>

<style scoped>
.sector {
  fill-opacity: 0;
  transition: fill-opacity 0.2s;
}
.month:hover .sector,
.month:focus-visible .sector {
  fill-opacity: 0.04;
}
.month.selected .sector {
  fill-opacity: 0.08;
}
.header {
  transition: filter 0.2s;
}
.month:not(.selected):hover .header,
.month:not(.selected):focus-visible .header {
  filter: brightness(0.94);
}
.item {
  transition: opacity 0.2s;
}
.item.done {
  opacity: 0.5;
}
.item.dimmed {
  opacity: 0.3;
}
.items {
  animation: appear 0.5s ease-out;
}
@keyframes appear {
  from {
    opacity: 0;
    transform: rotate(-12deg);
  }
}
@media (prefers-reduced-motion: reduce) {
  .items {
    animation: none;
  }
}
</style>
