<template>
  <div class="relative overflow-hidden">
    <!-- The same soft light as the house rules slide: a blue glow bottom left and a warm one top right. -->
    <div
      class="absolute inset-0 bg-[radial-gradient(ellipse_at_bottom_left,rgba(49,66,112,0.08),transparent_60%),radial-gradient(ellipse_at_top_right,rgba(246,201,69,0.18),transparent_55%)]"
    ></div>

    <div class="relative flex h-full flex-col px-[5vw] py-[4.5vh]">
      <header class="flex items-start justify-between gap-[3vw]">
        <div class="min-w-0">
          <div
            class="inline-flex items-center gap-[0.8vw] whitespace-nowrap rounded-full bg-gkk px-[1.4vw] py-[0.9vh] text-[min(1.2vw,2.1vh)] font-bold uppercase tracking-[0.16em] text-white"
          >
            <span class="h-[0.9vh] w-[0.9vh] rounded-full bg-amber-300"></span>
            Bänk-SM 2027
          </div>
          <h1 class="mt-[2.2vh] text-[min(3.7vw,6.5vh)] font-extrabold leading-[0.95] tracking-tight text-gkk">
            Anmälda till SM Klassisk Bänkpress
          </h1>
          <p class="mt-[1.6vh] text-[min(1.5vw,2.6vh)] text-gkk-light">
            <i class="fa fa-calendar mr-[0.4vw] text-gkk/60"></i>{{ COMPETITION.dates }}
            <i class="fa fa-map-marker ml-[1.2vw] mr-[0.4vw] text-gkk/60"></i>{{ COMPETITION.location }}
          </p>
        </div>

        <!-- The total, and where GKK stands among the clubs: each a number with its words above and below. -->
        <dl class="flex shrink-0 overflow-hidden rounded-[1.6vh] bg-gkk text-white shadow-xl shadow-gkk/20">
          <div
            v-for="stat in stats"
            :key="stat.before"
            class="flex flex-col px-[1.4vw] py-[1.6vh] [&+&]:border-l [&+&]:border-white/15"
          >
            <dt class="text-[min(0.95vw,1.6vh)] font-semibold uppercase tracking-[0.15em] text-white/70">
              {{ stat.before }}
            </dt>
            <dd
              class="my-[0.6vh] text-[min(3.2vw,5.6vh)] font-extrabold leading-none tabular-nums"
              :class="stat.accent ? 'text-amber-300' : ''"
            >
              {{ stat.value }}
            </dd>
            <dd class="text-[min(0.95vw,1.6vh)] font-semibold uppercase tracking-[0.15em] text-white/70">
              {{ stat.after }}
            </dd>
          </div>
        </dl>
      </header>

      <ul class="mt-[3vh] flex items-center gap-[2vw] text-[min(1.3vw,2.2vh)] font-semibold text-gkk">
        <li v-for="group in AGE_GROUPS" :key="group.key" class="flex items-center gap-[0.6vw]">
          <span class="h-[2vh] w-[2vh] rounded-[0.4vh]" :style="{ background: COLORS[group.key] }"></span>
          {{ group.label }}
          <span v-if="group.key === 'master'" class="font-normal text-gkk-light">(alla masterklasser)</span>
        </li>
      </ul>

      <ol class="mt-[2.5vh] flex min-h-0 flex-1 flex-col justify-between gap-[0.4vh]">
        <li
          v-for="row in rows"
          :key="row.name"
          class="grid max-h-[7vh] min-h-0 flex-1 grid-cols-[4vw_22vw_1fr] items-center leading-none rounded-[1.2vh] px-[1vw]"
          :class="row.home ? 'bg-gkk/[0.08] ring-[0.22vh] ring-gkk ring-inset' : ''"
        >
          <span class="text-[min(1.7vw,2.9vh)] font-bold tabular-nums text-gkk-light">{{ row.rank }}.</span>
          <span
            class="flex min-w-0 items-center gap-[0.6vw] text-[min(1.7vw,2.9vh)] text-gkk"
            :class="row.home ? 'font-extrabold' : 'font-semibold'"
          >
            <img v-if="row.home" class="h-[3.6vh] w-[3.6vh] shrink-0 object-contain" :src="LOGO" alt="" />
            <span class="truncate">{{ row.name }}</span>
          </span>
          <div class="flex h-full min-w-0 items-center gap-[0.8vw]">
            <!-- The stacked bar, as wide as the club's total, with a thin gap between the age groups. -->
            <div class="flex h-[62%] gap-[2px]" :style="{ width: `${(row.total / max) * 88}%` }">
              <span
                v-for="segment in segments(row)"
                :key="segment.key"
                class="flex items-center justify-center text-[min(1.3vw,2.2vh)] font-bold tabular-nums first:rounded-l-[4px] last:rounded-r-[4px]"
                :class="DARK_TEXT.includes(segment.key) ? 'text-gkk' : 'text-white'"
                :style="{ flex: segment.count, background: COLORS[segment.key] }"
              >
                {{ segment.count }}
              </span>
            </div>
            <span class="text-[min(2vw,3.4vh)] font-extrabold tabular-nums text-gkk">{{ row.total }}</span>
          </div>
        </li>
      </ol>

      <p class="mt-[3vh] text-[min(1vw,1.7vh)] text-gkk-light">
        Källa: data.styrkelyft.se, godkända anmälningar till SM &amp; RM Bänkpress 2027 i klassisk bänkpress.
      </p>
    </div>
  </div>
</template>

<script setup>
import { AGE_GROUPS, COMPETITION, homePlace, ranking, totals } from './sm2027.js'

const LOGO = 'https://goteborg-kraftsportklubb.web.app/img/logo-min.png'

// One color per age group, checked to stay apart for colorblind viewers. Every segment also shows its number.
const COLORS = { ungdom: '#257de0', junior: '#f47230', senior: '#00b894', master: '#f2a600' }
// The lighter colors carry dark numbers, the darker ones white.
const DARK_TEXT = ['senior', 'master']

const summary = totals()
const rows = ranking()
const home = homePlace(rows)
const stats = [
  { before: 'Totalt', value: summary.lifters, after: 'anmälda lyftare' },
  ...(home ? [{ before: 'GKK är', value: home.place, after: home.label, accent: true }] : []),
]
const max = Math.max(...rows.map((row) => row.total))

function segments(row) {
  return AGE_GROUPS.map((group) => ({ key: group.key, count: row.counts[group.key] })).filter(
    (segment) => segment.count > 0,
  )
}
</script>
